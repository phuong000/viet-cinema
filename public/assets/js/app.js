'use strict';

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.textContent = visible ? 'Ẩn' : 'Hiện';
        button.setAttribute('aria-label', button.textContent + (button.hasAttribute('data-confirmation') ? ' mật khẩu xác nhận' : ' mật khẩu'));
    });
});

document.querySelectorAll('[data-auth-form]').forEach(form => {
    const submit = form.querySelector('button[type=submit]');
    const label = submit.textContent;
    form.addEventListener('submit', () => {
        submit.textContent = 'Đang xử lý…';
        submit.disabled = true;
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        submit.textContent = label;
        submit.disabled = false;
        form.removeAttribute('aria-busy');
    });
});
