'use strict';

document.querySelectorAll('[data-seat-form]').forEach(form => {
    const summary = form.querySelector('[data-selected-seats]');
    const seats = [...form.querySelectorAll('[data-seat-label]')];
    function updateSeats() {
        const labels = seats.filter(seat => seat.checked).map(seat => seat.dataset.seatLabel);
        summary.textContent = labels.length ? labels.join(', ') : 'Chưa chọn';
    }
    form.addEventListener('change', updateSeats);
    window.addEventListener('pageshow', updateSeats);
    updateSeats();
});

document.querySelectorAll('[data-hold-ms]').forEach(timer => {
    const responseStart = performance.getEntriesByType('navigation')[0]?.responseStart || performance.now();
    const deadline = responseStart + Number(timer.dataset.holdMs);
    const expired = document.querySelector('[data-hold-expired]');
    function update() {
        const seconds = Math.max(0, Math.ceil((deadline - performance.now()) / 1000));
        const minute = String(Math.floor(seconds / 60)).padStart(2, '0');
        timer.textContent = minute + ':' + String(seconds % 60).padStart(2, '0');
        if (!seconds) {
            expired.textContent = 'Đã hết thời gian giữ ghế.';
            expired.hidden = false;
            return;
        }
        setTimeout(update, 250);
    }
    timer.hidden = false;
    update();
});

const paymentStep = document.querySelector('[data-checkout-step="4"]');
if (paymentStep) {
    const extrasStep = document.querySelector('[data-checkout-step="3"]');
    function updateCheckoutStep() {
        const paymentActive = location.hash === '#payment';
        const current = paymentActive ? paymentStep : extrasStep;
        const other = paymentActive ? extrasStep : paymentStep;
        current.setAttribute('aria-current', 'step');
        other.removeAttribute('aria-current');
        extrasStep.classList.toggle('progress-done', paymentActive);
        extrasStep.querySelector('.progress-number').textContent = paymentActive ? '✓' : '3';
    }
    window.addEventListener('hashchange', updateCheckoutStep);
    updateCheckoutStep();
}
