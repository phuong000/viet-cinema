'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const vietnamDay = (offset = 0) => new Date(Date.now() + (24 * offset + 7) * 3600000).toISOString().slice(0, 10);

async function capture(page, output, name, fullPage = false) {
    if (!output) return;
    fs.mkdirSync(output, { recursive: true });
    await page.evaluate(async () => {
        await document.fonts.ready;
        const firstImages = [...document.images].slice(0, 8);
        await Promise.all(firstImages.map(image => {
            image.loading = 'eager';
            return image.decode().catch(() => {});
        }));
    });
    await page.screenshot({ path: path.join(output, name + '.png'), fullPage });
}

exports.beforeScreening = async function beforeScreening({ customer, rivalContext, guestContext, base, visit, mark, order, code }) {
    await visit(customer, '/booking?view=upcoming');
    const active = customer.locator('.customer-history-card').filter({ hasText: code });
    assert(await active.isVisible());
    assert.match(await active.textContent(), /đã phát hành/);
    assert.match(await active.textContent(), /Combo E2E/);
    await visit(customer, order + '/print');
    const printTickets = customer.locator('.customer-print-grid .cinema-ticket');
    assert.equal(await printTickets.count(), 1, 'Only the remaining unused ticket is printable');
    assert.equal(await rivalContext.request.get(base + order + '/print').then(response => response.status()), 404);
    assert.equal(await guestContext.request.get(base + order + '/print').then(response => response.status()), 401);
    const tokenImage = printTickets.locator('img[src$="/qr"]');
    assert.match(await tokenImage.getAttribute('src'), /\/qr$/);
    assert(await tokenImage.evaluate(image => image.decode().then(() => image.naturalWidth > 0)));
    await customer.emulateMedia({ media: 'print' });
    assert(!(await customer.locator('header.site-header').isVisible()));
    await customer.emulateMedia({ media: 'screen' });
    await customer.setViewportSize({ width: 1440, height: 950 });
    await capture(customer, process.env.VC_CUSTOMER_OUTPUT, 'ticket-print-1440');
    await customer.setViewportSize({ width: 390, height: 844 });
    mark('Customer upcoming history and printing authorize only the owner with an unused, live ticket');
};

