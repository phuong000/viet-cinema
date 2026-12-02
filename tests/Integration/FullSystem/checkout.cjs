'use strict';

const assert = require('node:assert/strict');

const contact = {
    nguoi_dat_ho_ten: 'Đỗ Ngọc Ánh',
    nguoi_dat_email: 'checkout-contact@example.test',
    nguoi_dat_so_dien_thoai: '+84 912 345 678',
    nguoi_dat_ghi_chu: 'Ghế cạnh lối đi. <b>Ghi chú dạng văn bản</b>',
};
const accountPhone = '0912345678';
const imageOrigin = 'https://checkout-images.example.test';
const comboImage = imageOrigin + '/combo.svg';
const fallback = '/assets/images/combo.webp';

async function mockImages(page) {
    await page.route(imageOrigin + '/**', route => {
        if (route.request().url().endsWith('/missing.svg')) return route.fulfill({ status: 404 });
        return route.fulfill({
            contentType: 'image/svg+xml',
            body: '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48"><rect width="48" height="48" fill="blue"/></svg>',
        });
    });
}

function assertContact(row) {
    for (const [field, value] of Object.entries(contact)) assert.equal(row[field], value, field);
}

async function exerciseCheckout({ customer, customerContext, customerEmail, checkout, order, code, combo, post, state, fit }) {
    const row = label => customer.locator('[data-combo]').filter({ hasText: label });
    const active = row('Combo E2E');
    assert.equal(await active.locator('img').getAttribute('src'), comboImage);
    assert.equal(await active.locator('img').evaluate(img => img.decode().then(() => img.naturalWidth)), 48);
    for (const label of ['Combo ảnh lỗi E2E', 'Bắp nước mẫu 1', 'Bắp nước mẫu 2']) {
        const image = row(label).locator('img');
        await customer.waitForFunction(name => [...document.querySelectorAll('[data-combo]')].some(item => {
            const img = item.querySelector('img');
            return item.querySelector('.combo-info strong').textContent === name
                && img.getAttribute('src') === '/assets/images/combo.webp' && img.naturalWidth > 0;
        }), label);
        assert.equal(await image.getAttribute('src'), fallback);
    }
    assert.equal(await customer.locator('[name=nguoi_dat_ho_ten]').inputValue(), 'Người mua E2E');
    assert.equal(await customer.locator('[name=nguoi_dat_email]').inputValue(), customerEmail);
    assert.equal(await customer.locator('[name=nguoi_dat_so_dien_thoai]').inputValue(), accountPhone);
    const pay = customer.getByRole('button', { name: 'Thanh toán mô phỏng', exact: true });
    assert(await pay.isDisabled());
    await post(customerContext, order + '/pay',
        { ket_qua: 'success', lan_thu_truoc: '0', tong_da_xem: '180000', ...contact }, checkout);
    assert.deepEqual(state('snapshot', code).payments, []);
    assert.equal(state('snapshot', code).nguoi_dat_ho_ten, null);

    const invalidInputs = [
        ['nguoi_dat_ho_ten', '   ', /Nhập họ và tên/],
        ['nguoi_dat_email', 'khong-phai-email', /Nhập email/],
        ['nguoi_dat_so_dien_thoai', '123', /Nhập số điện thoại/],
        ['combos[' + combo + ']', '21', /Số lượng combo không hợp lệ/],
    ];
    for (const [field, value, message] of invalidInputs) {
        const result = await post(customerContext, checkout, { ...contact, [field]: value }, checkout, 422);
        assert.match(await result.text(), message);
    }
    assert.equal(state('snapshot', code).nguoi_dat_ho_ten, null);
    const phone = customer.locator('[name=nguoi_dat_so_dien_thoai]');
    await phone.fill('123');
    assert.match(await phone.evaluate(field => field.validationMessage), /8 đến 15 chữ số/);
    for (const [field, value] of Object.entries(contact)) await customer.locator('[name=' + field + ']').fill(value);

    const quantity = active.locator('input');
    const plus = active.getByRole('button', { name: /Tăng số lượng/ });
    const minus = active.getByRole('button', { name: /Giảm số lượng/ });
    const remove = active.getByRole('button', { name: /khỏi đơn/ });
    const save = async () => {
        await Promise.all([
            customer.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            customer.getByRole('button', { name: 'Áp dụng và cập nhật tổng' }).click(),
        ]);
    };
    await plus.click();
    await plus.click();
    assert.equal(await quantity.inputValue(), '2');
    assert.equal(await active.locator('[data-combo-line]').textContent(), '50.000 ₫');
    assert.equal(await customer.locator('[data-estimate-total]').textContent(), '230.000 ₫');
    await save();
    assertContact(state('snapshot', code));
    assert.equal(Number(state('snapshot', code).combos[0].so_luong), 2);
    assert(await pay.isEnabled());
    await minus.click();
    assert(await pay.isDisabled());
    assert.equal(await quantity.inputValue(), '1');
    await save();
    assert.equal(Number(state('snapshot', code).combos[0].so_luong), 1);
    await remove.click();
    assert.equal(await quantity.inputValue(), '0');
    await save();
    assert.deepEqual(state('snapshot', code).combos, []);
    assertContact(state('snapshot', code));

    await fit(customer, 'VC-008 mobile checkout');
    const originalViewport = customer.viewportSize();
    await customer.setViewportSize({ width: 1440, height: 900 });
    await fit(customer, 'VC-008 desktop checkout');
    await customer.setViewportSize(originalViewport);
}

module.exports = { accountPhone, assertContact, comboImage, contact, exerciseCheckout, imageOrigin, mockImages };
