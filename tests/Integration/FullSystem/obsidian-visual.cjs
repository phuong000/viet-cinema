'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

module.exports = async function obsidianVisual({ base, guest, customer, admin, state, checkout, seatMap, order }) {
    const output = path.resolve(process.env.VC_OBSIDIAN_OUTPUT);
    fs.mkdirSync(output, { recursive: true });
    const sizes = [[1920, 1080], [1440, 960], [1366, 768], [1024, 900], [768, 1024], [390, 844], [360, 800]];
    const screenshots = [];

    async function open(page, route, width, height) {
        await page.setViewportSize({ width, height });
        assert.equal((await page.goto(base + route)).status(), 200, route);
        const view = await page.evaluate(async () => {
            await document.fonts.ready;
            const invalid = [...document.querySelectorAll('a:not(.skip-link), button, input:not([type=hidden]), select, textarea, summary')]
                .filter(element => element.getClientRects().length && !element.closest('[data-scroll-region]'))
                .map(element => ({ name: element.getAttribute('aria-label') || element.textContent.trim(),
                    left: element.getBoundingClientRect().left, right: element.getBoundingClientRect().right }))
                .filter(element => element.left < -1 || element.right > innerWidth + 1);
            return {
                overflow: document.documentElement.scrollWidth - innerWidth, invalid,
                background: getComputedStyle(document.body).backgroundColor,
                bodyFont: getComputedStyle(document.body).fontFamily,
                titleFont: getComputedStyle(document.querySelector('main h1')).fontFamily,
                loaded: ['Inter', 'Plus Jakarta Sans', 'Material Symbols'].every(font => [...document.fonts]
                    .some(face => face.family.replaceAll('"', '') === font && face.status === 'loaded')),
            };
        });
        assert(view.overflow <= 1 && view.invalid.length === 0, width + 'px ' + route + ' ' + JSON.stringify(view));
        assert.equal(view.background, 'rgb(11, 14, 20)');
        assert.match(view.bodyFont, /Inter/);
        assert.match(view.titleFont, /Plus Jakarta Sans/);
        assert(view.loaded, 'Obsidian fonts must load locally');
    }

    async function capture(page, route, label, width, height) {
        await open(page, route, width, height);
        await page.evaluate(async () => {
            for (const img of document.images) img.loading = 'eager';
            await Promise.all([...document.images].map(img => img.decode().catch(() => null)));
        });
        const file = label + '-' + width + '.png';
        await page.screenshot({ path: path.join(output, file), fullPage: true, animations: 'disabled' });
        screenshots.push(file);
    }

    for (const [width, height] of sizes) {
        await capture(guest, '/', 'home', width, height);
        await capture(admin, '/admin', 'admin', width, height);
    }
    for (const [width, height] of [[1440, 960], [390, 844]]) {
        for (const [page, route, label] of [[guest, '/movies', 'catalog'], [guest, '/movies/6', 'movie'],
            [guest, '/showtimes', 'showtimes'], [customer, seatMap, 'seats'], [customer, checkout, 'checkout'],
            [customer, order, 'ticket'], [customer, '/booking', 'history'], [guest, '/login', 'login'],
            [guest, '/register', 'register'], [admin, '/admin/movies', 'admin-list'], [admin, '/admin/movies/new', 'admin-form']]) {
            await capture(page, route, label, width, height);
        }
    }

    await open(guest, '/', 390, 844);
    const shelves = guest.getByRole('navigation', { name: 'Các danh mục phim trên trang chủ' });
    assert(await shelves.getByRole('link', { name: 'Đang chiếu', exact: true }).isVisible());
    assert.match(await shelves.getByRole('link', { name: 'Đã kết thúc', exact: true }).getAttribute('href'), /status=ended/);
    await guest.locator('.mobile-nav summary').press('Enter');
    assert(await guest.locator('.mobile-nav a[href="/showtimes"]').isVisible());

    await open(admin, '/admin', 1440, 960);
    assert.equal(await admin.locator('.site-header, .site-footer').count(), 0);
    const points = JSON.parse(await admin.locator('[data-revenue]').getAttribute('data-revenue'));
    assert.deepEqual(points.at(-1).slice(0, 2), state('obsidian-today'));
    await Promise.all([admin.waitForURL(url => url.searchParams.get('days') === '14'),
        admin.getByRole('link', { name: '14 ngày', exact: true }).click()]);
    assert.equal(JSON.parse(await admin.locator('[data-revenue]').getAttribute('data-revenue')).length, 14);
    await admin.locator('[data-admin-collapse]').click();
    assert.equal(await admin.locator('[data-admin-collapse]').getAttribute('aria-pressed'), 'true');
    await admin.reload();
    assert.equal(await admin.locator('[data-admin-collapse]').getAttribute('aria-pressed'), 'true');
    await admin.locator('[data-admin-group="exhibition"] summary').click();
    assert.equal(await admin.locator('[data-admin-collapse]').getAttribute('aria-pressed'), 'false');
    await admin.locator('[data-admin-group="sales"] summary').click();
    assert.equal(await admin.locator('[data-admin-group][open]').count(), 1);
    assert(await admin.locator('[data-admin-group="sales"] a[href="/admin/combos"]').isVisible());

    await open(admin, '/admin/rooms', 390, 844);
    const toggle = admin.locator('[data-admin-toggle]');
    await toggle.press('Enter');
    assert(await admin.locator('[data-current-group] a[aria-current="page"][href="/admin/rooms"]').isVisible());
    assert.equal(await admin.locator('[data-admin-group][open]').count(), 1);
    assert(await admin.locator('.admin-shell').evaluate(shell => shell.inert));
    await admin.keyboard.press('Escape');
    assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
    assert(await toggle.evaluate(button => document.activeElement === button));
    fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify({
        widths: sizes.map(([width]) => width), screenshots, checks: 'fonts, palette, overflow, tabs, sidebar, MySQL revenue',
    }, null, 2) + '\n');
    console.log('PASS [Obsidian] ' + screenshots.length + ' screenshots and functional visual checks');
};
