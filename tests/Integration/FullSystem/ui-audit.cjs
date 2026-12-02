'use strict';

const assert = require('node:assert/strict');

const renderRoles = {
    guest: ['/', '/movies', '/movies/6', '/showtimes', '/booking', '/login', '/register', '/admin/demo'],
    customer: ['/', '/movies', '/movies/6', '/showtimes', '/booking'],
    admin: ['/admin', '/admin/movies', '/admin/categories', '/admin/rooms', '/admin/seats', '/admin/showtimes',
        '/admin/bookings', '/admin/combos', '/admin/discounts', '/admin/payments', '/admin/tickets', '/admin/users'],
};

function routeShape(url) {
    return url.pathname.replace(/\/(?:[0-9]+|[A-F0-9]{32})(?=\/|$)/g, '/:id')
        + '?' + [...url.searchParams.keys()].sort().join('&');
}

async function cinematicControls({ base, guest, customer, admin, customerDetails }) {
    await guest.setViewportSize({ width: 390, height: 844 });
    await guest.goto(base + '/');
    const title = await guest.locator('.cinema-hero h1').textContent();
    const carouselControl = guest.locator('[data-slide-step="1"]');
    await carouselControl.focus();
    await guest.keyboard.press('ArrowRight');
    assert.notEqual(await guest.locator('.cinema-hero h1').textContent(), title, 'ArrowRight advances the featured film');
    await guest.keyboard.press('ArrowLeft');
    assert.equal(await guest.locator('.cinema-hero h1').textContent(), title, 'ArrowLeft restores the featured film');

    const quick = guest.locator('[data-quick-book]');
    const film = await quick.locator('select[name=movie]').selectOption({ index: 1 });
    const date = await quick.locator('select[name=day] option[data-movies]:not(:disabled)').first().getAttribute('value');
    await quick.locator('select[name=day]').selectOption(date);
    await quick.getByRole('button', { name: 'Xem suất chiếu' }).click();
    assert.equal(new URL(guest.url()).searchParams.get('movie'), film[0]);
    assert.equal(new URL(guest.url()).searchParams.get('day'), date);
    assert(await guest.locator('.showtime-card').count() > 0);

    await guest.goto(base + '/movies?status=soon');
    assert.equal(await guest.locator('#catalog-status').inputValue(), 'soon');
    assert(await guest.locator('.movie-card').count() > 0);
    await guest.goto(base + '/movies?status=now');
    assert.equal(await guest.locator('#catalog-status').inputValue(), 'now');
    assert(await guest.locator('.movie-card').count() > 0);

    await customer.goto(base + customerDetails[0]);
    const tile = customer.locator('.seat-tile.available').first();
    await tile.click();
    assert.equal(await customer.locator('[data-selected-seats]').textContent(), await tile.locator('input').getAttribute('data-seat-label'));
    await tile.click();

    await customer.goto(base + customerDetails[1]);
    await customer.locator('[data-hold-ms]').waitFor();
    const timer = await customer.locator('[data-hold-ms]').textContent();
    assert.match(timer, /^\d{2}:\d{2}$/);
    await customer.waitForFunction(previous => document.querySelector('[data-hold-ms]').textContent !== previous, timer);
    await customer.locator('.booking-progress a[href="#payment"]').click();
    await customer.locator('[data-checkout-step="4"][aria-current=step]').waitFor();

    await admin.goto(base + '/admin');
    const totals = await admin.locator('.chart-plot meter').evaluateAll(meters => meters.map(meter => meter.value));
    assert.equal(totals.length, 14, 'Show fourteen local calendar days');
    assert(totals.some(total => total > 0), 'Show settled payment data from the fixture');
    await admin.goto(base + '/admin/showtimes');
    await admin.locator('[data-record-status]').selectOption('CLOSED');
    const showtimeStatuses = await admin.locator('#showtime-records > :visible').evaluateAll(rows => rows.map(row => row.dataset.status));
    assert(showtimeStatuses.length > 0 && showtimeStatuses.every(status => status === 'CLOSED'));
}

