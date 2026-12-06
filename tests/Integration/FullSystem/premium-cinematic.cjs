'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

module.exports = async function verifyPremium({ chromium, chrome, base, stats, demoPassword }) {
    assert.notEqual(new URL(base).port, '8003', 'Premium demo cannot use the current workspace preview');
    assert.equal(stats.PHIM, 60);
    assert.equal(stats.THE_LOAI, 12);
    assert.equal(stats.SUAT_CHIEU, 180);
    assert.equal(stats.open, 150);
    assert.equal(stats.DANH_GIA, 120);
    assert.equal(stats.COMBO, 12);
    const output = process.env.VC_PREMIUM_OUTPUT;
    if (output) fs.mkdirSync(output, { recursive: true });

    const browser = await chromium.launch({ executablePath: chrome, headless: true });
    const desktop = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
    const page = await desktop.newPage();
    const open = async (target, route) => {
        const response = await target.goto(base + route);
        assert.equal(response.status(), 200, route);
    };
    const shot = async (target, file, fullPage = false) => {
        if (!output) return;
        await target.evaluate(async withFullPage => {
            if (withFullPage) {
                for (const image of document.images) image.loading = 'eager';
            }
            await Promise.race([
                Promise.all([document.fonts.ready, ...[...document.images]
                    .filter(image => image.loading !== 'lazy')
                    .map(image => image.decode().catch(() => {}))]),
                new Promise(resolve => setTimeout(resolve, 4000)),
            ]);
        }, fullPage);
        await target.screenshot({ path: path.join(output, file + '.png'), fullPage });
    };

    try {
        const h1 = page.locator('[data-carousel-content] h1');
        const carousel = page.locator('[data-carousel]');
        await open(page, '/');
        assert.equal(await carousel.locator('[data-slide]').count(), 7);
        await page.locator('.site-header .premium-brand img').evaluate(img => img.decode());
        assert.match((await page.request.get(base + '/assets/images/brand/viet-cinema-icon.svg')).headers()['content-type'], /image\/svg\+xml/);
        const heroAsset = await carousel.locator('.hero-art img').evaluate(img => img.decode().then(() => [img.naturalWidth, img.naturalHeight]));
        assert(heroAsset[0] / heroAsset[1] > 1.7);
        const first = await h1.textContent();
        await page.waitForFunction(initial => document.querySelector('[data-carousel-content] h1').textContent !== initial, first, { timeout: 8500 });
        const auto = await h1.textContent();
        await carousel.locator('[data-slide-toggle]').click();
        await page.mouse.move(0, 0);
        await page.locator('[data-slide-toggle]').evaluate(element => element.blur());
        await page.waitForTimeout(6250);
        assert.equal(await h1.textContent(), auto);
        await carousel.locator('[data-slide-step="1"]').click();
        assert.notEqual(await h1.textContent(), auto);
        await carousel.locator('[data-slide-step="-1"]').click();
        assert.equal(await h1.textContent(), auto);
        await carousel.locator('[data-slide-toggle]').click();
        await carousel.locator('[data-slide-toggle]').evaluate(element => element.blur());
        await page.mouse.move(0, 0);
        await page.waitForFunction(initial => document.querySelector('[data-carousel-content] h1').textContent !== initial, auto, { timeout: 8500 });
        await page.evaluate(() => {
            const trailer = document.createElement('a');
            trailer.setAttribute('data-trailer', '');
            trailer.addEventListener('click', event => event.preventDefault());
            document.querySelector('[data-carousel-content]').append(trailer);
            trailer.click();
            trailer.remove();
        });
        assert.match(await carousel.locator('[data-slide-toggle]').getAttribute('aria-label'), /Phát banner/);
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await open(page, '/');
        assert.match(await carousel.locator('[data-slide-toggle]').getAttribute('aria-label'), /Phát banner/);
        assert.equal(await page.locator('#top-phim').textContent(), 'Top 10 phim bán chạy');
        assert.equal(await page.locator('.premium-row-ranking .premium-card').count(), 10);
        const totals = (await page.locator('.premium-row-ranking .premium-card-info p').allTextContents())
            .map(item => Number(item.match(/\d+/)[0]));
        assert(totals.every((item, index) => index === 0 || item <= totals[index - 1]));
        await carousel.locator('[data-slide="0"]').click();
        await shot(page, 'after-home-1440', true);
        console.log('PASS [premium] Brand, seven wide banners, six-second autoplay, pause/play, navigation, reduced motion and verified ranking');

        const rail = page.locator('.premium-row-featured');
        const track = rail.locator('[data-rail-track]');
        const peek = page.locator('.movie-hover-panel');
        const firstCard = track.locator('[data-movie-preview]').first();
        const previewBounds = () => peek.evaluate(element => {
            const rect = element.getBoundingClientRect();
            return rect.left >= 0 && rect.top >= 0 && rect.right <= innerWidth + 1 && rect.bottom <= innerHeight + 1;
        });
        const prior = await track.locator('[data-movie-preview]').nth(1).evaluate(element => element.offsetLeft);
        assert(await page.evaluate(() => matchMedia('(hover: hover) and (pointer: fine)').matches));
        await firstCard.locator('.premium-art-link').scrollIntoViewIfNeeded();
        await firstCard.locator('.premium-art-link').hover();
        await peek.waitFor({ state: 'visible', timeout: 5000 });
        assert(await previewBounds());
        assert.equal(await peek.getAttribute('data-side'), 'right');
        assert.equal(await track.locator('[data-movie-preview]').nth(1).evaluate(element => element.offsetLeft), prior);
        await shot(page, 'after-hover-left-1440');
        await page.keyboard.press('Escape');
        await rail.locator('[data-rail-next]').click();
        await page.waitForFunction(() => document.querySelector('.premium-row-featured [data-rail-track]').scrollLeft > 0);
        const lastCard = track.locator('[data-movie-preview]').last();
        await lastCard.locator('.premium-art-link').scrollIntoViewIfNeeded();
        await lastCard.locator('.premium-art-link').hover();
        await peek.waitFor({ state: 'visible', timeout: 5000 });
        assert(await previewBounds());
        assert.equal(await peek.getAttribute('data-side'), 'left');
        await shot(page, 'after-hover-right-1440');
        await page.keyboard.press('Escape');
        const opener = lastCard.locator('[data-movie-preview-link]').last();
        await opener.focus();
        await peek.waitFor({ state: 'visible' });
        assert.equal(await opener.getAttribute('aria-expanded'), 'true');
        await page.keyboard.press('Tab');
        assert(await peek.evaluate(element => element.contains(document.activeElement)));
        await page.keyboard.press('Escape');
        assert(await opener.evaluate(element => document.activeElement === element));
        assert.equal(await opener.getAttribute('aria-expanded'), 'false');

        for (const [id, status, cta] of [
            ['films-now', 'Đang chiếu', 'Đặt vé'],
            ['films-soon', 'Sắp chiếu', 'Xem lịch sắp chiếu'],
            ['films-ended', 'Đã kết thúc', null],
        ]) {
            const row = page.locator('.premium-row[aria-labelledby="' + id + '"]');
            const card = row.locator('[data-movie-preview]').first();
            await card.locator('h3 a').focus();
            await peek.waitFor({ state: 'visible' });
            assert.equal((await peek.locator('.customer-screening').textContent()).trim(), status);
            assert(await peek.locator('.movie-hover-panel__dates time').first().isVisible());
            assert(await peek.locator('.movie-hover-panel__desc').evaluate(element => {
                const style = getComputedStyle(element);
                return style.webkitLineClamp === '2' && style.overflow === 'hidden'
                    && element.clientHeight > 0 && element.clientHeight <= 2 * parseFloat(style.lineHeight) + 1;
            }));
            assert.equal(await peek.locator('a[href^="/showtimes"]').count(), cta === null ? 0 : 1);
            if (cta !== null) assert(await peek.getByRole('link', { name: cta }).isVisible());
            await page.keyboard.press('Escape');
        }

        const search = page.getByRole('combobox', { name: 'Tìm phim toàn trang' });
        const listbox = page.locator('[data-premium-search]').getByRole('listbox');
        await search.fill('hanh dong');
        await listbox.getByRole('option').filter({ hasText: 'Hành động' }).waitFor();
        await search.fill('buc thu sau mua');
        const suggestion = listbox.getByRole('option').filter({ hasText: 'Bức thư sau mưa' });
        await suggestion.waitFor();
        assert(await suggestion.locator('img').isVisible());
        await search.press('ArrowDown');
        await search.press('Enter');
        await page.waitForURL(/\/movies\/\d+$/);
        assert.match(await page.locator('h1').textContent(), /Bức thư sau mưa/);
        for (const [slug, total] of [['now', 30], ['soon', 20], ['ended', 10]]) {
            await open(page, '/movies?status=' + slug);
            assert.equal((await page.locator('.catalog-summary').textContent()).trim(), total + ' phim');
            if (slug === 'ended') assert.equal(await page.locator('.movie-card a[href^="/showtimes"]').count(), 0);
        }
        await open(page, '/movies?collection=action');
        assert.match(await page.locator('h1').textContent(), /Hành động và phiêu lưu/);
        await open(page, '/movies?top=1&sort=popular');
        assert(await page.locator('.movie-card').count() > 0);
        await open(page, '/movies?q=khong-co-phim-nay-tai-rap');
        assert(await page.getByText('Không tìm thấy phim', { exact: true }).isVisible());
        console.log('PASS [premium] Rail scrolling, both unclipped preview edges, keyboard, accentless suggestions, volumes, genre and empty state');

        const mobile = await browser.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, reducedMotion: 'reduce' });
        const phone = await mobile.newPage();
        await open(phone, '/');
        const phoneTitle = await phone.locator('[data-carousel-content] h1').textContent();
        await phone.locator('[data-carousel]').evaluate(hero => {
            const before = { clientX: 280, clientY: 180, identifier: 1, target: hero };
            const after = { ...before, clientX: 120 };
            hero.dispatchEvent(new TouchEvent('touchstart', { touches: [new Touch(before)] }));
            hero.dispatchEvent(new TouchEvent('touchend', { changedTouches: [new Touch(after)] }));
        });
        assert.notEqual(await phone.locator('[data-carousel-content] h1').textContent(), phoneTitle);
        assert(await phone.locator('[data-rail-track]').first().evaluate(element => element.scrollWidth > element.clientWidth));
        await open(phone, '/');
        await shot(phone, 'after-home-390', true);
        const phoneCard = phone.locator('.premium-row-featured [data-movie-preview-link]').first();
        const phoneDetail = await phoneCard.getAttribute('href');
        await phoneCard.tap();
        const sheet = phone.getByRole('dialog');
        assert(await sheet.isVisible());
        assert.equal(await sheet.getByRole('link', { name: 'Xem chi tiết' }).getAttribute('href'), phoneDetail);
        assert.equal(await phone.locator('.movie-hover-panel').isVisible(), false);
        await sheet.getByRole('button', { name: 'Đóng thông tin phim' }).tap();
        await sheet.waitFor({ state: 'hidden' });
        await phone.locator('.mobile-nav > summary').tap();
        assert(await phone.locator('.mobile-nav').getByRole('link', { name: 'Vé của tôi' }).isVisible());

        await page.route('**/still-*.webp', request => request.fulfill({ status: 404, body: 'Fixture image unavailable' }));
        await open(page, '/');
        await rail.locator('img[data-premium-image]').first().scrollIntoViewIfNeeded();
        await page.waitForFunction(() => document.querySelector('.premium-row-featured img[data-premium-image]').src.endsWith('/cinema-backdrop.webp'));
        await page.unroute('**/still-*.webp');

        for (const width of [360, 390, 768, 1024, 1366, 1440, 1920]) {
            await page.setViewportSize({ width, height: 950 });
            for (const route of ['/', '/movies', '/showtimes', '/login', '/register', '/booking']) {
                await open(page, route);
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), width + ' overflow ' + route);
            }
        }
        await page.setViewportSize({ width: 1440, height: 950 });
        await open(page, '/login');
        await page.locator('#email').fill('premium-admin@example.test');
        await page.locator('#password').fill(demoPassword);
        await Promise.all([page.waitForURL(base + '/admin'), page.locator('form.panel button[type=submit]').click()]);
        assert(await page.locator('.admin-sidebar-brand img.admin-brand-full').isVisible());
        assert((await page.request.get(base + '/admin/movies')).ok());
        console.log('PASS [premium] Mobile touch, failed artwork fallback, Admin brand and six routes at all seven widths');
    } finally {
        await browser.close();
    }
};
