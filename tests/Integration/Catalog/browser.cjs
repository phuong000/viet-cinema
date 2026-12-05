'use strict';

const assert = require('node:assert/strict');

module.exports = async function catalogBrowser({ chromium, executablePath, base, demoPassword, posterFixture }) {
    const browser = await chromium.launch({ executablePath, headless: true });
    const sizes = [[360, 800], [390, 844], [768, 1024], [1024, 900], [1366, 768], [1440, 900], [1920, 1080]];
    let passed = 0;

    async function fits(page, label) {
        await page.waitForLoadState('domcontentloaded');
        await page.evaluate(() => document.fonts.ready);
        assert(await page.locator('main h1').isVisible(), label + ' has no heading');
        const layout = await page.evaluate(() => {
            const outside = [...document.querySelectorAll('main :is(button, a, select, textarea, input:not([type=hidden]))')]
                .filter(element => element.offsetWidth > 0 && !element.closest('[data-scroll-region]'))
                .flatMap(element => {
                    const box = element.getBoundingClientRect();
                    return box.left >= -1 && box.right <= innerWidth + 1 ? [] :
                        [{ selector: element.className, left: box.left, right: box.right }];
                });
            return { viewport: innerWidth, document: document.documentElement.scrollWidth, outside };
        });
        assert(layout.document <= layout.viewport && layout.outside.length === 0,
            label + ' has horizontal overflow ' + JSON.stringify(layout));
        console.log('PASS [responsive-catalog] ' + label);
        passed++;
    }

    try {
        for (const [width, height] of sizes) {
            const size = width + 'x' + height;
            const context = await browser.newContext({ viewport: { width, height } });
            try {
                const page = await context.newPage();
                const errors = [];
                page.on('pageerror', error => errors.push(error.message));
                assert.equal((await page.goto(base + '/')).status(), 200);
                assert(await page.locator('main .movie-card').count() > 0);
                await fits(page, size + ' home with MySQL movies');

                await page.goto(base + '/movies');
                const form = page.locator('main form[action="/movies"]');
                await form.getByLabel('Tên phim, đạo diễn hoặc thể loại').fill('Catalog page');
                await form.getByLabel('Thể loại', { exact: true }).selectOption({ label: 'Catalog Beta <mẫu>' });
                await Promise.all([page.waitForURL(url => url.searchParams.has('category')),
                    form.getByRole('button', { name: 'Tìm phim' }).click()]);
                assert.equal(await page.locator('main .movie-card').count(), 12);
                await Promise.all([page.waitForURL(url => url.searchParams.get('page') === '2',
                    { waitUntil: 'domcontentloaded' }), page.getByRole('link', { name: 'Trang sau' }).click()]);
                assert.equal(await page.locator('main .movie-card').count(), 1);
                await fits(page, size + ' search, genre filter and pagination');
                let detail = page.locator('main .movie-card h3 a');
                const detailUrl = new URL(await detail.getAttribute('href'), base).href;
                if (await detail.getAttribute('aria-haspopup') === 'dialog') {
                    await detail.click();
                    detail = page.locator('#movie-preview-sheet[open]').getByRole('link', { name: 'Xem chi tiết' });
                }
                await Promise.all([page.waitForURL(detailUrl, { waitUntil: 'domcontentloaded' }), detail.click()]);
                assert.ok((await page.locator('main h1').innerText()).includes('Catalog page'));
                await fits(page, size + ' movie detail by ID');
                await page.locator('.film-tags .tag').first().evaluate(tag => {
                    tag.textContent = 'KhoaHocVienTuong'.repeat(6);
                });
                await fits(page, size + ' movie detail with a long genre label');

                assert.equal((await page.goto(base + '/login')).status(), 200, size + ' login form');
                await page.locator('#email').fill('demo1@example.test');
                await page.getByLabel('Mật khẩu', { exact: true }).fill(demoPassword);
                await Promise.all([page.waitForURL(base + '/admin'),
                    page.locator('form.panel button[type=submit]').click()]);

                const adminPages = ['/admin', '/admin/movies', '/admin/movies/new', '/admin/categories',
                    '/admin/categories/new', '/admin/users'];
                for (const url of adminPages) {
                    assert.equal((await page.goto(base + url)).status(), 200);
                    await fits(page, size + ' ' + url);
                }

                if (width === 390) {
                    await page.goto(base + '/admin/movies/new');
                    await page.getByLabel('Tên phim', { exact: true }).fill('Catalog browser workflow');
                    await page.getByLabel('Thời lượng (phút)').fill('103');
                    await page.getByLabel('Trạng thái công bố', { exact: true }).selectOption('PUBLISHED');
                    await page.getByRole('checkbox', { name: 'Catalog Beta <mẫu>' }).check();
                    await page.getByLabel('Poster phim').setInputFiles(posterFixture);
                    await Promise.all([page.waitForURL(/\/admin\/movies\/\d+\/edit$/), page.getByRole('button', { name: 'Lưu phim' }).click()]);
                    await page.getByRole('status').filter({ hasText: 'Đã thêm phim.' }).waitFor();
                    const id = new URL(page.url()).pathname.split('/')[3];
                    await page.goto(base + '/movies/' + id);
                    const poster = page.locator('.detail-grid > .poster-with-image img');
                    assert(await poster.evaluate(element => element.decode().then(() => element.naturalWidth > 0)));
                    await page.goto(base + '/admin/movies/' + id + '/delete');
                    await Promise.all([page.waitForURL(base + '/admin/movies'),
                        page.getByRole('button', { name: 'Xác nhận xóa' }).click()]);
                    assert.equal((await page.goto(base + '/movies/' + id)).status(), 404);
                    console.log('PASS [responsive-catalog] 390x844 create with poster, confirm and delete in browser');
                    passed++;
                }
                assert.deepEqual(errors, []);
            } finally {
                await context.close();
            }
        }
    } finally {
        await browser.close();
    }
    console.log('TOTAL RESPONSIVE CATALOG: ' + passed + ' passed; Chrome ' + browser.version());
};