module.exports = async function auditUi({ base, guest, customer, admin, customerDetails, adminDetails }) {
    await cinematicControls({ base, guest, customer, admin, customerDetails });
    console.log('PASS [Cinematic UI] Carousel, lịch chiếu, chọn ghế, giữ ghế, thanh toán, biểu đồ và bộ lọc');
    const scopes = [
        ['guest', guest, renderRoles.guest],
        ['customer', customer, [...renderRoles.customer, ...customerDetails]],
        ['admin', admin, [...renderRoles.admin, ...adminDetails]],
    ];
    const widths = [360, 768, 1440];
    let screens = 0;
    let controls = 0;
    let checkedLinks = 0;
    let checkedForms = 0;
    for (const [role, page, routes] of scopes) {
        const badEvents = [];
        const probeLinks = new Set();
        const probePosts = new Set();
        const consoleListener = message => {
            if (['warning', 'error'].includes(message.type())) badEvents.push(message.type() + ': ' + message.text());
        };
        const pageError = error => badEvents.push(error.message);
        const responseListener = response => {
            if (['stylesheet', 'script', 'image'].includes(response.request().resourceType()) && response.status() >= 400) {
                badEvents.push('Asset ' + new URL(response.url()).pathname + ' returned ' + response.status());
            }
        };
        const requestFailure = request => {
            if (['stylesheet', 'script', 'image'].includes(request.resourceType())) {
                badEvents.push('Failed asset load: ' + new URL(request.url()).pathname + ' (' + request.failure()?.errorText + ')');
            }
        };
        page.on('console', consoleListener);
        page.on('pageerror', pageError);
        page.on('response', responseListener);
        page.on('requestfailed', requestFailure);
        try {
            for (const width of widths) {
                await page.setViewportSize({ width, height: width === 360 ? 800 : 1000 });
                const seenGlobal = new Set();
                for (const route of routes) {
                    const label = role + ' ' + width + 'px ' + route;
                    assert.equal((await page.goto(base + route)).status(), 200, label);
                    assert(await page.locator('main h1').isVisible(), label + ' heading');
                    const metrics = await page.evaluate(() => ({
                        overflow: document.documentElement.scrollWidth - innerWidth,
                        outside: [...document.querySelectorAll('a:not(.skip-link), button, input:not([type=hidden]), select, textarea')]
                            .filter(element => element.getClientRects().length && !element.closest('[data-scroll-region]'))
                            .map(element => ({ box: element.getBoundingClientRect(), name: element.name || element.textContent.trim() }))
                            .filter(item => item.box.left < -1 || item.box.right > innerWidth + 1)
                            .map(item => item.name),
                        styles: [...document.styleSheets].map(sheet => sheet.href && new URL(sheet.href).pathname),
                    }));
                    assert(metrics.overflow <= 1 && metrics.outside.length === 0, label + ' overflow ' + JSON.stringify(metrics));
                    assert(metrics.styles.includes('/assets/css/app.css'), label + ' missing shared CSS');
                    assert(metrics.styles.includes(role === 'admin' ? '/assets/css/admin.css' : '/assets/css/booking.css')
                        || route === '/admin/demo', label + ' missing layout CSS');
                    assert.deepEqual(badEvents, [], label + ' console/assets');

                    const seen = new Set();
                    const widgets = page.locator('a:not(.skip-link), button, input:not([type=hidden]), select, textarea');
                    const visible = await widgets.evaluateAll(elements => elements.flatMap((element, index) => {
                        const box = element.getBoundingClientRect();
                        if (!box.width || !box.height || getComputedStyle(element).visibility !== 'visible'
                            || element.matches(':disabled') || element.closest('[aria-disabled="true"]')) return [];
                        return [{
                            index, label: element.textContent.trim(), href: element.getAttribute('href'),
                            name: element.name || element.id, action: element.closest('form')?.getAttribute('action'),
                            type: element.tagName, region: element.closest('header, footer, .admin-sidebar')?.className,
                        }];
                    }));
                    for (const identity of visible) {
                        const href = identity.href ? new URL(identity.href, page.url()) : null;
                        const kind = href
                            ? routeShape(href) + ' ' + (['a', 'span'].includes(identity.type.toLowerCase()) ? 'link' : identity.type)
                            : [identity.type, identity.name, identity.action, identity.type === 'BUTTON' ? identity.label : ''].join(' ');
                        const previous = identity.region ? seenGlobal : seen;
                        const signature = [identity.region, kind].join(' ');
                        if (previous.has(signature)) continue;
                        previous.add(signature);
                        const widget = widgets.nth(identity.index);
                        if (identity.name === 'ghe[]') {
                            const tile = widget.locator('xpath=..');
                            await tile.click();
                            assert(await widget.isChecked(), label + ' seat tile selection');
                            await tile.click();
                            assert(!await widget.isChecked(), label + ' seat tile deselection');
                        } else if (identity.type === 'INPUT' && await widget.getAttribute('type') === 'file') {
                            await widget.focus();
                            assert(await widget.evaluate(element => document.activeElement === element), label + ' file input focus');
                        } else {
                            try {
                                await widget.click({ trial: true });
                            } catch (error) {
                                throw new Error(label + ' cannot interact with ' + kind + '\n' + error.message);
                            }
                        }
                        controls++;
                        if (!href || href.origin !== base || href.hash || probeLinks.has(routeShape(href))) continue;
                        probeLinks.add(routeShape(href));
                        assert.equal((await page.request.get(href.href)).status(), 200, label + ' link ' + href.pathname);
                        checkedLinks++;
                    }

                    for (const form of await page.locator('form').all()) {
                        const action = await form.getAttribute('action');
                        assert(action?.startsWith('/'), label + ' local form action');
                        if ((await form.getAttribute('method'))?.toLowerCase() !== 'post') continue;
                        assert.match(await form.locator('input[name="_token"]').inputValue(), /^[0-9a-f]{64}$/, label + ' CSRF');
                        const signature = routeShape(new URL(action, base));
                        if (probePosts.has(signature)) continue;
                        probePosts.add(signature);
                        const rejected = await page.request.post(base + action, { form: {}, maxRedirects: 0 });
                        assert.equal(rejected.status(), 403, label + ' form without CSRF ' + action);
                        checkedForms++;
                    }
                    screens++;
                }

                if (role === 'admin') {
                    for (const route of renderRoles.admin) {
                        await page.goto(base + (route === '/admin' ? '/admin/movies' : '/admin'));
                        const menu = page.getByRole('navigation', { name: 'Điều hướng quản trị' });
                        await Promise.all([
                            page.waitForEvent('load'),
                            menu.locator('a[href="' + route + '"]').click(),
                        ]);
                        assert.equal(new URL(page.url()).pathname, route, 'Admin sidebar navigation ' + width + 'px');
                    }
                }
                assert.deepEqual(badEvents, [], role + ' console/assets at ' + width + 'px');
                console.log('PASS [RC UI] ' + role + ' ' + width + 'px · ' + routes.length + ' màn hình');
            }
        } finally {
            page.off('console', consoleListener);
            page.off('pageerror', pageError);
            page.off('response', responseListener);
            page.off('requestfailed', requestFailure);
        }
    }
    return { screens, controls, checkedLinks, checkedForms, menuNavigations: renderRoles.admin.length * widths.length, cinematicControls: 'PASS' };
};
