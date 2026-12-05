'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const path = require('node:path');
const fs = require('node:fs');

module.exports = async ({ chromium, chrome, php, root, base, testEnvironment }) => {
    const fixture = spawnSync(php, [path.join(__dirname, 'showtime-fixture.php')], { cwd: root, env: testEnvironment, encoding: 'utf8', windowsHide: true });
    assert.equal(fixture.status, 0, fixture.stderr || fixture.stdout);
    const data = JSON.parse(fixture.stdout);
    const query = value => '/showtimes?' + new URLSearchParams({ day: data.day, ...value });
    const browser = await chromium.launch({ executablePath: chrome, headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 950 }, reducedMotion: 'reduce' });
        const open = async route => assert.equal((await page.goto(base + route)).status(), 200, route);
        const slot = id => page.locator('[data-slot="' + id + '"]');
        await open('/showtimes?movie=' + data.movie);
        const dates = page.locator('.schedule-date');
        assert.equal(await dates.count(), 14);
        assert.equal(await dates.first().getAttribute('data-date'), data.today);
        assert.match(await dates.first().textContent(), /Hôm nay/);
        assert.equal(await dates.first().getAttribute('aria-current'), 'date');
        assert.equal(await slot(data.past).getAttribute('data-slot-state'), 'closed');
        assert.equal(await slot(data.past).locator('a').count(), 0);
        assert.equal((await page.request.get(base + '/showtimes/' + data.past + '/seats')).status(), 404);

        await dates.first().focus();
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('Enter');
        await page.waitForURL(url => url.searchParams.get('day') === data.day && url.searchParams.get('movie') === String(data.movie));
        const captures = process.env.VC_SHOWTIME_OUTPUT;
        if (captures) {
            fs.mkdirSync(captures, { recursive: true });
            await page.evaluate(() => document.fonts.ready);
            await page.screenshot({ path: path.join(captures, 'after-fixture-1440.png'), fullPage: true });
        }
        const movie = page.locator('.schedule-movie');
        assert.equal(await movie.count(), 1);
        assert.equal(await movie.locator('.schedule-poster').count(), 1);
        assert.deepEqual(await movie.locator('.schedule-format h4').allTextContents(), ['2D', '3D']);
        assert.deepEqual(await movie.locator('.schedule-format').first().locator('.schedule-slot time').allTextContents(), ['09:30', '09:30', '13:00']);
        assert.equal(await slot(data.first).getAttribute('data-slot-state'), 'low');
        assert.equal(await slot(data.full).getAttribute('data-slot-state'), 'full');
        assert.equal(await slot(data.closed).getAttribute('data-slot-state'), 'closed');
        assert.equal(await slot(data.open).getAttribute('data-slot-state'), 'open');
        assert.equal(await slot(data.full).locator('a').count(), 0);
        assert.equal(await slot(data.closed).locator('a').count(), 0);
        assert.match(await slot(data.first).locator('a').getAttribute('aria-label'), /Phòng A/);
        assert.match(await slot(data.full).locator('summary').getAttribute('aria-label'), /Phòng B/);
        assert.equal((await page.request.get(base + query({ showtime: data.full, movie: data.movie }), { maxRedirects: 0 })).status(), 200);

        const backup = await page.request.get(base + '/showtimes/' + data.full + '/seats');
        assert.equal(backup.status(), 200);
        const backupHtml = await backup.text();
        assert.match(backupHtml, /Suất chiếu hiện đã hết ghế trống/);
        assert.doesNotMatch(backupHtml, /Đăng nhập để giữ ghế/);

        const firstBook = slot(data.first).locator('.schedule-book');
        await firstBook.hover();
        assert(await slot(data.first).locator('.schedule-slot-info').isVisible());
        await firstBook.focus();
        assert(await slot(data.first).locator('.schedule-slot-info').isVisible());
        assert.equal(await slot(data.first).locator('[data-available-seats]').textContent(), '4');
        assert.match(await slot(data.first).locator('.schedule-slot-info').textContent(), /89\.000 ₫/);
        await page.keyboard.press('Escape');
        assert(!(await slot(data.first).locator('.schedule-slot-info').isVisible()));
        await firstBook.click();
        await page.waitForURL(url => url.pathname === '/showtimes/' + data.first + '/seats');
        assert.equal(await page.locator('.seat-tile.available').count(), 4);
        assert.equal(await page.locator('.seat-tile.held').count(), 1);
        assert.equal(await page.locator('.seat-tile.sold').count(), 1);
        await page.getByRole('link', { name: 'Đổi suất chiếu' }).click();
        await page.waitForURL(url => url.searchParams.get('selected') === String(data.first));
        assert.equal(await slot(data.first).locator('a').getAttribute('aria-current'), 'true');
        console.log('PASS [showtime] Local calendar across month/year, keyboard, per-room slots, live/expired holds, sold-out and VC seat link');

        for (const q of ['duong gio dien anh', 'Đường Gió Điện Ảnh']) {
            await open(query({ q, time: 'evening', format: '3D', genre: data.genre, open: '1' }));
            assert.equal(await page.locator('.schedule-movie').count(), 1);
            assert.equal(await page.locator('[data-slot]').count(), 1);
            assert.equal(await slot(data.open).count(), 1);
        }
        await page.locator('.schedule-movie h3 a').click();
        await page.waitForURL(url => url.pathname === '/movies/' + data.movie);
        assert.equal(await page.locator('#lich-chieu .schedule-date[aria-current]').getAttribute('data-date'), data.day);
        assert.equal(await page.locator('#lich-chieu [data-slot]').count(), 4);
        await page.getByRole('link', { name: 'Quay lại lịch chiếu' }).click();
        await page.waitForURL(url => url.searchParams.get('time') === 'evening');
        assert.equal(await page.locator('[data-slot]').count(), 1);
        await page.getByRole('link', { name: 'Đặt lại', exact: true }).click();
        await page.waitForURL(url => !url.searchParams.has('time'));
        assert.equal(await slot(data.hiddenShow).count(), 0);
        assert.equal(await slot(data.endedShow).count(), 0);
        await open('/showtimes?day=' + data.today + '&movie=' + data.movie + '&open=1');
        assert(await page.locator('[data-schedule-empty]').isVisible());
        assert.match(await page.locator('[data-nearest-day]').getAttribute('href'), new RegExp(data.day));
        await open(query({ q: 'khong-co-phim-nay' }));
        assert(await page.getByRole('link', { name: 'Xem phim đang công chiếu' }).isVisible());
        console.log('PASS [showtime] Accented and unaccented lookup, genre, day part, format, available-only, film visibility, empty state and return filters');

        for (const width of [360, 390, 768, 1024, 1366, 1440, 1920]) {
            await page.setViewportSize({ width, height: 850 });
            for (const url of [query({ movie: data.movie }), '/movies/' + data.movie + '?day=' + data.day]) {
                await open(url);
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), width + 'px ' + url);
            }
        }
        const phone = await browser.newPage({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, reducedMotion: 'reduce' });
        await phone.goto(base + query({ movie: data.movie }));
        const track = phone.locator('[data-calendar-track]');
        const before = await track.evaluate(element => element.scrollLeft);
        await phone.getByRole('button', { name: 'Cuộn tới các ngày sau' }).tap();
        await phone.waitForFunction(prior => document.querySelector('[data-calendar-track]').scrollLeft > prior, before);
        const info = phone.locator('[data-slot="' + data.full + '"] summary');
        const box = await info.boundingBox();
        assert(box.width >= 44 && box.height >= 44);
        await info.tap();
        assert(await phone.locator('[data-slot="' + data.full + '"] .schedule-slot-info').isVisible());
        if (captures) {
            await phone.evaluate(async () => {
                await document.fonts.ready;
                window.scrollTo({ top: 0, behavior: 'instant' });
            });
            await phone.screenshot({ path: path.join(captures, 'after-fixture-390.png'), fullPage: true });
        }
        console.log('PASS [showtime] Responsive list and detail at seven widths, carousel controls and touch information');
    } finally {
        await browser.close();
    }
};
