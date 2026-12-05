'use strict';

const registerForm = document.getElementById('register-form');

// Проверяем имена, длину пароля в UTF-8 и совпадение двух полей.
function validateRegistration() {
  const firstName = registerForm.elements.namedItem('first_name');
  const lastName = registerForm.elements.namedItem('last_name');
  const password = registerForm.elements.namedItem('password');
  const confirmation = registerForm.elements.namedItem('password_confirm');

  for (const field of [firstName, lastName]) {
    const name = field.value.trim();
    const invalidName = name === '' || Array.from(name).length > 60 || /\p{Cc}/u.test(name);
    field.setCustomValidity(invalidName ? 'Enter a name with 1 to 60 characters.' : '');
  }

  const bytes = new TextEncoder().encode(password.value).length;
  const invalidPassword = bytes < 12 || bytes > 72 || password.value.includes('\0');
  password.setCustomValidity(invalidPassword ? 'Use 12 to 72 bytes with no null characters.' : '');
  confirmation.setCustomValidity(
    confirmation.value !== password.value ? 'The passwords do not match.' : ''
  );
}

if (registerForm) {
  // При изменении поля обновляем сообщения встроенной проверки браузера.
  registerForm.addEventListener('input', validateRegistration);
  validateRegistration();
}
