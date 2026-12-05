'use strict';

const assert = require('node:assert/strict');
const { randomBytes } = require('node:crypto');
const { setTimeout: delay } = require('node:timers/promises');
const { contact } = require('./checkout.cjs');

module.exports = async function roomRelease({
    browser, admin, customer, rival, guestContext, base, second, login, visit, post, send, state, mark,
    adminContext, customerContext, rivalContext, roomName, room, showtime, edit, showInput, seatPath,
    customerEmail, password, customerToken, rivalToken, code, php, stateFile, testEnvironment, start, root,
}) {
    const orderPath = id => '/booking/orders/' + id;
    const newCode = () => randomBytes(16).toString('hex').toUpperCase();
    const roomEdit = '/admin/rooms/' + room + '/edit';
    const activeRoom = { ten_phong: roomName, so_hang: '3', so_ghe_moi_hang: '9', trang_thai: 'ACTIVE' };
    const oldOrder = state('snapshot', code);
    const seatsHtml = await (await guestContext.request.get(base + seatPath)).text();
    const freeSeat = label => seatsHtml.match(new RegExp('value="([0-9]+)"\\s+aria-label="' + label + ' · STANDARD · Ghế trống"'))[1];
    const hold = (context, worker, show, seat, id, token) => send(context, worker, '/booking/holds',
        { ma_suat: show, 'ghe[]': seat, ma_dat_ve: id, _token: token });

    async function behindLock(mode, key, actions) {
        const lock = start(php, [stateFile, mode, key], root, testEnvironment, ['pipe', 'pipe', 'inherit']);
        lock.child.stdin.on('error', () => {});
        try {
            const ready = await Promise.race([
                new Promise(resolve => lock.child.stdout.once('data', message => resolve(message.toString()))),
                lock.result.then(() => 'exited'),
            ]);
            assert.match(ready, /^ready/, 'Fixture could not acquire ' + mode);
            let settled = 0;
            const requests = Promise.all(actions.map(run => run().finally(() => { settled++; })));
            await delay(300);
            assert.equal(settled, 0, 'Requests should wait for the isolated MySQL lock');
            lock.child.stdin.end('\n');
            return await requests;
        } finally {
            if (!lock.child.stdin.writableEnded) lock.child.stdin.end();
            assert.equal((await lock.result).code, 0, 'Fixture transaction must finish');
        }
    }

    const waiting = newCode();
    assert.equal((await hold(customerContext, base, showtime, freeSeat('A4'), waiting, customerToken))
        .headers().location, orderPath(waiting) + '/checkout');
    const [denied] = await behindLock('lock-maintenance', room, [
        () => hold(rivalContext, second, showtime, freeSeat('A5'), newCode(), rivalToken),
    ]);
    assert.equal(denied.headers().location, seatPath);
    assert.equal((await guestContext.request.get(base + seatPath)).status(), 404);
    await visit(rival, '/showtimes?movie=' + showInput.ma_phim);
    assert.equal(await rival.locator('a[href^="' + seatPath + '"]').count(), 0);
    await visit(admin, '/admin/showtimes/new');
    assert(await admin.locator('#showtime-room option[value="' + room + '"]').isDisabled());
    await post(adminContext, '/admin/showtimes/new', { ...showInput, trang_thai: 'DRAFT' }, '/admin/showtimes/new', 409);
    await post(adminContext, edit, showInput, edit, 409);
    await post(adminContext, edit.replace(/edit$/, 'delete'), {}, edit.replace(/edit$/, 'delete'), 409);

    await visit(admin, roomEdit);
    assert.equal(await admin.locator('#room-status').inputValue(), 'MAINTENANCE');
    assert.equal(await admin.locator('#room-name').inputValue(), roomName);
    await admin.locator('#room-status').selectOption('INACTIVE');
    await Promise.all([
        admin.waitForURL(base + '/admin/rooms'),
        admin.getByRole('button', { name: 'Lưu phòng' }).click(),
    ]);
    await admin.locator('.admin-record').filter({ hasText: roomName }).getByText('Ngừng hoạt động', { exact: true }).waitFor();
    assert.equal((await guestContext.request.get(base + seatPath)).status(), 404);
    await post(adminContext, roomEdit, { ...activeRoom, trang_thai: 'INVALID' }, roomEdit, 422);
    await post(customerContext, orderPath(waiting) + '/checkout', contact);

    const replayContext = await browser.newContext();
    try {
        const replayPage = await replayContext.newPage();
        await login(replayPage, customerEmail, password, '/');
        await visit(replayPage, orderPath(waiting) + '/checkout');
        const replayToken = await replayPage.locator('header input[name="_token"]').inputValue();
        const payment = { ket_qua: 'success', lan_thu_truoc: '0', tong_da_xem: '90000' };
        const results = await behindLock('lock', room, [
            () => send(customerContext, base, orderPath(waiting) + '/pay', { ...payment, _token: customerToken }),
            () => send(replayContext, second, orderPath(waiting) + '/pay', { ...payment, _token: replayToken }),
        ]);
        assert(results.every(response => response.headers().location === orderPath(waiting)));
    } finally {
        await replayContext.close();
    }
    const paid = state('snapshot', waiting);
    assert.equal(paid.trang_thai, 'CONFIRMED');
    assert.deepEqual(paid.payments.map(row => row.trang_thai), ['SUCCESS']);
    assert.equal(paid.tickets.length, 1);
    assert.deepEqual(state('snapshot', code), oldOrder);
    await post(adminContext, roomEdit, activeRoom);
    assert.equal((await guestContext.request.get(base + seatPath)).status(), 200);
    mark('RC room status serializes with a new hold, preserves existing sales and restores the unchanged schedule');

    const promo = 'RC-RACE';
    const promoForm = { ma_code: promo, loai_giam: 'FIXED', gia_tri_giam: '1000',
        han_su_dung: showInput.gio_bat_dau, so_lan_toi_da: '1', hoat_dong: '1' };
    await post(adminContext, '/admin/discounts/new', promoForm);
    await visit(admin, '/admin/discounts?q=' + promo);
    const promoId = (await admin.locator('main .admin-record').getByText('Chỉnh sửa').getAttribute('href')).split('/')[3];
    const otherShow = '11';
    const otherMap = await (await guestContext.request.get(base + '/showtimes/' + otherShow + '/seats')).text();
    const otherSeat = otherMap.match(/value="([0-9]+)"\s+aria-label="[^"]* · Ghế trống"/)[1];
    const mainHold = newCode();
    const secondaryHold = newCode();
    const sameSeat = freeSeat('A5');
    const clients = [
        { context: customerContext, worker: base, token: customerToken, booking: mainHold, show: showtime, seat: sameSeat },
        { context: rivalContext, worker: second, token: rivalToken, booking: secondaryHold, show: otherShow, seat: otherSeat },
    ];
    for (const client of clients) {
        assert.equal((await hold(client.context, client.worker, client.show, client.seat, client.booking, client.token))
            .headers().location, orderPath(client.booking) + '/checkout');
    }
    const applyPromo = client => send(client.context, client.worker, orderPath(client.booking) + '/checkout',
        { ...contact, ma_code: promo, _token: client.token });
    const pay = (client, total) => send(client.context, client.worker, orderPath(client.booking) + '/pay',
        { ket_qua: 'success', lan_thu_truoc: '0', tong_da_xem: total, _token: client.token });
    await behindLock('lock-coupon', promoId, clients.map(client => () => applyPromo(client)));
    const snapshots = clients.map(client => state('snapshot', client.booking));
    assert.deepEqual(snapshots.map(record => Number(record.tien_giam)).sort((a, b) => a - b), [0, 1000]);
    const winnerIndex = snapshots.findIndex(record => Number(record.tien_giam) === 1000);
    const winner = clients[winnerIndex];
    const loser = clients[1 - winnerIndex];
    state('age', winner.booking);
    await Promise.all([pay(winner, snapshots[winnerIndex].tong_tien), applyPromo(loser)]);
    let expired = state('snapshot', winner.booking);
    assert.equal(expired.trang_thai, 'EXPIRED');
    assert.equal(expired.tickets.length + expired.payments.length, 0);
    assert.equal(Number(state('snapshot', loser.booking).tien_giam), 1000);
    mark('RC one coupon use across rooms; concurrent expiry/payment releases quota without issuing late tickets');

    const primary = clients[0];
    const expiryOrder = primary.booking === winner.booking ? newCode() : primary.booking;
    if (expiryOrder !== primary.booking) {
        assert.equal((await hold(customerContext, base, showtime, sameSeat, expiryOrder, customerToken))
            .headers().location, orderPath(expiryOrder) + '/checkout');
    }
    const expiredTotal = state('snapshot', expiryOrder).tong_tien;
    state('age', expiryOrder);
    const recovered = newCode();
    const [late, next] = await behindLock('lock', room, [
        () => pay({ ...primary, booking: expiryOrder }, expiredTotal),
        () => hold(rivalContext, second, showtime, sameSeat, recovered, rivalToken),
    ]);
    assert.equal(late.headers().location, orderPath(expiryOrder));
    assert.equal(next.headers().location, orderPath(recovered) + '/checkout');
    expired = state('snapshot', expiryOrder);
    assert.equal(expired.trang_thai, 'EXPIRED');
    assert.equal(expired.seats[0].trang_thai, 'RELEASED');
    assert.equal(expired.tickets.length + expired.payments.length, 0);
    assert.equal(state('snapshot', recovered).seats[0].trang_thai, 'HELD');
    mark('RC expiry and stale payment race against a same-seat hold; only the new hold survives');

    // A second-room checkout stays valid while the first-room show is closed for the review fixture.
    const uiHold = newCode();
    const uiMap = await (await guestContext.request.get(base + '/showtimes/' + otherShow + '/seats')).text();
    const uiSeat = uiMap.match(/value="([0-9]+)"\s+aria-label="[^"]* · Ghế trống"/)[1];
    assert.equal((await hold(customerContext, base, otherShow, uiSeat, uiHold, customerToken))
        .headers().location, orderPath(uiHold) + '/checkout');
    await visit(customer, orderPath(uiHold) + '/checkout');
    return { checkout: orderPath(uiHold) + '/checkout', seatMap: '/showtimes/' + otherShow + '/seats', held: orderPath(uiHold) };
};
