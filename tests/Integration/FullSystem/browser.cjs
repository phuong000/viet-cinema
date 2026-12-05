'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const path = require('node:path');
const { setTimeout: delay } = require('node:timers/promises');
const { accountPhone, assertContact, comboImage, contact, exerciseCheckout, imageOrigin, mockImages } = require('./checkout.cjs');

module.exports = async function fullSystem({ chromium, chrome, base, second, demoPassword, php, testEnvironment, start, root, roomRc }) {
    const browser = await chromium.launch({ executablePath: chrome, headless: true });
    const stateFile = path.join(__dirname, 'state.php');
    const verified = [];
    const mark = label => { verified.push(label); console.log('PASS [full-system] ' + label); };
    const state = (command, key = '-') => {
        const result = spawnSync(php, [stateFile, command, key], { cwd: root, env: testEnvironment, encoding: 'utf8', windowsHide: true });
        assert.equal(result.status, 0, result.stderr || 'MySQL state check failed');
        return result.stdout ? JSON.parse(result.stdout) : null;
    };
    const password = randomBytes(24).toString('hex');
    const customerEmail = 'full-system-' + randomBytes(6).toString('hex') + '@example.test';
    const viewport = { width: 390, height: 844 };
    const adminContext = await browser.newContext({ viewport });
    const customerContext = await browser.newContext({ viewport });
    const rivalContext = await browser.newContext({ viewport });
    const guestContext = await browser.newContext({ viewport });
    const admin = await adminContext.newPage();
    const customer = await customerContext.newPage();
    const errors = [];
    for (const page of [admin, customer]) page.on('pageerror', error => errors.push(error.message));

    async function visit(page, route, status = 200) {
        const response = await page.goto(base + route);
        assert.equal(response.status(), status, route);
    }

    async function post(context, route, form, formPage = route, status = 303, worker = base) {
        const response = await context.request.get(base + formPage);
        assert.equal(response.status(), 200, 'Form ' + formPage);
        const csrf = (await response.text()).match(/name="_token" value="([a-f0-9]{64})"/)?.[1];
        assert.ok(csrf, 'Missing form token ' + formPage);
        const write = await context.request.post(worker + route, { form: { ...form, _token: csrf }, maxRedirects: 0 });
        assert.equal(write.status(), status, 'POST ' + route);
        return write;
    }

    async function login(page, email, secret, destination) {
        await visit(page, '/login');
        await page.locator('#email').fill(email);
        await page.locator('#password').fill(secret);
        await Promise.all([page.waitForURL(base + destination), page.locator('main form button[type=submit]').click()]);
    }

    async function fit(page, label) {
        await page.waitForLoadState('load');
        assert(await page.locator('main h1').isVisible(), label);
        const layout = await page.evaluate(() => ({
            viewport: innerWidth, content: document.documentElement.scrollWidth,
            outside: [...document.querySelectorAll('body *')].filter(node => {
                const box = node.getBoundingClientRect();
                return box.width > 0 && box.right > innerWidth + 1;
            }).map(node => node.tagName + '.' + node.className).slice(0, 8),
        }));
        assert(layout.content <= layout.viewport + 1, 'Overflow ' + label + ' ' + JSON.stringify(layout));
    }

    try {
        await admin.route(imageOrigin + '/**', route => route.fulfill({
            contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48"></svg>',
        }));
        for (const route of ['/admin/rooms', '/admin/showtimes', '/admin/combos', '/admin/discounts', '/admin/bookings', '/admin/payments', '/admin/tickets']) {
            assert.equal((await guestContext.request.get(base + route)).status(), 401, route);
        }
        await login(admin, 'demo1@example.test', demoPassword, '/admin');
        assert.equal((await adminContext.request.post(base + '/admin/rooms/new', { form: {} })).status(), 403);
        const roomName = 'Phòng tích hợp E2E';
        await post(adminContext, '/admin/rooms/new', { ten_phong: roomName, so_hang: '3', so_ghe_moi_hang: '9' });
        await visit(admin, '/admin/rooms');
        const roomMap = await admin.locator('.admin-record').filter({ hasText: roomName }).getByText('Sơ đồ ghế').getAttribute('href');
        const roomUrl = new URL(roomMap, base).pathname;
        const room = roomUrl.split('/')[3];
        const seatForm = roomUrl + '/new';
        for (const number of [1, 2, 3, 4, 5]) {
            await post(adminContext, seatForm, { hang_ghe: 'A', so_ghe: String(number), loai_ghe: number === 2 ? 'VIP' : 'STANDARD' });
        }
        await post(adminContext, seatForm, { hang_ghe: 'A', so_ghe: '2', loai_ghe: 'VIP' }, seatForm, 422);
        await post(adminContext, '/admin/rooms/' + room + '/edit', { ten_phong: roomName, so_hang: '1', so_ghe_moi_hang: '1' },
            '/admin/rooms/' + room + '/edit', 422);
        await post(adminContext, '/admin/rooms/' + room + '/delete', {}, '/admin/rooms/' + room + '/delete', 409);
        mark('Cinema creates room and classified seats, rejects duplicate and unsafe changes');

        await visit(admin, '/admin/showtimes/new');
        const movie = await admin.locator('select[name=ma_phim] option[value="6"]').getAttribute('value');
        const localStart = new Date(Date.now() + 32 * 3600000).toISOString().slice(0, 16);
        const showInput = { ma_phim: movie, ma_phong: room, gio_bat_dau: localStart, dinh_dang: '2D', gia_ve: '90000', trang_thai: 'OPEN' };
        await post(adminContext, '/admin/showtimes/new', showInput);
        await post(adminContext, '/admin/showtimes/new', showInput, '/admin/showtimes/new', 409);
        await visit(admin, '/admin/showtimes?room=' + room);
        const editLink = await admin.locator('.admin-record').filter({ hasText: roomName }).first()
            .getByText('Chỉnh sửa', { exact: true }).getAttribute('href');
        const edit = new URL(editLink, base).pathname;
        const showtime = edit.split('/')[3];
        await post(adminContext, edit, showInput);
        mark('Showtime admin writes and rejects schedule overlap');

        await post(adminContext, '/admin/combos/new', { ten_combo: 'Combo E2E', gia: '24000', mo_ta: 'Bắp và nước',
            hinh_anh: comboImage, hoat_dong: '1' });
        await post(adminContext, '/admin/combos/new', { ten_combo: 'Ảnh không hợp lệ', gia: '1200',
            hinh_anh: 'http://invalid.example.test/image.webp', hoat_dong: '1' }, '/admin/combos/new', 422);
        await post(adminContext, '/admin/combos/new', { ten_combo: 'Combo xóa E2E', gia: '1000', hoat_dong: '0' });
        await visit(admin, '/admin/combos?q=Combo+x%C3%B3a+E2E');
        const removeCombo = await admin.locator('.admin-record').getByText('Xóa', { exact: true }).getAttribute('href');
        await post(adminContext, removeCombo, {});
        await visit(admin, '/admin/combos?q=Combo+E2E');
        const editCombo = new URL(await admin.locator('.admin-record').getByText('Chỉnh sửa').getAttribute('href'), base).pathname;
        const combo = editCombo.split('/')[3];
        if (roomRc) {
            await visit(admin, editCombo);
            assert.equal(await admin.locator('#ten_combo').inputValue(), 'Combo E2E');
            assert.equal(await admin.locator('#gia').inputValue(), '24000');
        }
        await post(adminContext, editCombo, { ten_combo: 'Combo E2E', gia: '25000', mo_ta: 'Bắp và nước',
            hinh_anh: comboImage, hoat_dong: '1' });
        const brokenCombo = { ten_combo: 'Combo ảnh lỗi E2E', gia: '1000', hinh_anh: imageOrigin + '/missing.svg', hoat_dong: '1' };
        await post(adminContext, '/admin/combos/new', brokenCombo);
        await visit(admin, '/admin/combos?q=' + encodeURIComponent(brokenCombo.ten_combo));
        const brokenComboEdit = await admin.locator('.admin-record').getByText('Chỉnh sửa').getAttribute('href');
        state('invalid-combo-image');
        await mockImages(customer);
        const coupon = { ma_code: 'E2E20', loai_giam: 'PERCENT', gia_tri_giam: '20', han_su_dung: localStart, so_lan_toi_da: '1', hoat_dong: '1' };
        await post(adminContext, '/admin/discounts/new', coupon);
        await post(adminContext, '/admin/discounts/new', coupon, '/admin/discounts/new', 422);
        await post(adminContext, '/admin/discounts/new', { ...coupon, ma_code: 'E2EDEL' });
        await visit(admin, '/admin/discounts?q=E2EDEL');
        const removeCoupon = await admin.locator('.admin-record').getByText('Xóa', { exact: true }).getAttribute('href');
        await post(adminContext, removeCoupon, {});
        await visit(admin, '/admin/discounts?q=E2E20');
        const editCoupon = new URL(await admin.locator('.admin-record').getByText('Chỉnh sửa').getAttribute('href'), base).pathname;
        await post(adminContext, editCoupon, coupon);
        mark('Combo and discount create, search, edit, delete and duplicate validation');

        await visit(customer, '/register');
        await customer.locator('#ho_ten').fill('Người mua E2E');
        await customer.locator('#email').fill(customerEmail);
        await customer.locator('#so_dien_thoai').fill(accountPhone);
        await customer.locator('#password').fill(password);
        await customer.locator('#password_confirmation').fill(password);
        await Promise.all([customer.waitForURL(base + '/login'), customer.locator('main form button[type=submit]').click()]);
        await login(customer, customerEmail, password, '/');
        assert.equal((await customerContext.request.get(base + '/admin/payments')).status(), 403);
        await visit(customer, '/movies/' + movie);
        await customer.getByRole('link', { name: 'Xem suất chiếu' }).click();
        await customer.locator('input[name=day]').fill(localStart.slice(0, 10));
        await customer.getByRole('button', { name: 'Tìm suất chiếu' }).click();
        assert.equal(new URL(customer.url()).searchParams.get('movie'), movie);
        const seatPath = '/showtimes/' + showtime + '/seats';
        await customer.locator('a[href^="' + seatPath + '?"]').click();
        await fit(customer, 'seat map');
        const regular = customer.getByRole('checkbox', { name: /A1 · STANDARD · Ghế trống/ });
        const vip = customer.getByRole('checkbox', { name: /A2 · VIP · Ghế trống/ });
        const seat = await vip.getAttribute('value');
        await regular.locator('xpath=..').click();
        await vip.press('Space');
        assert(await regular.isChecked() && await vip.isChecked(), 'Seat tile and keyboard must select their own seats');
        await customer.getByRole('button', { name: 'Giữ ghế và chọn combo' }).click();
        const checkout = new URL(customer.url()).pathname;
        assert.match(checkout, /^\/booking\/orders\/[A-F0-9]{32}\/checkout$/);
        const order = checkout.slice(0, -'/checkout'.length);
        const code = order.split('/').at(-1);
        assert.equal(state('snapshot', code).trang_thai, 'HELD');
        const held = await guestContext.request.get(base + seatPath);
        assert.match(await held.text(), /A2 · VIP · Đang giữ/);
        await exerciseCheckout({ customer, customerContext, customerEmail, checkout, order, code, combo, post, state, fit });
        await post(adminContext, brokenComboEdit, { ...brokenCombo, hoat_dong: '0' });
        mark('VC-008 custom and fallback images, combo quantities, live subtotal, validated contact and payment gate');
        await customer.locator('input[name="combos[' + combo + ']"]').fill('2');
        await customer.getByLabel('Mã giảm giá').fill('E2E20');
        await customer.getByRole('button', { name: 'Áp dụng và cập nhật tổng' }).click();
        await fit(customer, 'checkout');
        await customer.locator('.summary-total').getByText('194.000 ₫', { exact: true }).waitFor();
        await post(customerContext, checkout, { ...contact, ['combos[' + combo + ']']: '2',
            ma_code: 'E2E20', tong_tien: '1', gia: '1' });
        assert.equal(Number(state('snapshot', code).tong_tien), 194000);
        assert.equal(Number(state('snapshot', code).tien_giam), 36000);
        assert.equal(Number(state('snapshot', code).combos[0].gia), 25000);
        const pay = order + '/pay';
        const stale = { ket_qua: 'success', lan_thu_truoc: '0', tong_da_xem: '1' };
        await post(customerContext, pay, stale, checkout);
        assert.equal(state('snapshot', code).payments.length, 0);
        const failed = { ket_qua: 'failure', lan_thu_truoc: '0', tong_da_xem: '194000' };
        await post(customerContext, pay, failed, checkout);
        await post(customerContext, pay, failed, checkout);
        assert.deepEqual(state('snapshot', code).payments.map(row => row.trang_thai), ['FAILED']);
        await visit(customer, checkout);
        const cursor = await customer.locator('input[name=lan_thu_truoc]').getAttribute('value');
        await customer.getByRole('button', { name: 'Thanh toán mô phỏng', exact: true }).click();
        assert.equal(new URL(customer.url()).pathname, order);
        const final = state('snapshot', code);
        assert.equal(final.trang_thai, 'CONFIRMED');
        assertContact(final);
        assert.deepEqual(state('account', customerEmail),
            { ho_ten: 'Người mua E2E', email: customerEmail, so_dien_thoai: accountPhone });
        state('change-profile', customerEmail);
        assert.equal(state('account', customerEmail).ho_ten, 'Tên tài khoản sau cập nhật');
        assertContact(state('snapshot', code));
        assert.equal(await customer.locator('.order-note').textContent(), contact.nguoi_dat_ghi_chu);
        assert.equal(await customer.locator('.order-note b').count(), 0);
        assert.deepEqual(final.seats.map(row => row.trang_thai), ['SOLD', 'SOLD']);
        assert.deepEqual(final.payments.map(row => row.trang_thai), ['FAILED', 'SUCCESS']);
        assert.equal(final.tickets.length, 2);
        await fit(customer, 'ticket result');
        const qrImage = customer.locator('.cinema-ticket img[src$="/qr"]').first();
        const qr = await qrImage.getAttribute('src');
        const ticket = final.tickets.find(row => row.ma_ve === qr.split('/').at(-2));
        assert.ok(ticket);
        assert(await qrImage.evaluate(img => img.decode().then(() => img.naturalWidth > 0)));
        assert.match((await customerContext.request.get(base + qr)).headers()['content-type'], /image\/svg\+xml/);
        let scannedToken = ticket.ma_qr;
        if (process.env.VC_QR_DECODER) {
            const decode = require(path.resolve(process.env.VC_QR_DECODER));
            const image = await qrImage.evaluate(img => {
                const canvas = document.createElement('canvas');
                canvas.width = img.naturalWidth;
                canvas.height = img.naturalHeight;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = 'white';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0);
                return { width: canvas.width, height: canvas.height,
                    pixels: Array.from(ctx.getImageData(0, 0, canvas.width, canvas.height).data) };
            });
            scannedToken = decode(Uint8ClampedArray.from(image.pixels), image.width, image.height)?.data;
            assert.equal(scannedToken, ticket.ma_qr);
            console.log('PASS [QR decode] Rendered SVG decodes to the token stored on the issued ticket');
        }
        await visit(customer, '/booking');
        assert.equal(await customer.locator('a[href="' + order + '"]').count(), 1);
        mark('Browser E2E registration, login, film/day, seat, combo, discount, mock payment, QR and history');

        const rival = await rivalContext.newPage();
        await login(rival, 'demo3@example.test', demoPassword, '/');
        const legacyOrder = '1'.padStart(32, '0');
        await visit(rival, '/booking/orders/' + legacyOrder);
        assert(await rival.getByText('Đơn này chưa có thông tin người đặt được lưu.').isVisible());
        for (const target of [order, checkout, qr]) {
            assert.equal((await rivalContext.request.get(base + target)).status(), 404, target);
        }
        const customerToken = (await (await customerContext.request.get(base + '/booking')).text()).match(/name="_token" value="([a-f0-9]{64})"/)[1];
        const rivalToken = (await (await rivalContext.request.get(base + '/booking')).text()).match(/name="_token" value="([a-f0-9]{64})"/)[1];
        async function send(context, worker, target, form) {
            return context.request.post(worker + target, { form, maxRedirects: 0 });
        }
        assert.equal((await send(rivalContext, second, checkout, { ...contact, _token: rivalToken })).status(), 404);
        assert.equal((await send(customerContext, base, checkout, { ...contact, _token: customerToken,
            nguoi_dat_ho_ten: 'Không được ghi đè' })).headers().location, order);
        assertContact(state('snapshot', code));
        assert.equal((await send(rivalContext, second, pay, { ...failed, _token: rivalToken })).status(), 404);
        assert.equal((await send(rivalContext, second, order + '/cancel', { _token: rivalToken })).status(), 404);
        assert.equal((await send(rivalContext, second, order + '/review', { _token: rivalToken, so_sao: '5' })).status(), 404);
        assert.equal((await send(customerContext, base, pay, { ...failed, _token: customerToken, ket_qua: 'success', lan_thu_truoc: cursor })).status(), 303);
        assert.equal(state('snapshot', code).tickets.length, 2);
        assert.equal(state('snapshot', code).payments.length, 2);
        assert.equal((await send(customerContext, base, order + '/review', { _token: customerToken, so_sao: '5' })).status(), 303);
        assert.equal(state('snapshot', code).reviews, 0);
        mark('Authorization, CSRF and IDOR, early review denied, payment retries stay idempotent');

        await visit(admin, '/admin/tickets?q=' + encodeURIComponent(scannedToken));
        assert(!(await admin.content()).includes(scannedToken), 'QR content must stay out of the tickets table HTML');
        const lookup = await post(adminContext, '/admin/tickets/lookup', { token: scannedToken }, '/admin/tickets');
        assert.equal(lookup.headers().location, '/admin/tickets/' + ticket.ma_ve);
        await admin.locator('a[href="/admin/tickets/' + ticket.ma_ve + '"]').click();
        const ticketPage = new URL(admin.url()).pathname;
        admin.once('dialog', dialog => dialog.accept());
        await Promise.all([admin.waitForNavigation(), admin.getByRole('button', { name: 'Xác nhận sử dụng vé' }).click()]);
        await post(adminContext, ticketPage, {}, ticketPage, 409);
        assert.equal(state('snapshot', code).tickets.find(row => row.ma_ve === ticket.ma_ve).trang_thai, 'USED');
        await visit(admin, '/admin/bookings/' + code);
        await admin.getByText(/SUCCESS · 194.000 ₫/).waitFor();
        for (const value of Object.values(contact)) {
            assert(await admin.locator('.order-contact').getByText(value, { exact: true }).isVisible());
        }
        assert(await admin.getByText('Tên tài khoản sau cập nhật', { exact: false }).isVisible());
        const adminQr = '/admin/tickets/' + ticket.ma_ve + '/qr';
        assert.equal((await adminContext.request.get(base + adminQr)).headers()['content-type'], 'image/svg+xml');
        assert.equal((await customerContext.request.get(base + adminQr)).status(), 403);
        for (const name of [contact.nguoi_dat_ho_ten, 'Tên tài khoản sau cập nhật']) {
            await visit(admin, '/admin/bookings?q=' + encodeURIComponent(name));
            assert(await admin.locator('.admin-record').filter({ hasText: code }).getByText(contact.nguoi_dat_ho_ten).isVisible());
        }
        await visit(admin, '/admin/bookings/' + legacyOrder);
        assert(await admin.getByText('Đơn này chưa có thông tin người đặt được lưu.').isVisible());
        mark('VC-008 snapshot stays independent of the account; owner and Admin controls, historical order and QR');
        await visit(admin, '/admin/payments?q=' + code);
        assert.equal(await admin.locator('.admin-record').count(), 2);
        await visit(admin, '/admin');
        await admin.getByText('Doanh thu mô phỏng hôm nay').waitFor();
        const comboDelete = editCombo.replace(/edit$/, 'delete');
        const couponDelete = editCoupon.replace(/edit$/, 'delete');
        await post(adminContext, comboDelete, {}, comboDelete, 409);
        await post(adminContext, couponDelete, {}, couponDelete, 409);
        const seatDelete = roomUrl + '/' + seat + '/delete';
        await post(adminContext, seatDelete, {}, seatDelete, 409);
        mark('Admin resolves QR against MySQL and prevents repeated check-in or historical deletion');

        const openForm = await (await guestContext.request.get(base + seatPath)).text();
        const raceSeat = openForm.match(/value="([0-9]+)"\s+aria-label="A3 · STANDARD · Ghế trống"/)[1];
        const raceCodes = [randomBytes(16).toString('hex').toUpperCase(), randomBytes(16).toString('hex').toUpperCase()];
        const hold = (context, worker, seatId, id, token) => send(context, worker, '/booking/holds',
            { ma_dat_ve: id, ma_suat: showtime, 'ghe[]': seatId, _token: token });
        const lock = start(php, [stateFile, 'lock', room], root, testEnvironment, ['pipe', 'pipe', 'inherit']);
        try {
            await Promise.race([
                new Promise(resolve => lock.child.stdout.once('data', resolve)),
                lock.result.then(() => { throw new Error('MySQL barrier could not lock room'); }),
            ]);
            let ended = 0;
            const race = [
                hold(customerContext, base, raceSeat, raceCodes[0], customerToken).then(result => { ended++; return result; }),
                hold(rivalContext, second, raceSeat, raceCodes[1], rivalToken).then(result => { ended++; return result; }),
            ];
            await delay(250);
            assert.equal(ended, 0, 'Both requests must contend while room is locked');
            lock.child.stdin.end('\n');
            const outcomes = await Promise.all(race);
            assert.equal(outcomes.filter(item => item.headers().location.endsWith('/checkout')).length, 1);
            const winner = outcomes.findIndex(item => item.headers().location.endsWith('/checkout'));
            const winnerCode = raceCodes[winner];
            const loser = 1 - winner;
            const sessions = [customerContext, rivalContext];
            const tokens = [customerToken, rivalToken];
            const workers = [base, second];
            const winningCheckout = '/booking/orders/' + winnerCode + '/checkout';
            const replay = await hold(sessions[winner], workers[winner], raceSeat, winnerCode, tokens[winner]);
            assert.equal(replay.headers().location, winningCheckout);
            const rejected = await post(sessions[winner], winningCheckout, { ...contact, ma_code: 'E2E20' }, winningCheckout, 422);
            const checkoutAfterQuota = await rejected.text();
            assert.match(checkoutAfterQuota, /hết lượt sử dụng/);
            assert.equal(Number(state('snapshot', winnerCode).tien_giam), 0);
            state('age', winnerCode);
            assert.match(await (await guestContext.request.get(base + seatPath)).text(), /A3 · STANDARD · Ghế trống/);
            const reclaimed = await hold(sessions[loser], workers[loser], raceSeat, raceCodes[loser], tokens[loser]);
            assert(reclaimed.headers().location.endsWith('/checkout'));
            assert.equal(state('snapshot', winnerCode).trang_thai, 'EXPIRED');
            assert.equal(state('snapshot', winnerCode).seats[0].trang_thai, 'RELEASED');
            const reclaimedOrder = '/booking/orders/' + raceCodes[loser];
            await post(sessions[loser], reclaimedOrder + '/cancel', {}, reclaimedOrder + '/checkout');
            assert.equal(state('snapshot', raceCodes[loser]).trang_thai, 'CANCELLED');
            const sweepCode = randomBytes(16).toString('hex').toUpperCase();
            assert((await hold(rivalContext, second, raceSeat, sweepCode, rivalToken)).headers().location.endsWith('/checkout'));
            state('age', sweepCode);
            assert(state('sweep') >= 1);
            assert.equal(state('snapshot', sweepCode).seats[0].trang_thai, 'RELEASED');
            const deadlineCode = randomBytes(16).toString('hex').toUpperCase();
            const expiredOrder = '/booking/orders/' + deadlineCode;
            assert.equal((await hold(rivalContext, second, raceSeat, deadlineCode, rivalToken))
                .headers().location, expiredOrder + '/checkout');
            state('age', deadlineCode);
            assert.equal(state('snapshot', deadlineCode).trang_thai, 'HELD');
            const blocked = await send(rivalContext, second, expiredOrder + '/checkout', { ...contact, _token: rivalToken });
            assert.equal(blocked.headers().location, expiredOrder);
            const expired = state('snapshot', deadlineCode);
            assert.equal(expired.trang_thai, 'EXPIRED');
            assert.equal(expired.nguoi_dat_ho_ten, null);
        } finally {
            lock.child.stdin.end();
            await lock.result;
        }
        mark('Two workers contend for one seat, replay keeps one hold, coupon quota and expiry/cancel release');

        let rcCheckout;
        if (roomRc) {
            rcCheckout = await require('./room-rc.cjs')({
                browser, admin, customer, rival, guestContext, base, second, login, visit, post, send, state, mark,
                adminContext, customerContext, rivalContext, roomName, room, showtime, edit, showInput, seatPath,
                customerEmail, password, customerToken, rivalToken, code, php, stateFile, testEnvironment, start, root,
            });
        }

        await post(adminContext, '/admin/rooms/' + room + '/close-sales', {}, '/admin/rooms');
        assert.equal((await guestContext.request.get(base + seatPath)).status(), 404);
        const customerExperience = require('./customer-experience.cjs');
        const experience = { admin, customer, guest: await guestContext.newPage(), rivalContext, guestContext, base, visit, post,
            mark, state, room, showtime, code, order, movie, seat, localStart };
        await customerExperience.beforeScreening(experience);
        state('past', showtime);
        if (process.env.VC_OBSIDIAN_OUTPUT && rcCheckout) {
            await require('./obsidian-visual.cjs')({
                base, guest: await guestContext.newPage(), customer, admin, state,
                checkout: rcCheckout.checkout, seatMap: rcCheckout.seatMap, order,
            });
            mark('Obsidian screenshots at seven widths, tab and sidebar controls, and dashboard values');
        }
        await require('./admin-management.cjs')({ admin, customerContext, guestContext, base, visit, post, mark, room, showInput });
        await visit(customer, '/movies/' + movie);
        await customer.getByRole('link', { name: 'Viết đánh giá', exact: true }).click();
        assert(await customer.getByRole('radio', { name: '5 sao' }).isVisible());
        const reviewed = await send(customerContext, base, order + '/review',
            { _token: customerToken, so_sao: '5', binh_luan: 'Đánh giá E2E <b>' });
        assert.equal(reviewed.status(), 303);
        assert.equal(state('snapshot', code).reviews, 1);
        await send(customerContext, base, order + '/review', { _token: customerToken, so_sao: '1', binh_luan: 'Duplicate' });
        await visit(customer, '/movies/' + movie);
        await customer.getByText('Đánh giá E2E <b>', { exact: true }).waitFor();
        assert.equal(await customer.getByText('Duplicate', { exact: true }).count(), 0);
        assert.match(await customer.locator('.film-reviews').innerText(), /[,0-9]+\/5/);
        mark('Room sales control, review eligibility after the screening, no duplicate, aggregate rating');
        await customerExperience.acceptance(experience);
        if (roomRc) {
            const counts = await require('./ui-audit.cjs')({
                base, guest: await guestContext.newPage(), customer, admin,
                customerDetails: [rcCheckout.seatMap, rcCheckout.checkout, rcCheckout.held, order],
                adminDetails: [
                    '/admin/movies/new', '/admin/movies/6/edit', '/admin/movies/6/delete',
                    '/admin/categories/new', '/admin/categories/1/edit', '/admin/categories/1/delete', '/admin/users/3/edit',
                    '/admin/rooms/new', '/admin/rooms/' + room + '/edit', '/admin/rooms/' + room + '/delete',
                    roomUrl, seatForm, seatDelete, seatDelete.replace(/delete$/, 'edit'),
                    '/admin/showtimes/new', edit, edit.replace(/edit$/, 'delete'),
                    '/admin/combos/new', editCombo, comboDelete, '/admin/discounts/new', editCoupon, couponDelete,
                    '/admin/bookings/' + code, '/admin/bookings/' + rcCheckout.held.split('/').at(-1),
                    '/admin/tickets/' + 'B'.padStart(32, '0'),
                ],
            });
            console.log('PASS [RC UI] ' + JSON.stringify(counts));
        }

        for (const width of [360, 390, 768, 1366, 1920]) {
            await customer.setViewportSize({ width, height: 900 });
            await admin.setViewportSize({ width, height: 900 });
            for (const route of ['/showtimes', order, '/booking']) {
                await visit(customer, route);
                await fit(customer, width + ' ' + route);
            }
            for (const route of ['/admin', '/admin/rooms', '/admin/combos', '/admin/discounts', '/admin/tickets']) {
                await visit(admin, route);
                await fit(admin, width + ' ' + route);
            }
        }
        assert.deepEqual(errors, []);
        mark('Responsive public and admin data pages at 360, 390, 768, 1366 and 1920 pixels');
        console.log('TOTAL FULL SYSTEM: ' + verified.length + ' groups passed');
    } finally {
        await browser.close();
    }
};
