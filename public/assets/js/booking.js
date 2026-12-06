const bookingForm = document.getElementById('booking-form');
const quoteButton = document.getElementById('quote-button');
const bookingSubmit = document.getElementById('booking-submit');
const quoteStatus = document.getElementById('quote-status');
const bookingStatus = document.getElementById('booking-status');
const pickupInput = bookingForm.elements.pickup_date;
const returnInput = bookingForm.elements.return_date;
let quoteRequest = 0;
let lastSubmittedDates = '';
let bookingPending = false;

quoteButton.hidden = false;

// Возвращаем даты из обычных полей формы.
function bookingDates() {
    return {
        pickup_date: pickupInput.value,
        return_date: returnInput.value
    };
}

// Показываем ошибки сервера возле дат, а общие ошибки — под кнопками.
function showBookingFields(fields) {
    for (const field of ['pickup_date', 'return_date']) {
        const message = document.getElementById('booking-error-' + field);
        message.textContent = fields[field] ?? '';
        message.hidden = !fields[field];
    }
}

// Запрашиваем предварительную цену. Результат действует только для выбранных дат.
async function checkQuote() {
    quoteStatus.textContent = '';
    bookingStatus.textContent = '';
    showBookingFields({});
    if (!bookingForm.reportValidity()) {
        return;
    }

    const request = ++quoteRequest;
    const params = new URLSearchParams(bookingDates());
    params.set('car_id', bookingForm.elements.car_id.value);
    quoteStatus.textContent = 'Checking availability…';
    try {
        const response = await fetch('/api/availability.php?' + params);
        const result = await response.json();
        if (request !== quoteRequest) {
            return;
        }
        if (!response.ok || !result.ok) {
            quoteStatus.textContent = result.error.message;
            showBookingFields(result.error.fields);
        } else if (result.data.available) {
            quoteStatus.textContent = 'Available for ' + result.data.days +
                ' day(s). Estimated total: $' + result.data.total + ' USD.';
        } else {
            quoteStatus.textContent = 'This car is booked for these dates.';
        }
    } catch {
        if (request === quoteRequest) {
            quoteStatus.textContent = 'Could not check availability. You can still request a booking.';
        }
    }
}

// Для новых дат после отправки создаём новый ключ, а повтор сохраняет прежний.
function bookingRequestKey(dates) {
    const key = bookingForm.elements.request_key;
    const signature = dates.pickup_date + '/' + dates.return_date;
    if (lastSubmittedDates && lastSubmittedDates !== signature) {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        key.value = '';
        for (const byte of bytes) {
            key.value += byte.toString(16).padStart(2, '0');
        }
    }
    lastSubmittedDates = signature;
    return key.value;
}

// Отправляем те же поля как JSON и открываем сохранённый чек.
async function submitBooking(event) {
    event.preventDefault();
    if (bookingPending) {
        return;
    }
    bookingPending = true;
    ++quoteRequest;
    quoteStatus.textContent = '';
    bookingStatus.textContent = 'Submitting booking…';
    showBookingFields({});
    bookingSubmit.disabled = true;
    quoteButton.disabled = true;
    pickupInput.readOnly = true;
    returnInput.readOnly = true;

    const dates = bookingDates();
    const input = {
        car_id: Number(bookingForm.elements.car_id.value),
        pickup_date: dates.pickup_date,
        return_date: dates.return_date,
        request_key: bookingRequestKey(dates)
    };
    try {
        const response = await fetch('/api/bookings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': bookingForm.elements.csrf_token.value
            },
            body: JSON.stringify(input)
        });
        const result = await response.json();
        if (!response.ok || !result.ok) {
            const fields = result.error.fields;
            bookingStatus.textContent = fields.request_key ?? result.error.message;
            showBookingFields(fields);
            return;
        }
        window.location.assign(result.data.confirmation_url);
    } catch {
        bookingStatus.textContent = 'Could not submit your booking. Try again to check the same request.';
    } finally {
        bookingPending = false;
        bookingSubmit.disabled = false;
        quoteButton.disabled = false;
        pickupInput.readOnly = false;
        returnInput.readOnly = false;
    }
}

// При изменении дат забываем старую цену и сообщения проверки.
function clearBookingQuote() {
    ++quoteRequest;
    quoteStatus.textContent = '';
    bookingStatus.textContent = '';
    showBookingFields({});
}

// Кнопка расчёта и отправка используют API, обычный POST остаётся в HTML.
quoteButton.addEventListener('click', checkQuote);
bookingForm.addEventListener('submit', submitBooking);
pickupInput.addEventListener('input', clearBookingQuote);
returnInput.addEventListener('input', clearBookingQuote);
