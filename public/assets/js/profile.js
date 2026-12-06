// JS профиля: подтверждение отмены, проверка форм в браузере и счётчик символов отзыва.
// Без JS всё работает через обычные формы, а сервер всё равно проверяет данные.

// Спрашиваем подтверждение перед формами с атрибутом data-confirm (отмена брони).
function confirmBeforeSubmit(event) {
    const message = event.target.dataset.confirm;
    if (!window.confirm(message)) {
        event.preventDefault();
    }
}

// Показываем текст ошибки под полем. Текст вставляем через textContent, а не innerHTML.
function showFieldError(input, message) {
    const errorId = input.id + '-error';
    let errorElement = document.getElementById(errorId);
    if (message === '') {
        if (errorElement) {
            errorElement.remove();
        }
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
        return;
    }
    if (!errorElement) {
        errorElement = document.createElement('p');
        errorElement.id = errorId;
        errorElement.className = 'field-error';
        input.after(errorElement);
    }
    errorElement.textContent = message;
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', errorId);
}

// Проверяем форму профиля до отправки: имена 1–60 символов и формат email.
function validateProfileForm(event) {
    const form = event.target;
    const firstName = form.querySelector('#first_name');
    const lastName = form.querySelector('#last_name');
    const email = form.querySelector('#email');
    let valid = true;

    const nameFields = [firstName, lastName];
    for (const field of nameFields) {
        const value = field.value.trim();
        if (value === '' || Array.from(value).length > 60 || /\p{Cc}/u.test(value)) {
            showFieldError(field, 'Enter 1 to 60 characters.');
            valid = false;
        } else {
            showFieldError(field, '');
        }
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        showFieldError(email, 'Enter a valid email address.');
        valid = false;
    } else {
        showFieldError(email, '');
    }

    if (!valid) {
        event.preventDefault();
    }
}

// Проверяем форму отзыва: рейтинг выбран и комментарий не пустой.
function validateReviewForm(event) {
    const form = event.target;
    const rating = form.querySelector('select[name="rating"]');
    const comment = form.querySelector('textarea[name="comment"]');
    let valid = true;

    if (rating.value === '') {
        showFieldError(rating, 'Choose a rating from 1 to 5.');
        valid = false;
    } else {
        showFieldError(rating, '');
    }

    const length = comment.value.trim().length;
    if (length === 0 || length > 1000) {
        showFieldError(comment, 'Write a comment of 1 to 1000 characters.');
        valid = false;
    } else {
        showFieldError(comment, '');
    }

    if (!valid) {
        event.preventDefault();
    }
}

// Обновляем счётчик «N / 1000» при вводе комментария.
function updateCounter(event) {
    const textarea = event.target;
    const counter = document.getElementById(textarea.id + '-counter');
    counter.textContent = textarea.value.length + ' / 1000';
}

// Подключаем обработчики после загрузки страницы.
function initProfilePage() {
    const confirmForms = document.querySelectorAll('form[data-confirm]');
    for (const form of confirmForms) {
        form.addEventListener('submit', confirmBeforeSubmit);
    }

    const profileForm = document.querySelector('form[data-validate="profile"]');
    if (profileForm) {
        profileForm.addEventListener('submit', validateProfileForm);
    }

    const reviewForms = document.querySelectorAll('form[data-validate="review"]');
    for (const form of reviewForms) {
        form.addEventListener('submit', validateReviewForm);
        const comment = form.querySelector('textarea[name="comment"]');
        const counter = document.createElement('span');
        counter.className = 'char-counter';
        counter.id = comment.id + '-counter';
        counter.textContent = '0 / 1000';
        comment.after(counter);
        comment.addEventListener('input', updateCounter);
    }
}

document.addEventListener('DOMContentLoaded', initProfilePage);
