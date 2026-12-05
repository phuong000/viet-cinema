'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { performance } = require('node:perf_hooks');
const { contact } = require('./checkout.cjs');

module.exports = async ({ chromium, chrome, base, stats, demoPassword, plan, evidence }) => {
    assert.notEqual(new URL(base).port, '8003');
    assert.equal(stats.verification.live_writes, 0);
    assert.equal(stats.verification.restored_tables, 15);
    assert(stats.verification.forced_rollback_verified);
    assert.equal(stats.verification.rerun_new_rows, 0);
    assert.equal(stats.tables.phim.insert, 239);
    assert.equal(stats.tables.phim.conflict, 1);
    assert.equal(stats.tables.nguoi_dung.insert, 0);
    assert.equal(stats.tables.don_dat_ve.insert, 0);
    const browser = await chromium.launch({ executablePath: chrome, headless: true });
    const viewport = { width: 1440, height: 1000 };
    const guest = await browser.newPage({ viewport, reducedMotion: 'reduce' });
    const buyer = await browser.newPage({ viewport, reducedMotion: 'reduce' });
    const admin = await browser.newPage({ viewport, reducedMotion: 'reduce' });
    const timings = {};
    const open = async (page, route) => assert.equal((await page.goto(base + route)).status(), 200, route);
    const login = async (page, email, destination) => {
        await open(page, '/login');
        await page.locator('#email').fill(email);
        await page.locator('#password').fill(demoPassword);
        await Promise.all([page.waitForURL(base + destination), page.locator('main form button[type=submit]').click()]);
    };
    const measure = async (page, label, route) => {
        const times = [];
        let bytes = 0;
        for (let turn = 0; turn < 3; turn++) {
            const start = performance.now();
            const result = await page.request.get(base + route);
            assert.equal(result.status(), 200, route);
            bytes = (await result.body()).length;
            times.push(Math.round(performance.now() - start));
        }
        timings[label] = { sample_ms: times, median_ms: [...times].sort((a, b) => a - b)[1], response_bytes: bytes };
    };

    try {
        const motion = await browser.newPage({ viewport });
        await open(motion, '/');
        const original = await motion.locator('[data-carousel-content] h1').textContent();
        await motion.waitForFunction(title => document.querySelector('[data-carousel-content] h1')?.textContent !== title,
            original, { timeout: 10000 });
        await motion.close();
        await open(guest, '/');
        assert(await guest.locator('.premium-brand img[src$="viet-cinema-logo-dark.svg"]').first().isVisible());
        assert(await guest.locator('.hero-art img').first().evaluate(img => img.decode().then(() => img.naturalWidth > 0)));
        assert.equal(await guest.locator('[data-slide]').count(), 7);
        const shelves = guest.locator('.premium-row[aria-labelledby^="collection-genre-"]');
        assert.equal(await shelves.count(), 12);
        assert((await shelves.evaluateAll(nodes => nodes.map(node => node.querySelectorAll('.premium-card').length)))
            .every(count => count > 0 && count <= 10));
        for (const id of ['films-now', 'films-soon', 'films-ended']) assert(await guest.locator('#' + id).isVisible());
        assert(await guest.locator('#top-phim').isVisible());
        const ratedShown = await guest.locator('#high-rated').isVisible();
        const trigger = shelves.first().locator('[data-movie-preview-link]').nth(1);
        await trigger.focus();
        const preview = guest.locator('.movie-hover-panel');
        assert(await preview.isVisible());
        await trigger.press('Tab');
        assert(await preview.evaluate(element => element.contains(document.activeElement)));
        await guest.keyboard.press('Escape');
        assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
        await trigger.blur();
        await guest.evaluate(() => window.scrollTo(0, 0));
        await guest.screenshot({ path: path.join(evidence, 'rehearsal-home.png') });

        const search = '/movies?q=khuc+cua+muoi+ba';
        await open(guest, search);
        assert.match(await guest.locator('.movie-card').first().textContent(), /Khúc cua mười ba/);
        await guest.locator('.movie-card a[href^="/movies/"]').first().click();
        assert(await guest.locator('.detail-art img').evaluate(img => img.decode().then(() => img.naturalWidth > 0)));
        await measure(guest, 'home', '/');
        await measure(guest, 'search', search);
        for (const state of ['now', 'soon', 'ended']) {
            await open(guest, '/movies?status=' + state);
            assert((await guest.locator('.movie-card').count()) <= 12);
        }

        const today = new Date(plan.cutoff_utc.replace(' ', 'T') + 'Z');
        today.setUTCHours(today.getUTCHours() + 7);
        today.setUTCDate(today.getUTCDate() + 1);
        const day = today.toISOString().slice(0, 10);
        const schedule = '/showtimes?day=' + day;
        await open(guest, schedule);
        assert.equal(await guest.locator('.schedule-date').count(), 14);
        const newShow = guest.locator('.schedule-book').filter({ hasText: 'Rich Demo ·' }).first();
        assert(await newShow.isVisible());
        const seatUrl = await newShow.getAttribute('href');
        await measure(guest, 'showtimes', schedule);

        await login(buyer, 'integration-guest@example.test', '/');
        await open(buyer, seatUrl);
        await buyer.locator('input[name="ghe[]"]:enabled').first().locator('xpath=..').click();
        await Promise.all([buyer.waitForURL(/\/booking\/orders\/[A-F0-9]{32}\/checkout$/),
            buyer.getByRole('button', { name: 'Giữ ghế và chọn combo' }).click()]);
        const checkout = new URL(buyer.url()).pathname;
        await measure(buyer, 'checkout', checkout);
        const visualEvidence = process.env.VC_VISUAL_ASSET_EVIDENCE;
        const imageLoads = image => image.evaluate(async element => {
            await element.decode();
            return element.naturalWidth > 0;
        });
        if (visualEvidence) {
            const combo = buyer.locator('[data-combo] [data-combo-asset]').first();
            await combo.scrollIntoViewIfNeeded();
            assert(await imageLoads(combo));
            assert.match(await combo.getAttribute('src'), /\/fallback\/concessions-/);
            await buyer.screenshot({ path: path.join(visualEvidence, 'checkout.png') });
        }
        for (const [field, value] of Object.entries(contact)) await buyer.locator('[name=' + field + ']').fill(value);
        await Promise.all([buyer.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            buyer.getByRole('button', { name: 'Áp dụng và cập nhật tổng' }).click()]);
        const pay = buyer.getByRole('button', { name: 'Thanh toán mô phỏng', exact: true });
        assert(await pay.isEnabled());
        await Promise.all([buyer.waitForURL(base + checkout.replace('/checkout', '')), pay.click()]);
        assert.equal(await buyer.locator('img[src$="/qr"]').count(), 1);

        await login(admin, 'integration-admin@example.test', '/admin');
        assert(await admin.locator('.dashboard-kpi').count() > 0);
        await admin.screenshot({ path: path.join(evidence, 'rehearsal-dashboard.png'), mask: [admin.locator('.admin-recent')] });
        const screens = ['movies', 'categories', 'rooms', 'seats', 'showtimes', 'combos', 'discounts', 'bookings', 'payments', 'tickets', 'users'];
        for (const screen of screens) {
            await open(admin, '/admin/' + screen);
            assert(await admin.locator('main h1').isVisible());
        }
        if (visualEvidence) {
            await open(admin, '/admin/combos?size=100');
            const row = admin.locator('.admin-record').filter({ hasText: 'Bắp bơ cá nhân' }).first();
            const thumbnail = row.locator('.dt-thumb');
            await thumbnail.scrollIntoViewIfNeeded();
            assert(await imageLoads(thumbnail));
            assert.match(await thumbnail.getAttribute('src'), /\/combos\/rich-01-/);
            await admin.screenshot({ path: path.join(visualEvidence, 'admin-combos.png') });
            const edit = await row.locator('a[href*="/edit"]').first().getAttribute('href');
            await open(admin, edit);
            const preview = admin.locator('[data-admin-combo-preview]');
            assert(await imageLoads(preview));
            assert.match(await preview.getAttribute('src'), /\/combos\/rich-01-/);
            await admin.screenshot({ path: path.join(visualEvidence, 'admin-combo-edit.png') });
            await open(admin, '/admin/combos/new');
            const url = admin.locator('#hinh_anh');
            await url.fill('/assets/images/combos/rich-01-360.webp');
            await url.press('Tab');
            assert.equal(await preview.getAttribute('src'), '/assets/images/combos/rich-01-360.webp');
            assert(await imageLoads(preview));
        }
        const table = '/admin/movies?sort=id&dir=asc&size=100';
        await open(admin, table);
        assert.equal(await admin.locator('.admin-record').count(), 100);
        await measure(admin, 'admin_movies', table);
        await measure(admin, 'admin_dashboard', '/admin');
        const csv = await admin.request.get(base + '/admin/movies?q=khuc+cua+muoi+ba&export=csv');
        assert.match(csv.headers()['content-type'], /text\/csv/);
        assert.match(await csv.text(), /Khúc cua mười ba/);
        fs.writeFileSync(path.join(evidence, 'integration-interface.json'), JSON.stringify({
            browser: browser.version(), timings, primary_carousels: 12, rated_shelf: ratedShown,
            admin_screens: screens.length, checkout_on_copy: 'mock_payment_and_qr_passed',
        }, null, 2) + '\n');
        console.log('PASS [integration-ui] 12 bounded shelves, logo, autoplay, dates, search, media, hover, checkout/payment/QR on restored clone, 11 Admin tables, CSV and timings');
    } finally {
        await browser.close();
    }
};
