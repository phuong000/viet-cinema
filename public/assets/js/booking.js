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
            const instructions = document.querySelector('[data-payment-instructions]');
            if (instructions) {
                instructions.hidden = true;
                document.querySelector('[data-payment-unavailable]').hidden = false;
            }
            return;
        }
        setTimeout(update, 250);
    }
    timer.hidden = false;
    update();
});

if (navigator.clipboard) {
    document.querySelectorAll('[data-copy-payment]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', async () => {
            const message = document.querySelector('[data-copy-result]');
            try {
                await navigator.clipboard.writeText(button.dataset.copyPayment);
                message.textContent = 'Đã sao chép.';
            } catch {
                message.textContent = 'Không thể sao chép. Vui lòng chọn và sao chép nội dung trực tiếp.';
            }
            message.hidden = false;
        });
    });
}

const paymentPage = document.querySelector('[data-payment-status]');
if (paymentPage) {
    async function refreshPayment() {
        if (!document.hidden) {
            try {
                const response = await fetch(paymentPage.dataset.paymentStatus, {
                    cache: 'no-store', headers: { Accept: 'application/json' }, redirect: 'error',
                });
                if (response.ok) {
                    const state = await response.json();
                    if (state.order === 'CONFIRMED' && state.payment === 'SUCCESS'
                        && /^\/booking\/orders\/[A-F0-9]{32}$/.test(state.order_url)) {
                        location.replace(state.order_url);
                        return;
                    }
                    if (state.order !== paymentPage.dataset.orderState
                        || state.payment === 'REVIEW_REQUIRED' || state.payment === 'REFUNDED'
                        || (!state.awaiting_payment && paymentPage.querySelector('[data-payment-instructions]:not([hidden])'))) {
                        location.reload();
                        return;
                    }
                }
            } catch {
                // Leave the manual refresh link available while the connection recovers.
            }
        }
        window.setTimeout(refreshPayment, 5000);
    }
    window.setTimeout(refreshPayment, 5000);
}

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

document.querySelectorAll('[data-combo-fallback]').forEach(image => {
    function useFallback() {
        image.src = image.dataset.comboFallback;
        image.removeEventListener('error', useFallback);
    }
    image.addEventListener('error', useFallback);
    if (image.complete && image.naturalWidth === 0) useFallback();
});

const checkout = document.querySelector('[data-checkout]');
if (checkout) {
    const money = new Intl.NumberFormat('vi-VN');
    const dong = amount => money.format(amount) + ' ₫';
    const rows = [...checkout.querySelectorAll('[data-combo]')].map(row => ({
        input: row.querySelector('input'),
        price: row.querySelector('[data-combo-price]'),
        line: row.querySelector('[data-combo-line]'),
        buttons: [...row.querySelectorAll('[data-combo-action]')],
        savedQuantity: Number(row.dataset.savedQuantity),
        savedPrice: BigInt(row.dataset.savedPrice),
        catalogPrice: BigInt(row.dataset.catalogPrice),
    }));
    const name = checkout.elements.nguoi_dat_ho_ten;
    const email = checkout.elements.nguoi_dat_email;
    const phone = checkout.elements.nguoi_dat_so_dien_thoai;
    const fields = [name, email, phone, checkout.elements.nguoi_dat_ghi_chu, checkout.elements.ma_code];
    const initialValues = fields.map(field => field.value);
    const estimate = document.querySelector('[data-checkout-estimate]');
    const estimateTotal = estimate.querySelector('[data-estimate-total]');
    const paymentButtons = document.querySelectorAll('[data-checkout-payment] button');
    const paymentNotice = document.querySelector('[data-checkout-payment-notice]');

    function validateContact() {
        name.setCustomValidity(name.value.trim() && !/[<>\p{C}]/u.test(name.value)
            ? '' : 'Nhập họ và tên người đặt hợp lệ, không chứa thẻ HTML.');
        email.setCustomValidity(email.value && !email.validity.typeMismatch ? '' : 'Nhập email người đặt hợp lệ.');
        const digits = phone.value.replace(/[^0-9]/g, '').length;
        phone.setCustomValidity(/^\+?[0-9 ().-]+$/.test(phone.value.trim()) && digits >= 8 && digits <= 15
            ? '' : 'Nhập số điện thoại người đặt hợp lệ, từ 8 đến 15 chữ số.');
    }

    function updateCheckout() {
        let subtotal = 0n;
        let quantitiesChanged = false;
        let quantitiesValid = true;
        for (const row of rows) {
            const quantity = row.input.valueAsNumber || 0;
            const maximum = Number(row.input.max);
            const valid = row.input.validity.valid
                && (!row.input.readOnly || quantity === 0 || quantity === row.savedQuantity);
            const price = quantity === row.savedQuantity ? row.savedPrice : row.catalogPrice;
            quantitiesChanged ||= quantity !== row.savedQuantity;
            quantitiesValid &&= valid;
            row.price.textContent = dong(price);
            row.line.textContent = valid ? dong(price * BigInt(quantity)) : '—';
            if (valid) subtotal += price * BigInt(quantity);
            for (const button of row.buttons) {
                const action = button.dataset.comboAction;
                button.disabled = action === 'remove' ? quantity === 0
                    : row.input.readOnly || (action === 'plus' ? quantity >= maximum : quantity <= 0);
            }
        }
        const dirty = checkout.dataset.invalidCheckout === 'yes' || quantitiesChanged || !quantitiesValid
            || fields.some((field, index) => field.value !== initialValues[index]);
        const canPay = checkout.dataset.savedContact === 'yes' && !dirty;
        estimate.hidden = !quantitiesChanged && !dirty;
        estimateTotal.textContent = quantitiesValid
            ? dong(BigInt(checkout.dataset.seatTotal) - BigInt(checkout.dataset.savedDiscount) + subtotal)
            : '—';
        for (const button of paymentButtons) button.disabled = !canPay;
        if (paymentNotice) paymentNotice.hidden = canPay;
    }

    for (const row of rows) {
        for (const button of row.buttons) {
            button.hidden = false;
            button.addEventListener('click', () => {
                const action = button.dataset.comboAction;
                if (action === 'remove') row.input.value = '0';
                else if (action === 'plus') row.input.stepUp();
                else row.input.stepDown();
                updateCheckout();
            });
        }
    }
    checkout.addEventListener('input', () => {
        validateContact();
        updateCheckout();
    });
    validateContact();
    updateCheckout();
}
