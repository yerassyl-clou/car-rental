const catalogForm = document.getElementById('catalog-filters');
const catalogStatus = document.getElementById('catalog-status');
const catalogResults = document.getElementById('catalog-results');
const catalogPages = document.getElementById('catalog-pagination');
const cardTemplate = document.getElementById('catalog-card');
let catalogRequest = 0;

// Создаём карточку из шаблона и вставляем данные безопасно как текст.
function appendCatalogCard(car, params) {
    const card = cardTemplate.content.cloneNode(true);
    const name = car.brand + ' ' + car.model;
    card.querySelector('article').dataset.carId = car.id;
    card.querySelector('h2').textContent = name;
    card.querySelector('.car-category').textContent = car.category;
    card.querySelector('.catalog-specs').textContent =
        car.model_year + ' · ' + car.seats + ' seats · ' + car.transmission;
    card.querySelector('strong').textContent = '$' + car.daily_rate;
    if (car.image_path) {
        const image = card.querySelector('img');
        image.src = car.image_path;
        image.alt = name;
        image.hidden = false;
        card.querySelector('.car-image span').hidden = true;
    }
    const details = new URLSearchParams({id: car.id});
    for (const date of ['pickup_date', 'return_date']) {
        if (params.get(date)) {
            details.set(date, params.get(date));
        }
    }
    const link = card.querySelector('a');
    link.href = '/car-details.php?' + details;
    link.setAttribute('aria-label', 'View ' + name + ' details');
    catalogResults.append(card);
}

// Строим обычную ссылку, сохраняя параметры фильтра между страницами.
function appendCatalogPage(label, page, params) {
    const target = new URLSearchParams(params);
    target.set('page', page);
    const link = document.createElement('a');
    link.href = '/cars.php?' + target;
    link.className = 'button button--secondary';
    link.textContent = label;
    catalogPages.append(link);
}

// Перерисовываем карточки, общее количество и переходы по страницам.
function showCatalog(data, params) {
    for (const car of data.items) {
        appendCatalogCard(car, params);
    }
    catalogStatus.textContent = data.total + ' cars found.';
    if (data.total === 0) {
        catalogStatus.textContent = 'No cars match your filters.';
    } else if (!data.items.length) {
        catalogStatus.textContent += ' No cars on this page.';
    }
    if (data.total_pages < 2 && (data.total_pages === 0 || data.page === 1)) {
        return;
    }

    if (data.page > 1) {
        appendCatalogPage('Previous', Math.min(data.page - 1, data.total_pages), params);
    }
    const label = document.createElement('span');
    label.textContent = 'Page ' + data.page + ' of ' + data.total_pages;
    catalogPages.append(label);
    if (data.page < data.total_pages) {
        appendCatalogPage('Next', data.page + 1, params);
    }
    catalogPages.hidden = false;
}

// Показываем ошибки ответа рядом с соответствующими полями.
function showCatalogErrors(fields) {
    for (const key of Object.keys(fields)) {
        const message = document.getElementById('error-' + key);
        if (message) {
            message.textContent = fields[key];
            message.hidden = false;
        }
    }
}

// Запрашиваем JSON и игнорируем запоздалый ответ от старого поиска.
async function loadCatalog(params, addHistory = true) {
    const request = ++catalogRequest;
    const query = params.toString();
    if (addHistory) {
        history.pushState(null, '', '/cars.php' + (query ? '?' + query : ''));
    }
    catalogStatus.textContent = 'Loading cars…';
    catalogResults.replaceChildren();
    catalogResults.setAttribute('aria-busy', 'true');
    catalogPages.replaceChildren();
    catalogPages.hidden = true;
    for (const error of document.querySelectorAll('.field-error')) {
        error.hidden = true;
    }

    try {
        const response = await fetch('/api/cars.php?' + query);
        const result = await response.json();
        if (request !== catalogRequest) {
            return;
        }
        if (!response.ok || !result.ok) {
            catalogStatus.textContent = result.error.message;
            showCatalogErrors(result.error.fields);
            return;
        }
        showCatalog(result.data, params);
    } catch {
        if (request === catalogRequest) {
            catalogStatus.textContent = 'Could not load cars. Please try again.';
        }
    } finally {
        if (request === catalogRequest) {
            catalogResults.removeAttribute('aria-busy');
        }
    }
}

// Восстанавливаем значения формы из URL при навигации назад и сбросе.
function restoreCatalogForm(params) {
    for (const field of catalogForm.elements) {
        if (field.name) {
            field.value = params.get(field.name) ?? field.defaultValue ?? '';
            if (field.name === 'sort' && !field.value) {
                field.value = 'name_asc';
            }
            if (field.name === 'per_page' && !params.has(field.name)) {
                field.value = '12';
            }
        }
    }
}

// Фильтры всегда начинают поиск с первой страницы.
catalogForm.addEventListener('submit', function (event) {
    event.preventDefault();
    loadCatalog(new URLSearchParams(new FormData(catalogForm)));
});

// Обычный клик загружает страницу каталога через Fetch.
catalogPages.addEventListener('click', function (event) {
    const link = event.target.closest('a');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }
    event.preventDefault();
    loadCatalog(new URL(link.href).searchParams);
});

// Сброс очищает форму, результаты и параметры текущего URL.
document.getElementById('catalog-reset').addEventListener('click', function (event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }
    event.preventDefault();
    const params = new URLSearchParams();
    restoreCatalogForm(params);
    loadCatalog(params);
});

// Назад и вперёд восстанавливают каталог по адресу браузера.
window.addEventListener('popstate', function () {
    const params = new URLSearchParams(location.search);
    restoreCatalogForm(params);
    loadCatalog(params, false);
});
