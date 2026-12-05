'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { performance } = require('node:perf_hooks');

module.exports = async ({ chromium, chrome, base, stats, demoPassword }) => {
    assert.notEqual(new URL(base).port, '8003');
    assert.equal(stats.counts.phim, 240);
    assert.equal(stats.counts.the_loai, 12);
    assert.equal(stats.counts.ghe, 1198);
    assert.equal(stats.counts.nguoi_dung, 201);
    assert.equal(stats.counts.don_dat_ve, 1500);
    assert.equal(stats.counts.ve_xem_phim, 3000);
    assert.equal(stats.counts.danh_gia, 1200);
    assert(stats.counts.suat_chieu >= 600 && stats.counts.suat_chieu <= 900);
    assert.equal(stats.genres.length, 12);
    assert.equal(stats.rerun, 'already_installed');
    assert(stats.genres.every(row => Number(row.showing) === 10 && Number(row.upcoming) === 4 && Number(row.ended) === 6));
    assert.equal(Object.keys(stats.ratings).length, 5);
    const output = process.env.VC_RICH_OUTPUT;
    if (output) fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch({ executablePath: chrome, headless: true });
    const desktop = await browser.newContext({ viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce' });
    const page = await desktop.newPage();
    const tomorrow = new Date(stats.plan.anchor + 'T00:00:00Z');
    tomorrow.setUTCDate(tomorrow.getUTCDate() + 1);
    const chosenDay = tomorrow.toISOString().slice(0, 10);
    const open = async (target, route) => {
        const response = await target.goto(base + route);
        assert.equal(response.status(), 200, route);
    };
    const shot = async (target, name, fullPage = false) => {
        if (!output) return;
        await target.evaluate(() => document.fonts.ready);
        await target.screenshot({ path: path.join(output, name + '.png'), fullPage });
    };
    const login = async (target, email, route) => {
        await open(target, '/login');
        await target.locator('#email').fill(email);
        await target.locator('#password').fill(demoPassword);
        await Promise.all([target.waitForURL(base + route), target.locator('main form button[type=submit]').click()]);
    };
    const timings = {};

    try {
        await open(page, '/');
        assert.equal(await page.locator('[data-slide]').count(), 7);
        const hero = page.locator('.hero-art img');
        assert.match(await hero.getAttribute('src'), /^\/assets\/images\/(?:banners\/rich-|rich\/rich-)\d{3}-hero/);
        assert(await hero.evaluate(async img => { await img.decode(); return img.naturalWidth / img.naturalHeight > 1.7; }));
        assert.equal(await page.locator('.premium-row-ranking .premium-card').count(), 10);
        assert(await page.locator('#high-rated').isVisible());
        assert(await page.locator('#films-soon').isVisible());
        assert(await page.locator('#films-ended').isVisible());
        const quick = page.locator('[data-quick-book]');
        await quick.locator('select[name=day]').selectOption(chosenDay);
        assert.equal(await quick.locator('select[name=showtime] option[data-day="' + chosenDay + '"]').count(), 48);
        assert.equal(await quick.locator('select[name=showtime] option[data-day]:not([data-day="' + chosenDay + '"])').count(), 0);
        const showtime = quick.locator('select[name=showtime]');
        const quickId = await showtime.locator('option[data-day]').first().getAttribute('value');
        await showtime.selectOption(quickId);
        await Promise.all([
            page.waitForURL(url => url.pathname === '/showtimes/' + quickId + '/seats'),
            quick.getByRole('button', { name: 'Mua vé nhanh' }).click(),
        ]);
        await open(page, '/');
        const firstPreview = page.locator('.premium-row-featured [data-movie-preview-link]').nth(1);
        await firstPreview.focus();
        const preview = page.locator('.movie-hover-panel');
        assert(await preview.isVisible());
        await firstPreview.press('Tab');
        assert(await preview.evaluate(element => element.contains(document.activeElement)));
        await page.keyboard.press('Escape');
        assert(!(await preview.isVisible()));
        const rendered = await page.locator('.premium-card').count();
        assert(rendered < 180);
        await firstPreview.blur();
        await shot(page, 'home-1440');
        const phone = await browser.newPage({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, reducedMotion: 'reduce' });
        await open(phone, '/');
        assert(await phone.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await shot(phone, 'home-390');
        await phone.close();

        for (const [status, total] of [['now', 120], ['soon', 48], ['ended', 72]]) {
            await open(page, '/movies?status=' + status);
            assert.equal((await page.locator('.catalog-summary').textContent()).trim(), total + ' phim');
            assert.equal(await page.locator('.movie-card').count(), 12);
        }
        await open(page, '/movies?status=now&page=10');
        assert.equal(await page.locator('.movie-card').count(), 12);
        await open(page, '/movies?q=khuc+cua+muoi+ba');
        assert.match(await page.locator('.movie-card').first().textContent(), /Khúc cua mười ba/);
        const suggestions = await (await page.request.get(base + '/movies/suggestions?q=khuc+cua+muoi+ba')).json();
        assert(suggestions.items.some(item => item.label === 'Khúc cua mười ba'));
        await page.locator('.movie-card a[href^="/movies/"]').first().click();
        assert(await page.locator('.detail-art img').evaluate(async img => { await img.decode(); return img.naturalWidth > 0; }));
        await open(page, '/showtimes?day=' + chosenDay);
        assert.equal(await page.locator('.schedule-date').count(), 14);
        const schedule = page.locator('.schedule-book');
        assert(await schedule.count() >= 24);
        await shot(page, 'showtimes-1440');
        const seatUrl = await schedule.first().getAttribute('href');
        assert((await page.request.get(base + seatUrl)).ok());
        await open(page, '/offers');
        const comboImages = page.locator('.offer-card img[data-combo-asset]');
        assert.equal(await comboImages.count(), 19);
        assert(await comboImages.evaluateAll(images => images.every(image =>
            /^\/assets\/images\/(?:rich\/combos\/|combos\/)/.test(image.getAttribute('src')))));
        assert(await comboImages.first().evaluate(async image => {
            await image.decode();
            return image.naturalWidth > 0;
        }));
        assert((await page.request.get(base + '/assets/images/rich/rich-001-poster.webp')).headers()['content-type'].includes('image/webp'));
        assert.equal((await page.request.get(base + '/admin/movies?export=csv')).status(), 401);
        console.log('PASS [rich-ui] Public home, 7 banners, 10 ranked movies, film windows, last page, accentless search, 14 days, seat entry and offers');

        const buyerContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
        const customer = await buyerContext.newPage();
        await login(customer, 'rich-guest-001@example.test', '/');
        await open(customer, '/booking');
        assert(await customer.locator('.customer-history-card').count() > 0);
        assert.equal((await customer.request.get(base + '/admin')).status(), 403);
        assert((await buyerContext.cookies()).some(cookie => cookie.name === 'viet_cinema_rich_session'));
        await login(page, 'rich-admin@example.test', '/admin');
        assert(await page.locator('.dashboard-kpi').count() > 0);
        const endingSoon = page.getByText('Phim kết thúc trong 7 ngày', { exact: true }).locator('xpath=..');
        assert.equal((await endingSoon.locator('strong').textContent()).trim(), '12');
        await shot(page, 'dashboard-1440', true);
        await open(page, '/admin/movies?sort=id&dir=asc&size=100');
        const ids = (await page.locator('.admin-record [data-dt-column="id"]').allTextContents())
            .map(text => Number(text.trim().replace('#', '')));
        assert.equal(ids.length, 100);
        assert.deepEqual(ids, [...ids].sort((left, right) => left - right));
        for (const nav of ['/admin/showtimes?view=week&date=' + chosenDay,
            '/admin/bookings', '/admin/payments', '/admin/tickets', '/admin/combos']) {
            await open(page, nav);
            assert(await page.locator('main h1').isVisible());
        }
        await open(page, '/admin/movies?q=khuc+cua+muoi+ba');
        assert.match(await page.locator('.admin-record').first().textContent(), /Khúc cua mười ba/);
        const csv = await page.request.get(base + '/admin/movies?q=khuc+cua+muoi+ba&export=csv');
        assert.match(csv.headers()['content-type'], /text\/csv/);
        assert.match(await csv.text(), /Khúc cua mười ba/);
        assert.equal((await customer.request.get(base + '/admin/movies?export=csv')).status(), 403);

        const warm = [
            ['home', '/'], ['catalog-page-10', '/movies?status=now&page=10'], ['showtimes-day', '/showtimes?day=' + chosenDay],
            ['admin-dashboard', '/admin'], ['admin-movies', '/admin/movies?sort=id&dir=asc&size=100'], ['admin-bookings', '/admin/bookings?size=100'],
            ['filtered-csv', '/admin/movies?q=khuc+cua+muoi+ba&export=csv'],
        ];
        for (const [key, route] of warm) {
            const measures = [];
            let bytes = 0;
            for (let i = 0; i < 3; i++) {
                const start = performance.now();
                const response = await page.request.get(base + route);
                assert.equal(response.status(), 200, route);
                bytes = (await response.body()).length;
                measures.push(Math.round(performance.now() - start));
            }
            timings[key] = { samples_ms: measures, median_ms: [...measures].sort((a, b) => a - b)[1], bytes };
        }
        if (output) fs.writeFileSync(path.join(output, 'rich-demo-evidence.json'), JSON.stringify({
            seed: stats, browser: browser.version(), timings, showtimes_on_selected_day: await countShowtimes(page, base, chosenDay),
        }, null, 2) + '\n');
        console.log('PASS [rich-ui] Owner history, isolated cookie, Admin dashboard, data tables, week calendar, filtered CSV and seven loopback HTTP timings');
        console.log('RICH TIMINGS: ' + JSON.stringify(timings));
    } finally {
        await browser.close();
    }
};

async function countShowtimes(page, base, date) {
    await page.goto(base + '/showtimes?day=' + date);
    return page.locator('[data-slot]').count();
}
