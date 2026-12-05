'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const path = require('node:path');

module.exports = async function manualPayment({ chromium, chrome, php, root, base, second, testEnvironment, demoPassword }) {
    const browser = await chromium.launch({ executablePath: chrome, headless: true });
    const settings = '/admin/payment-settings';
    const show = '/showtimes/12/seats';
    const mark = message => console.log('PASS [manual-payment] ' + message);
    const errors = [];

    function state(command, code = '-') {
        const result = spawnSync(php, [path.join(__dirname, 'manual-payment-state.php'), command, code],
            { cwd: root, env: testEnvironment, encoding: 'utf8', windowsHide: true });
        assert.equal(result.status, 0, result.stderr || 'Isolated payment fixture check failed.');
        return command === 'qr' ? Buffer.from(result.stdout, 'base64') : (result.stdout ? JSON.parse(result.stdout) : null);
    }

    async function open(context, url, status = 200) {
        const response = await context.request.get(base + url, { maxRedirects: 0 });
        assert.equal(response.status(), status, url);
        return response;
    }

    async function token(context, page) {
        const html = await (await open(context, page)).text();
        const csrf = html.match(/name="_token" value="([a-f0-9]{64})"/)?.[1];
        assert.ok(csrf, 'The form has no CSRF token on ' + page);
        return csrf;
    }

    async function submit(context, url, fields, { status = 303, origin = base, form = url, csrf, multipart = false } = {}) {
        const data = { ...fields, _token: csrf ?? await token(context, form) };
        const response = await context.request.post(origin + url,
            { [multipart ? 'multipart' : 'form']: data, maxRedirects: 0 });
        assert.equal(response.status(), status, url);
        return response;
    }

    async function login(id, destination) {
        const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const page = await context.newPage();
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base + '/login');
        await page.locator('#email').fill('demo' + id + '@example.test');
        await page.locator('#password').fill(demoPassword);
        await Promise.all([page.waitForURL(base + destination), page.locator('main form button[type=submit]').click()]);
        return [context, page];
    }

    async function fitsPaymentPage(page, label) {
        await page.evaluate(() => document.fonts.ready);
        const initial = page.viewportSize();
        for (const width of [360, 390, 768, 1024, 1366, 1440, 1920]) {
            await page.setViewportSize({ width, height: initial.height });
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth);
            assert.equal(overflow, false, label + ' overflows at ' + width + ' px');
        }
        await page.setViewportSize(initial);
    }

    async function hold(context, seatIds) {
        const code = randomBytes(16).toString('hex').toUpperCase();
        const order = '/booking/orders/' + code;
        const seats = new URLSearchParams({ ma_dat_ve: code, ma_suat: '12', _token: await token(context, show) });
        seatIds.forEach(seat => seats.append('ghe[]', seat));
        const holdResponse = await context.request.post(base + '/booking/holds', {
            data: seats.toString(), headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, maxRedirects: 0,
        });
        assert.equal(holdResponse.status(), 303);
        assert.equal(holdResponse.headers().location, order + '/checkout');
        await submit(context, order + '/checkout', { nguoi_dat_ho_ten: 'Khách kiểm thử',
            nguoi_dat_email: 'buyer@example.test', nguoi_dat_so_dien_thoai: '0912345678' });
        return { code, order, url: order + '/payment', total: String(state('state', code).tong_tien) };
    }

    async function choose(context, booking, method) {
        const result = await submit(context, booking.url, { method, tong_da_xem: booking.total }, { form: booking.order + '/checkout' });
        assert.equal(result.headers().location, booking.url);
        const snapshot = state('state', booking.code);
        assert.equal(snapshot.payment.phuong_thuc, method);
        assert.equal(snapshot.payment.trang_thai, 'PENDING');
        assert.equal(snapshot.payment.so_tien_nhan, null);
        assert.deepEqual(snapshot.tickets, []);
        booking.admin = '/admin/payments/' + snapshot.payment.ma_thanh_toan;
        return snapshot;
    }

    const receipt = (amount, bankReference = '', evidence = 'Sổ thu kiểm thử 001') =>
        ({ checked_receipt: '1', amount_received: String(amount), bank_reference: bankReference, evidence });
    const confirm = (context, booking, fields, options = {}) =>
        submit(context, booking.admin + '/confirm', fields, { form: booking.admin, ...options });

    function noTickets(booking, status, reason = null) {
        const snapshot = state('state', booking.code);
        assert.deepEqual(snapshot.tickets, []);
        assert.ok(snapshot.seats.every(seat => seat.trang_thai !== 'SOLD'));
        assert.equal(snapshot.payment.trang_thai, status);
        assert.equal(snapshot.payment.ly_do_doi_soat, reason);
        assert.equal(snapshot.payment.ngay_thanh_toan, null);
        return snapshot;
    }

    try {
        const [admin, adminPage] = await login(1, '/admin');
        const [admin2] = await login(2, '/admin');
        const [owner, ownerPage] = await login(3, '/');
        const [rival] = await login(4, '/');
        const adminToken = await token(admin, settings);
        await open(owner, settings, 403);
        const config = { version: '', bank: 'Ngân hàng kiểm thử', account: '000001234567',
            holder: 'TAI KHOAN TEST', bank_enabled: '1', cash_enabled: '1', instructions: 'Dữ liệu giả lập.' };
        await submit(admin, settings, { ...config, _token: '' }, { csrf: 'no-token', status: 403, multipart: true });
        await submit(admin, settings, { ...config, bank_qr: { name: 'not-a-qr.png', mimeType: 'image/png', buffer: Buffer.from('not an image') } },
            { csrf: adminToken, status: 422, multipart: true });
        await submit(admin, settings, { ...config, bank_qr: { name: 'test-qr.png', mimeType: 'image/png', buffer: state('qr') } },
            { csrf: adminToken, multipart: true });
        const adminQr = await open(admin, settings + '/qr');
        assert.equal(adminQr.headers()['content-type'], 'image/png');
        assert.match(adminQr.headers()['cache-control'], /no-store/);
        mark('Admin-only settings, CSRF, invalid upload rejection, private test QR');

        const bank = await hold(owner, ['130']);
        const checkout = bank.order + '/checkout';
        await ownerPage.goto(base + checkout);
        for (const label of ['Chuyển khoản QR', 'Tiền mặt tại quầy']) {
            assert.ok(await ownerPage.getByRole('radio', { name: label, exact: true }).isVisible());
        }
        assert.ok(await ownerPage.getByRole('button', { name: 'Tiếp tục thanh toán' }).isEnabled());
        await fitsPaymentPage(ownerPage, 'Checkout');
        const forged = await submit(owner, bank.url, { method: 'BANK_QR', tong_da_xem: '1' }, { form: checkout });
        assert.equal(forged.headers().location, checkout);
        assert.equal(state('state', bank.code).payment, null);
        await choose(owner, bank, 'BANK_QR');
        await ownerPage.goto(base + bank.url);
        await ownerPage.locator('img.bank-qr-preview').waitFor();
        assert.match(await ownerPage.locator('main').innerText(), new RegExp('VC' + bank.code));
        const amount = Number(bank.total).toLocaleString('vi-VN') + ' ₫';
        assert.equal(await ownerPage.locator('.summary-total dd').innerText(), amount);
        assert.equal(await ownerPage.locator('img.bank-qr-preview').evaluate(image => image.naturalWidth > 0), true);
        await fitsPaymentPage(ownerPage, 'Bank payment');
        const accountQr = await (await open(owner, bank.url + '/qr')).body();
        assert.deepEqual(accountQr, await adminQr.body());
        const version = (await (await open(admin, settings)).text()).match(/name="version" value="([a-f0-9]{64})"/)?.[1];
        assert.ok(version);
        await submit(admin, settings, { ...config, version,
            bank_qr: { name: 'replacement.png', mimeType: 'image/png', buffer: state('qr', 'replacement') } },
        { csrf: adminToken, multipart: true });
        assert.notDeepEqual(await (await open(admin, settings + '/qr')).body(), accountQr);
        assert.deepEqual(await (await open(owner, bank.url + '/qr')).body(), accountQr);
        await open(rival, bank.url + '/status', 404);
        await open(rival, bank.url + '/qr', 404);
        await open(owner, bank.order + '/print', 404);
        const ownerToken = await token(owner, bank.url);
        await submit(owner, bank.order + '/pay', { ket_qua: 'success', tong_da_xem: bank.total, lan_thu_truoc: '0' },
            { csrf: ownerToken, status: 403 });
        await confirm(owner, bank, receipt(bank.total, 'QR-SUCCESS'), { csrf: ownerToken, status: 403 });
        await submit(owner, bank.url + '/notify', {}, { form: bank.url });
        const pending = noTickets(bank, 'PENDING');
        assert.ok(pending.payment.bao_chuyen_khoan_luc);
        await submit(owner, bank.url + '/notify', {}, { csrf: ownerToken });
        assert.deepEqual(noTickets(bank, 'PENDING'), pending);
        assert.equal((await (await open(owner, bank.url + '/status')).json()).order_url, null);
        mark('QR selection, fixed settings revision, server amount, notice, ownership and mock/confirmation rejection');

        const cash = await hold(owner, ['131', '132']);
        await choose(owner, cash, 'CASH');
        const cashPage = await owner.newPage();
        cashPage.on('pageerror', error => errors.push(error.message));
        await cashPage.goto(base + cash.url);
        assert.ok(await cashPage.getByText(/Đọc mã đơn tại quầy/).isVisible());
        assert.equal(await cashPage.locator('.bank-qr-preview').count(), 0);
        await fitsPaymentPage(cashPage, 'Cash payment');
        await cashPage.close();
        noTickets(cash, 'PENDING');
        assert.equal(Number(state('revenue')), 0);
        await adminPage.goto(base + cash.admin);
        await adminPage.locator('[data-open-manual-confirmation]').click();
        assert.ok(await adminPage.locator('dialog').isVisible());
        await fitsPaymentPage(adminPage, 'Admin confirmation');
        await adminPage.keyboard.press('Escape');
        await adminPage.locator('dialog').waitFor({ state: 'hidden' });
        await adminPage.locator('[data-open-manual-confirmation]').click();
        await adminPage.locator('[name=amount_received]').fill(cash.total);
        await adminPage.locator('[name=evidence]').fill('Biên nhận quầy TEST-CASH');
        await adminPage.locator('[name=checked_receipt]').check();
        await Promise.all([adminPage.waitForNavigation(), adminPage.locator('dialog button[type=submit]').click()]);
        const sold = state('state', cash.code);
        assert.equal(sold.trang_thai, 'CONFIRMED');
        assert.equal(sold.payment.trang_thai, 'SUCCESS');
        assert.equal(Number(sold.payment.nguoi_xac_nhan), 1);
        assert.deepEqual(sold.seats.map(seat => seat.trang_thai), ['SOLD', 'SOLD']);
        assert.equal(sold.tickets.length, 2);
        assert.equal(new Set(sold.tickets.map(ticket => ticket.qr)).size, 2);
        await confirm(admin, cash, receipt(cash.total), { csrf: adminToken });
        assert.deepEqual(state('state', cash.code), sold);
        mark('Cash pays only after Admin confirmation, two distinct QR tickets, safe repeat');

        const bankTokens = await Promise.all([token(admin, bank.admin), token(admin2, bank.admin)]);
        await Promise.all([
            confirm(admin, bank, receipt(bank.total, 'QR-SUCCESS'), { csrf: bankTokens[0] }),
            confirm(admin2, bank, receipt(bank.total, 'qr-success'), { csrf: bankTokens[1], origin: second }),
        ]);
        const paid = state('state', bank.code);
        assert.equal(paid.payment.trang_thai, 'SUCCESS');
        assert.equal(paid.payment.ma_giao_dich_ngan_hang, 'QR-SUCCESS');
        assert.ok([1, 2].includes(Number(paid.payment.nguoi_xac_nhan)));
        assert.equal(paid.tickets.length, 1);
        await ownerPage.waitForURL(base + bank.order, { timeout: 20000, waitUntil: 'domcontentloaded' });
        await ownerPage.getByRole('heading', { name: 'Vé đã sẵn sàng' }).waitFor();
        await open(owner, bank.order + '/tickets/' + paid.tickets[0].ma_ve + '/qr');
        await open(rival, bank.order + '/tickets/' + paid.tickets[0].ma_ve + '/qr', 404);
        await open(owner, bank.order + '/print');
        assert.match(await (await open(owner, '/booking')).text(), new RegExp(bank.code));
        mark('Concurrent Admin confirmation across two workers, polling, ticket viewing, printing, and history');

        const duplicate = await hold(owner, ['133']);
        await choose(owner, duplicate, 'BANK_QR');
        const conflict = await confirm(admin, duplicate, receipt(duplicate.total, 'qr-success'), { status: 422 });
        assert.match(await conflict.text(), /Mã giao dịch ngân hàng đã được ghi nhận/);
        noTickets(duplicate, 'PENDING');
        await confirm(admin, duplicate, receipt(Number(duplicate.total) - 1, 'QR-SHORT'));
        noTickets(duplicate, 'REVIEW_REQUIRED', 'UNDERPAID');
        const excess = await hold(owner, ['134']);
        await choose(owner, excess, 'BANK_QR');
        await confirm(admin, excess, receipt(Number(excess.total) + 1, 'QR-EXCESS'));
        noTickets(excess, 'REVIEW_REQUIRED', 'OVERPAID');
        mark('Bank reference is globally unique and case-normalized, wrong amounts require reconciliation');

        const late = await hold(owner, ['135']);
        await choose(owner, late, 'BANK_QR');
        const noticeToken = await token(owner, late.url);
        state('expire', late.code);
        await open(owner, late.url + '/qr', 404);
        const expiredList = await (await open(admin, '/admin/payments?status=EXPIRED&method=BANK_QR')).text();
        assert.match(expiredList, new RegExp(late.code));
        await submit(owner, late.url + '/notify', {}, { csrf: noticeToken });
        noTickets(late, 'PENDING');
        await confirm(admin, late, receipt(late.total, 'QR-LATE'));
        assert.equal(noTickets(late, 'REVIEW_REQUIRED', 'HOLD_EXPIRED').trang_thai, 'EXPIRED');

        const old = await hold(owner, ['136']);
        await choose(owner, old, 'BANK_QR');
        state('expire', old.code);
        const replacement = await hold(rival, ['136']);
        await choose(rival, replacement, 'CASH');
        await confirm(admin2, replacement, receipt(replacement.total));
        const originalBuyer = state('state', replacement.code);
        await confirm(admin, old, receipt(old.total, 'QR-ALREADY-SOLD'));
        noTickets(old, 'REVIEW_REQUIRED', 'HOLD_EXPIRED');
        assert.deepEqual(state('state', replacement.code), originalBuyer);
        const reviewList = await (await open(admin, '/admin/payments?status=REVIEW_REQUIRED&method=BANK_QR')).text();
        assert.match(reviewList, new RegExp(old.code));
        assert.equal(Number(state('revenue')), Number(cash.total) + Number(bank.total) + Number(replacement.total));
        assert.deepEqual(errors, []);
        mark('Expiry, late bank notice, seat sold to another customer, admin filters and success-only revenue');
    } finally {
        await browser.close();
    }
};