exports.acceptance = async function acceptance({ admin, customer, guest, rivalContext, guestContext, base, visit, post, mark,
    state, code, order, movie, seat, room }) {
    const fixture = { ten_phim: 'Đường Điện Ảnh Phố', thoi_luong: '108', gioi_han_tuoi: '13',
        ngay_khoi_chieu: vietnamDay(-1), ngay_ket_thuc: '', trang_thai: 'PUBLISHED', 'categories[]': '1' };
    const create = async (suffix, attributes) => {
        const response = await post(admin.context(), '/admin/movies', { ...fixture, ten_phim: fixture.ten_phim + ' ' + suffix,
            ...attributes }, '/admin/movies/new');
        return response.headers().location.split('/')[3];
    };
    const active = await create('Đang chiếu', { ngay_khoi_chieu: vietnamDay() });
    const upcoming = await create('Ngày mai', { ngay_khoi_chieu: vietnamDay(1) });
    const ended = await create('Đã kết thúc', {});
    const archived = await create('Lưu trữ', { trang_thai: 'ARCHIVED', ngay_ket_thuc: vietnamDay(-1) });
    const draft = await create('Bản nháp', { trang_thai: 'DRAFT' });
    const legacyDay = vietnamDay(35);
    const scheduled = await post(admin.context(), '/admin/showtimes/new', { ma_phim: ended, ma_phong: room,
        gio_bat_dau: legacyDay + 'T19:00', dinh_dang: '2D', gia_ve: '90000', trang_thai: 'OPEN' });
    assert.equal(scheduled.headers().location, '/admin/showtimes');
    await visit(admin, '/admin/showtimes?movie=' + ended);
    const legacyShow = (await admin.locator('[data-dt-column="id"]').allTextContents()).find(value => /^#[0-9]+$/.test(value.trim())).trim().slice(1);
    await visit(guest, '/showtimes/' + legacyShow + '/seats');
    state('customer-end-film', ended);

    const q = 'duong dien anh pho';
    for (const [status, id] of [['now', active], ['soon', upcoming], ['ended', ended]]) {
        await visit(guest, '/movies?' + new URLSearchParams({ q, status }));
        assert.equal(await guest.locator('.movie-card').count(), 1);
        assert.equal(await guest.locator('.movie-card').getAttribute('data-screening'), status);
        assert.equal(await guest.locator('.movie-card h3 a').getAttribute('href'), '/movies/' + id);
    }
    await visit(guest, '/movies?' + new URLSearchParams({ q: 'Đường Điện Ảnh Phố', category: '1', age: '13',
        release_from: vietnamDay(-1), release_to: vietnamDay(1), sort: 'name' }));
    assert.equal(await guest.locator('.movie-card').count(), 3);
    assert.equal(await guest.locator('.movie-card .customer-rating').count(), 0, 'Unrated titles render no numeric score');
    await visit(guest, '/movies/' + archived, 404);
    await visit(guest, '/movies/' + draft, 404);
    await visit(guest, '/movies/' + ended);
    assert.equal(await guest.locator('#lich-chieu').count(), 0);
    assert.match(await guest.locator('.film-meta').textContent(), /Đã kết thúc/);
    await visit(guest, '/showtimes?' + new URLSearchParams({ movie: ended, day: legacyDay }));
    assert.equal(await guest.locator('.schedule-book').count(), 0);
    await visit(guest, '/showtimes/' + legacyShow + '/seats', 404);
    const blocked = await post(customer.context(), '/booking/holds',
        { ma_suat: legacyShow, ma_dat_ve: 'F'.repeat(32), 'ghe[]': seat }, '/booking');
    assert.equal(blocked.headers().location, '/showtimes/' + legacyShow + '/seats');
    await visit(guest, '/showtimes');
    assert(await guest.getByRole('link', { name: /^Hôm nay,/ }).isVisible());
    mark('Public day windows, null end, visibility, accent-folded search, age/date filters and legacy ended show rejected');

    await visit(customer, '/booking?view=past');
    const past = customer.locator('.customer-history-card').filter({ hasText: code });
    assert.match(await past.textContent(), /đã sử dụng/);
    assert.match(await past.textContent(), /qua giờ, chưa sử dụng/);
    await visit(customer, order + '/print', 404);
    assert.equal((await guestContext.request.get(base + '/account')).status(), 401);
    await visit(customer, '/account');
    assert.match(await customer.locator('.customer-profile').textContent(), /Tên tài khoản sau cập nhật/);
    await visit(customer, '/account/reviews');
    assert(await customer.getByText('Đánh giá E2E <b>', { exact: true }).isVisible());
    assert.doesNotMatch(await (await rivalContext.request.get(base + '/account/reviews')).text(), /Đánh giá E2E/);
    await visit(guest, '/movies/' + movie + '?reviews=high');
    const high = (await guest.locator('.film-reviews article .customer-rating').allTextContents()).map(value => Number(value.match(/\d/)[0]));
    assert(high.length > 0 && high.every((value, index) => index === 0 || high[index - 1] >= value));
    assert.equal(await guest.locator('.review-bars meter').count(), 5);
    assert(await guest.getByText('Đánh giá E2E <b>', { exact: true }).isVisible());
    await visit(guest, '/movies?rating=5&sort=rating');
    assert(await guest.locator('.movie-card').count() > 0);
    assert.equal(await guest.locator('.movie-card:not(:has(.customer-rating))').count(), 0);
    await visit(guest, '/movies?sort=popular');
    assert.equal(await guest.locator('.movie-card').count() > 0, true);
    mark('Customer review distribution and sorting, own profile and reviews, past issued vs used ticket and closed printing');

    const output = process.env.VC_CUSTOMER_OUTPUT;
    for (const width of [360, 390, 768, 1024, 1366, 1440, 1920]) {
        for (const page of [guest, customer]) await page.setViewportSize({ width, height: 950 });
        const routes = [[guest, '/', 'home'], [guest, '/movies', 'catalog'], [guest, '/movies/' + movie, 'film'],
            [guest, '/showtimes', 'schedule'], [guest, '/offers', 'offers'], [guest, '/booking-guide', 'guide'],
            [customer, '/booking?view=past', 'history'], [customer, '/account', 'profile']];
        for (const [page, route, name] of routes) {
            await visit(page, route);
            assert(await page.locator('h1').first().isVisible(), name);
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), width + ' overflow ' + route);
            if ([390, 1440].includes(width) && ['home', 'catalog', 'film', 'history'].includes(name)) {
                await capture(page, output, name + '-' + width, ['home', 'film'].includes(name));
            }
        }
        const menu = customer.locator('.customer-account');
        await menu.locator('summary').click();
        assert(await menu.getByRole('link', { name: 'Vé của tôi' }).isVisible());
        assert(await menu.locator('nav').evaluate(element => {
            const box = element.getBoundingClientRect();
            return box.left >= -1 && box.right <= innerWidth + 1;
        }), width + ' account menu overflow');
        await customer.keyboard.press('Escape');
        assert.equal(await menu.evaluate(element => element.open), false);
    }
    mark('Eight customer screens and the keyboard account menu checked at 360, 390, 768, 1024, 1366, 1440 and 1920');
};
