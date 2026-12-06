// JS админки: подтверждение опасных действий и загрузка отчётов через Fetch с графиком.
// Без JS формы и таблицы отчётов работают через обычные запросы к PHP.

// Названия четырёх отчётов в JSON — они совпадают с id таблиц: popular-body, revenue-body и т. д.
const REPORT_KEYS = ['popular', 'revenue', 'ratings', 'max_bookings'];
let reportRequest = null;

// Спрашиваем подтверждение перед удалением, архивом и сменой статуса (формы с data-confirm).
function confirmBeforeSubmit(event) {
    const message = event.target.dataset.confirm;
    if (!window.confirm(message)) {
        event.preventDefault();
    }
}

// Показываем сообщение о состоянии загрузки. type: loading | success | empty | error.
function showReportStatus(message, type) {
    const status = document.getElementById('report-status');
    status.textContent = message;
    status.className = 'report-status report-status--' + type;
}

// Перерисовываем одну таблицу отчёта. Текст вставляем только через textContent (защита от XSS).
function fillTable(key, rows) {
    const tbody = document.getElementById(key + '-body');
    const columns = JSON.parse(tbody.dataset.columns);
    tbody.replaceChildren();

    if (rows.length === 0) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = columns.length;
        cell.textContent = 'No data for this period.';
        row.append(cell);
        tbody.append(row);
        return;
    }

    for (const item of rows) {
        const row = document.createElement('tr');
        for (const column of columns) {
            const cell = document.createElement('td');
            cell.textContent = String(item[column]);
            row.append(cell);
        }
        tbody.append(row);
    }
}

// Строим простой горизонтальный график из отчёта Q07: ширина полосы = доля от максимума.
// У каждой полосы есть текстовая подпись, поэтому график читается и без цвета.
function drawChart(popular) {
    const chart = document.getElementById('report-chart');
    chart.replaceChildren();

    if (popular.length === 0) {
        const item = document.createElement('li');
        item.textContent = 'No confirmed or completed bookings in this period.';
        chart.append(item);
        return;
    }

    let maxCount = 0;
    for (const car of popular) {
        if (car.booking_count > maxCount) {
            maxCount = car.booking_count;
        }
    }

    for (const car of popular) {
        const item = document.createElement('li');
        item.className = 'bar-chart__item';

        const label = document.createElement('span');
        label.className = 'bar-chart__label';
        label.textContent = car.brand + ' ' + car.model;

        const track = document.createElement('span');
        track.className = 'bar-chart__track';
        const bar = document.createElement('span');
        bar.className = 'bar-chart__bar';
        bar.style.width = (car.booking_count / maxCount * 100) + '%';
        track.append(bar);

        const value = document.createElement('span');
        value.className = 'bar-chart__value';
        value.textContent = car.booking_count + (car.booking_count === 1 ? ' booking' : ' bookings');

        item.append(label, track, value);
        chart.append(item);
    }
}

// Загружаем отчёты: Fetch → PHP → SQL → JSON → обновление таблиц и графика без перезагрузки.
async function loadReports(from, to) {
    const request = new AbortController();
    reportRequest = request;
    const button = document.querySelector('#report-form button[type="submit"]');
    button.disabled = true;
    showReportStatus('Loading reports…', 'loading');

    try {
        const url = '/api/admin/reports.php?from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to);
        const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
        const body = await response.json();
        if (request.signal.aborted) {
            return;
        }

        // Проверяем и HTTP-статус, и поле ok в JSON-ответе.
        if (!response.ok || !body.ok) {
            const fieldMessages = Object.values(body.error.fields);
            const details = fieldMessages.length > 0 ? ' ' + fieldMessages.join(' ') : '';
            showReportStatus(body.error.message + details, 'error');
            return;
        }

        const data = body.data;
        let totalRows = 0;
        for (const key of REPORT_KEYS) {
            fillTable(key, data[key]);
            totalRows += data[key].length;
        }
        drawChart(data.popular);

        // Период исправлен: убираем ошибки, выведенные при серверном GET.
        document.getElementById('report-period-error')?.remove();
        for (const error of document.querySelectorAll('#report-form .field-error')) {
            error.remove();
        }

        // Сохраняем период в адресной строке, чтобы обновление страницы показало те же данные.
        history.replaceState(null, '', '/admin/index.php?from=' + data.from + '&to=' + data.to);

        if (totalRows === 0) {
            showReportStatus('No bookings between ' + data.from + ' and ' + data.to + '.', 'empty');
        } else {
            showReportStatus('Reports updated for ' + data.from + ' – ' + data.to + '.', 'success');
        }
    } catch (error) {
        // Сюда попадаем при сетевой ошибке или если ответ не JSON.
        if (!request.signal.aborted) {
            showReportStatus('Could not load reports. Check the connection and try again.', 'error');
        }
    } finally {
        if (reportRequest === request) {
            reportRequest = null;
            button.disabled = false;
        }
    }
}

// Отправка формы периода: проверяем даты в браузере и загружаем отчёты без перезагрузки.
function handleReportSubmit(event) {
    event.preventDefault();
    // Отменяем старый запрос и при новом некорректном периоде.
    reportRequest?.abort();
    const from = document.getElementById('from').value;
    const to = document.getElementById('to').value;

    if (from === '' || to === '') {
        showReportStatus('Choose both dates.', 'error');
        return;
    }
    if (from >= to) {
        showReportStatus('The end date must be after the start date.', 'error');
        return;
    }
    loadReports(from, to);
}

// Подключаем обработчики после загрузки страницы.
function initAdminPage() {
    const confirmForms = document.querySelectorAll('form[data-confirm]');
    for (const form of confirmForms) {
        form.addEventListener('submit', confirmBeforeSubmit);
    }

    const reportForm = document.getElementById('report-form');
    if (reportForm) {
        reportForm.addEventListener('submit', handleReportSubmit);
        // Сразу строим график для периода, который уже показан в форме.
        const from = document.getElementById('from').value;
        const to = document.getElementById('to').value;
        if (from !== '' && to !== '' && from < to) {
            loadReports(from, to);
        }
    }
}

document.addEventListener('DOMContentLoaded', initAdminPage);
