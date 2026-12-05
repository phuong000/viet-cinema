'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const pages = ['movies', 'categories', 'rooms', 'seats', 'showtimes', 'combos', 'discounts', 'bookings', 'payments', 'tickets', 'users'];
const dateInVietnam = (offset = 0) => new Date(Date.now() + (offset * 24 + 7) * 3600000).toISOString().slice(0, 10);

module.exports = async function adminManagement({ admin, customerContext, guestContext, base, visit, post, mark, room, showInput }) {
    const api = admin.context().request;
    const row = admin.locator('main [data-dt-row]');
    const testMovie = { ten_phim: 'Đường Điện Ảnh', thoi_luong: '110', trang_thai: 'PUBLISHED', 'categories[]': '1' };
    const today = dateInVietnam();
    const yesterday = dateInVietnam(-1);
    const tomorrow = dateInVietnam(1);
    const common = 'duong dien anh';
    const create = async (name, release, end, status = 'PUBLISHED') => {
        const response = await post(admin.context(), '/admin/movies', {
            ...testMovie, ten_phim: testMovie.ten_phim + ' ' + name, ngay_khoi_chieu: release, ngay_ket_thuc: end, trang_thai: status,
        }, '/admin/movies/new');
        return response.headers().location;
    };
    const activeMovie = (await create('Hôm nay', today, '')).split('/')[3];
    await create('Ngày mai', tomorrow, dateInVietnam(7));
    const ended = await create('Đã qua', dateInVietnam(-2), yesterday);
    await create('Chưa hẹn', '', '', 'DRAFT');
    await create('Ngày chót', yesterday, today);
    for (const [filter, label, count] of [
        ['now', 'Đang chiếu', 2], ['soon', 'Sắp chiếu', 1], ['ended', 'Đã kết thúc', 1], ['unknown', 'Chưa xác định', 1],
    ]) {
        await visit(admin, '/admin/movies?' + new URLSearchParams({ q: common, screening: filter }));
        assert.equal(await row.count(), count, filter);
        assert.deepEqual((await row.locator('[data-dt-column="screening"]').allTextContents()).map(value => value.trim()), Array(count).fill(label));
    }
    await visit(admin, '/admin/movies?' + new URLSearchParams({ q: 'Đường Điện Ảnh', category: '1', status: 'PUBLISHED',
        release_from: today, release_to: today, screening: 'now' }));
    assert.equal(await row.count(), 1);
    assert.equal((await row.locator('[data-dt-column="end"]').textContent()).trim(), 'Chưa xác định');
    assert.equal((await row.locator('[data-dt-column="release"]').textContent()).trim(), today.split('-').reverse().join('/'));
    await visit(admin, '/admin/movies?' + new URLSearchParams({ q: common, end_from: today, end_to: today, status: 'PUBLISHED' }));
    assert.equal(await row.count(), 1);
    assert.match(await row.textContent(), /Ngày chót/);
    const invalid = await post(admin.context(), '/admin/movies', { ...testMovie, ngay_khoi_chieu: '2025-02-30' }, '/admin/movies/new', 422);
    assert.match(await invalid.text(), /value="Đường Điện Ảnh"/);
    await post(admin.context(), '/admin/movies', { ...testMovie, ngay_khoi_chieu: today, ngay_ket_thuc: yesterday }, '/admin/movies/new', 422);
    const conflict = await post(admin.context(), '/admin/movies/6/edit', { ...testMovie, ngay_khoi_chieu: dateInVietnam(90) }, '/admin/movies/6/edit', 422);
    assert.match(await conflict.text(), /xung đột với suất chiếu/);
    const endedFilm = ended.split('/')[3];
    const outside = await post(admin.context(), '/admin/showtimes/new', { ...showInput, ma_phim: endedFilm }, '/admin/showtimes/new', 422);
    assert.match(await outside.text(), /khoảng chiếu đã cấu hình/);
    assert.match(await (await api.get(base + ended)).text(), /value="PUBLISHED" selected/);
    mark('Admin movie dates, search with and without Vietnamese diacritics, independent screening statuses and schedule conflicts');

    await admin.setViewportSize({ width: 1440, height: 950 });
    await visit(admin, '/admin/seats?room=1&size=10&sort=id&dir=asc');
    assert.equal(await row.count(), 10);
    assert.match(await admin.locator('#dt-results').textContent(), /60 kết quả\s*\/ 18\d bản ghi/);
    assert.equal((await row.first().locator('[data-dt-column="id"]').textContent()).trim(), '#1');
    const descending = admin.getByRole('link', { name: 'Sắp xếp Mã ghế giảm', exact: true });
    await Promise.all([admin.waitForURL(url => url.searchParams.get('dir') === 'desc'), descending.click()]);
    assert.equal((await row.first().locator('[data-dt-column="id"]').textContent()).trim(), '#60');
    assert.equal(await admin.locator('th[aria-sort]').getAttribute('aria-sort'), 'descending');
    await admin.getByRole('link', { name: 'Trang sau', exact: true }).click();
    assert.match(admin.url(), /page=2/);
    const returnUrl = new URL(admin.url());
    const quick = row.getByRole('button', { name: 'Xem chi tiết' }).first();
    await quick.focus();
    await admin.keyboard.press('Enter');
    assert(await admin.getByRole('dialog', { name: 'Chi tiết nhanh' }).isVisible());
    await admin.keyboard.press('Escape');
    assert(await quick.evaluate(button => button === document.activeElement));
    const editSeat = row.getByRole('link', { name: 'Chỉnh sửa' }).first();
    await editSeat.click();
    await admin.getByRole('link', { name: 'Quay lại', exact: true }).click();
    assert.equal(admin.url(), returnUrl.href);
    await admin.locator('.dt-columns summary').click();
    await admin.getByRole('checkbox', { name: 'Phòng chiếu', exact: true }).uncheck();
    assert.equal(await admin.locator('[data-dt-column="room"]:visible').count(), 0);
    await admin.reload();
    assert.equal(await admin.locator('[data-dt-column="room"]:visible').count(), 0);
    await admin.locator('.dt-columns summary').click();
    await admin.getByRole('button', { name: 'Hiện tất cả' }).click();
    assert(await admin.locator('thead [data-dt-column="room"]').isVisible());
    await admin.getByRole('link', { name: 'Sơ đồ ghế', exact: true }).click();
    assert.equal(await admin.locator('.dt-seat').count(), 60);
    await admin.getByRole('link', { name: 'Bảng ghế', exact: true }).click();
    assert.equal(admin.url(), returnUrl.href);
    for (const size of [10, 20, 50, 100]) {
        await visit(admin, '/admin/seats?size=' + size);
        assert.equal(await row.count(), size);
    }
    await visit(admin, '/admin/categories?q=khong-co-ket-qua-e2e');
    assert(await admin.getByText('Không có bản ghi phù hợp với bộ lọc.').isVisible());
    await admin.getByRole('link', { name: 'Đặt lại' }).click();
    assert(await row.count() > 0);
    mark('Admin server pagination at all page sizes, column sorting, keyboard drawer, saved columns, empty state and seat map');

    const calendarDay = dateInVietnam(30);
    await post(admin.context(), '/admin/showtimes/new', { ...showInput, ma_phim: activeMovie, ma_phong: '1',
        gio_bat_dau: calendarDay + 'T17:30', trang_thai: 'DRAFT' });
    await visit(admin, '/admin/showtimes?' + new URLSearchParams({ view: 'day', date: calendarDay, room: '1', movie: activeMovie }));
    assert.equal(await admin.locator('.dt-calendar-grid article').count(), 1);
    await admin.getByRole('link', { name: 'Lịch tuần' }).click();
    assert.equal(await admin.locator('.dt-calendar-grid section').count(), 7);
    await visit(admin, '/admin');
    const alerts = await admin.locator('.dt-alert').evaluateAll(links => links.map(link => [link.getAttribute('href'), link.querySelector('strong').textContent]));
    assert.equal(alerts.length, 4);
    for (const [href, count] of alerts) {
        await visit(admin, href);
        assert.match(await admin.locator('#dt-results strong').textContent(), new RegExp('^' + count + ' kết quả$'));
    }
    await post(admin.context(), '/admin/categories', { ten_the_loai: '=1+1' }, '/admin/categories/new');
    const exported = await api.get(base + '/admin/categories?q=%3D1%2B1&export=csv');
    assert.match(exported.headers()['content-type'], /text\/csv/);
    const csv = await exported.text();
    assert.match(csv, /'=1\+1/);
    assert.doesNotMatch(csv, /Hành động/);
    assert.equal((await guestContext.request.get(base + '/admin/categories?export=csv')).status(), 401);
    assert.equal((await customerContext.request.get(base + '/admin/categories?export=csv')).status(), 403);
    assert.doesNotMatch((await api.get(base + '/admin/users?export=csv')).headers()['content-type'], /text\/csv/);
    assert.equal((await api.post(base + '/admin/tickets/lookup', { form: {} })).status(), 403);
    const users = await (await api.get(base + '/admin/users')).text();
    assert.doesNotMatch(users, /mat_khau_ma_hoa|\$2y\$/);
    assert.match(users, /dt-avatar/);
    mark('Admin calendar, alert counts linked to matching data, filtered CSV protection, authorization and CSRF');

    const output = process.env.VC_OBSIDIAN_OUTPUT;
    if (output) fs.mkdirSync(output, { recursive: true });
    const captures = { 1440: ['movies', 'showtimes?view=week', 'rooms/' + room + '/seats?view=map', ''], 390: ['movies'] };
    for (const width of [360, 390, 768, 1024, 1366, 1440, 1920]) {
        await admin.setViewportSize({ width, height: 950 });
        for (const target of pages) {
            await visit(admin, '/admin/' + target);
            assert(await admin.locator('[data-admin-table]').isVisible(), target);
            assert(await admin.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), width + ' overflow ' + target);
            const toggle = admin.locator('[data-dt-filter-toggle]');
            if (await toggle.isVisible()) {
                await toggle.click();
                assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
                assert(await admin.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), width + ' filter overflow ' + target);
            }
        }
        if (output && captures[width]) {
            const names = ['movies', 'calendar', 'seat-map', 'dashboard'];
            for (const [index, target] of captures[width].entries()) {
                await visit(admin, '/admin' + (target ? '/' + target : ''));
                await admin.evaluate(() => document.fonts.ready);
                await admin.screenshot({ path: path.join(output, 'admin-pro-' + names[index] + '-' + width + '.png') });
            }
        }
    }
    mark('Eleven Admin tables checked at 360, 390, 768, 1024, 1366, 1440 and 1920 pixels');
};
