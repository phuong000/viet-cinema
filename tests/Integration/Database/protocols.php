<?php
declare(strict_types=1);

use const VietCinema\Demo\CLOCK;
use function VietCinema\Demo\code;
use function VietCinema\Demo\timeAt;

function lockRoom(PDO $db, int $room): void
{
    check((int) value($db, 'SELECT ma_phong FROM PHONG_CHIEU WHERE ma_phong = ? FOR UPDATE', [$room]) === $room,
        'Missing room.');
}

function lockShow(PDO $db, int $show): array
{
    $room = (int) value($db, 'SELECT ma_phong FROM SUAT_CHIEU WHERE ma_suat = ?', [$show]);
    lockRoom($db, $room);
    $row = query($db, 'SELECT * FROM SUAT_CHIEU WHERE ma_suat = ? FOR UPDATE', [$show])->fetch();
    check((int) $row['ma_phong'] === $room, 'Show room changed while locking.');
    return $row;
}

function schedule(PDO $db, int $room, string $start, string $end): bool
{
    lockRoom($db, $room);
    if (value($db, "SELECT ma_suat FROM SUAT_CHIEU
        WHERE ma_phong = ? AND trang_thai <> 'CANCELLED'
          AND gio_bat_dau < DATE_ADD(?, INTERVAL 15 MINUTE)
          AND ? < DATE_ADD(gio_ket_thuc, INTERVAL 15 MINUTE)
        LIMIT 1 FOR UPDATE", [$room, $end, $start]) !== false) {
        return false;
    }
    query($db, "INSERT INTO SUAT_CHIEU
        (ma_phim, ma_phong, gio_bat_dau, gio_ket_thuc, dinh_dang, gia_ve, trang_thai)
        VALUES (11, ?, ?, ?, '2D', 10001, 'OPEN')", [$room, $start, $end]);
    return true;
}

function createOrder(PDO $db, int $id, int $show, ?int $discount = null, int $amountOff = 0,
    int $total = 10001, string $now = CLOCK): void
{
    $start = value($db, 'SELECT gio_bat_dau FROM SUAT_CHIEU WHERE ma_suat = ?', [$show]);
    $until = min(timeAt('+10 minutes', $now), $start);
    query($db, 'INSERT INTO DON_DAT_VE
        (ma_don, ma_nguoi_dung, ma_suat, ma_giam_gia, ma_dat_ve, tong_tien, ngay_tao, giu_den, tien_giam)
        VALUES (?, 3, ?, ?, ?, ?, ?, ?, ?)', [$id, $show, $discount, code($id), $total, $now, $until, $amountOff]);
}

function insertSeat(PDO $db, int $id, int $seat, int $show): void
{
    query($db, 'INSERT INTO CHI_TIET_GHE (ma_don, ma_ghe, ma_suat, gia, ma_phong)
        SELECT ?, ?, ma_suat, gia_ve, ma_phong FROM SUAT_CHIEU WHERE ma_suat = ?', [$id, $seat, $show]);
}

function releaseOrder(PDO $db, int $id, string $status): void
{
    query($db, 'UPDATE DON_DAT_VE SET trang_thai = ? WHERE ma_don = ?', [$status, $id]);
    query($db, "UPDATE CHI_TIET_GHE SET trang_thai = 'RELEASED' WHERE ma_don = ?", [$id]);
}

function activeDiscountUses(PDO $db, int $id, string $now): int
{
    return (int) value($db, "SELECT COUNT(*) FROM DON_DAT_VE WHERE ma_giam_gia = ?
        AND (trang_thai = 'CONFIRMED' OR (trang_thai = 'HELD' AND giu_den > ?))", [$id, $now]);
}

function readDiscount(PDO $db, int $id, string $now): ?array
{
    $discount = query($db, 'SELECT * FROM MA_GIAM_GIA WHERE ma_giam_gia = ? FOR UPDATE', [$id])->fetch();
    if (!$discount || !(int) $discount['hoat_dong'] || $now >= $discount['han_su_dung']
        || activeDiscountUses($db, $id, $now) >= (int) $discount['so_lan_toi_da']) {
        return null;
    }
    return $discount;
}

function hold(PDO $db, int $id, int $show, array $seats, ?int $discountId = null,
    string $now = CLOCK, ?int $combo = null): bool
{
    $screening = lockShow($db, $show);
    if ($screening['trang_thai'] !== 'OPEN' || $now >= $screening['gio_bat_dau']
        || $seats === [] || count(array_unique($seats)) !== count($seats)) {
        return false;
    }
    sort($seats);
    $placeholders = implode(', ', array_fill(0, count($seats), '?'));
    if ((int) value($db, "SELECT COUNT(*) FROM GHE WHERE ma_phong = ? AND ma_ghe IN ($placeholders)",
        [$screening['ma_phong'], ...$seats]) !== count($seats)) {
        return false;
    }
    $collisions = query($db, "SELECT d.ma_don, d.ma_giam_gia, d.giu_den, g.trang_thai
        FROM CHI_TIET_GHE g JOIN DON_DAT_VE d USING (ma_don)
        WHERE g.ma_suat = ? AND g.khoa_ghe = 1 AND g.ma_ghe IN ($placeholders) ORDER BY d.ma_don",
        [$show, ...$seats])->fetchAll();
    $discountIds = $discountId === null ? [] : [$discountId];
    foreach ($collisions as $row) {
        if ($row['trang_thai'] === 'SOLD' || $now < $row['giu_den']) {
            return false;
        }
        if ($row['ma_giam_gia'] !== null) {
            $discountIds[] = (int) $row['ma_giam_gia'];
        }
    }
    sort($discountIds);
    foreach (array_unique($discountIds) as $idToLock) {
        value($db, 'SELECT ma_giam_gia FROM MA_GIAM_GIA WHERE ma_giam_gia = ? FOR UPDATE', [$idToLock]);
    }
    $subtotal = (int) $screening['gia_ve'] * count($seats);
    $amountOff = 0;
    if ($discountId !== null) {
        $discount = readDiscount($db, $discountId, $now);
        if ($discount === null) {
            return false;
        }
        // Exact decimal arithmetic applies MySQL's half-up rounding for positive VND.
        $amountOff = $discount['loai_giam'] === 'FIXED' ? (int) $discount['gia_tri_giam']
            : (int) value($db, 'SELECT ROUND(CAST(? AS DECIMAL(14,0)) * CAST(? AS DECIMAL(16,2)) / 100, 0)', [$subtotal, $discount['gia_tri_giam']]);
        $amountOff = min($subtotal, $amountOff);
    }
    $comboPrice = $combo === null ? 0
        : value($db, 'SELECT gia FROM COMBO WHERE ma_combo = ? AND hoat_dong = 1 FOR UPDATE', [$combo]);
    if ($comboPrice === false) {
        return false;
    }
    foreach (array_unique(array_column($collisions, 'ma_don')) as $expiredOrder) {
        releaseOrder($db, (int) $expiredOrder, 'EXPIRED');
    }
    createOrder($db, $id, $show, $discountId, $amountOff, $subtotal - $amountOff + (int) $comboPrice, $now);
    foreach ($seats as $seat) {
        insertSeat($db, $id, $seat, $show);
    }
    if ($combo !== null) {
        query($db, 'INSERT INTO CHI_TIET_COMBO (ma_don, ma_combo, so_luong, gia) VALUES (?, ?, 1, ?)',
            [$id, $combo, $comboPrice]);
    }
    return true;
}

function orderContext(PDO $db, int $id): array
{
    $order = query($db, 'SELECT ma_suat, ma_giam_gia FROM DON_DAT_VE WHERE ma_don = ?', [$id])->fetch();
    check($order !== false, 'Missing order.');
    $show = lockShow($db, (int) $order['ma_suat']);
    if ($order['ma_giam_gia'] !== null) {
        value($db, 'SELECT ma_giam_gia FROM MA_GIAM_GIA WHERE ma_giam_gia = ? FOR UPDATE', [$order['ma_giam_gia']]);
    }
    $order = query($db, 'SELECT * FROM DON_DAT_VE WHERE ma_don = ? FOR UPDATE', [$id])->fetch();
    $seats = query($db, 'SELECT ma_ghe, trang_thai FROM CHI_TIET_GHE WHERE ma_don = ? ORDER BY ma_ghe FOR UPDATE',
        [$id])->fetchAll();
    return [$order, $show, $seats];
}

function closeHeld(PDO $db, int $id, string $now): bool
{
    [$order] = orderContext($db, $id);
    if ($order['trang_thai'] !== 'HELD') {
        return false;
    }
    releaseOrder($db, $id, $now < $order['giu_den'] ? 'CANCELLED' : 'EXPIRED');
    return true;
}

function paymentResult(PDO $db, int $attempt, int $received, string $now = CLOCK, ?string $firstTicket = null): string
{
    $id = (int) value($db, 'SELECT ma_don FROM THANH_TOAN WHERE ma_thanh_toan = ?', [$attempt]);
    [$order, $show, $seats] = orderContext($db, $id);
    $payment = query($db, 'SELECT * FROM THANH_TOAN WHERE ma_thanh_toan = ? FOR UPDATE', [$attempt])->fetch();
    if ($payment['trang_thai'] !== 'PENDING') {
        return $payment['trang_thai'];
    }
    $expired = $order['trang_thai'] === 'HELD' && ($now >= $order['giu_den'] || $now >= $show['gio_bat_dau']);
    if ($expired) {
        releaseOrder($db, $id, 'EXPIRED');
    }
    $eligible = !$expired && $order['trang_thai'] === 'HELD'
        && in_array($show['trang_thai'], ['OPEN', 'CLOSED'], true)
        && $received === (int) $payment['so_tien'] && $received === (int) $order['tong_tien']
        && $seats !== [] && array_unique(array_column($seats, 'trang_thai')) === ['HELD'];
    if (!$eligible) {
        query($db, "UPDATE THANH_TOAN SET trang_thai = 'REVIEW_REQUIRED', so_tien_nhan = ?, cap_nhat_luc = ?
            WHERE ma_thanh_toan = ?", [$received, $now, $attempt]);
        return 'REVIEW_REQUIRED';
    }
    query($db, "UPDATE THANH_TOAN SET trang_thai = 'SUCCESS', so_tien_nhan = ?, ngay_thanh_toan = ?, cap_nhat_luc = ?
        WHERE ma_thanh_toan = ?", [$received, $now, $now, $attempt]);
    query($db, "UPDATE DON_DAT_VE SET trang_thai = 'CONFIRMED' WHERE ma_don = ?", [$id]);
    query($db, "UPDATE CHI_TIET_GHE SET trang_thai = 'SOLD' WHERE ma_don = ?", [$id]);
    foreach ($seats as $index => $seat) {
        $ticket = ($index === 0 ? $firstTicket : null) ?? strtoupper(bin2hex(random_bytes(16)));
        query($db, 'INSERT INTO VE_XEM_PHIM (ma_ve, ma_don, ma_qr, ma_ghe, ngay_phat_hanh) VALUES (?, ?, ?, ?, ?)',
            [$ticket, $id, random_bytes(32), $seat['ma_ghe'], $now]);
    }
    return 'SUCCESS';
}

function refund(PDO $db, int $id, string $role, string $now = CLOCK): bool
{
    [$order, $show, $seats] = orderContext($db, $id);
    if ($role !== 'ADMIN') {
        return false;
    }
    if ($order['trang_thai'] === 'REFUNDED') {
        return true;
    }
    if ($order['trang_thai'] !== 'CONFIRMED' || $now >= $show['gio_bat_dau']) {
        return false;
    }
    $attempt = value($db, "SELECT ma_thanh_toan FROM THANH_TOAN WHERE ma_don = ? AND trang_thai = 'SUCCESS' FOR UPDATE", [$id]);
    $tickets = query($db, 'SELECT trang_thai FROM VE_XEM_PHIM WHERE ma_don = ? ORDER BY ma_ve FOR UPDATE', [$id])
        ->fetchAll(PDO::FETCH_COLUMN);
    if ($attempt === false || $tickets === [] || count($tickets) !== count($seats) || array_unique($tickets) !== ['ISSUED']) {
        return false;
    }
    query($db, "UPDATE THANH_TOAN SET trang_thai = 'REFUNDED', cap_nhat_luc = ? WHERE ma_thanh_toan = ?", [$now, $attempt]);
    query($db, "UPDATE VE_XEM_PHIM SET trang_thai = 'VOID' WHERE ma_don = ?", [$id]);
    releaseOrder($db, $id, 'REFUNDED');
    return true;
}

function scanTicket(PDO $db, int $id, int $expectedShow, string $role, string $now = CLOCK): bool
{
    [$order, , $seats] = orderContext($db, $id);
    if ($role !== 'ADMIN' || (int) $order['ma_suat'] !== $expectedShow || $order['trang_thai'] !== 'CONFIRMED') {
        return false;
    }
    $ticket = query($db, 'SELECT ma_ve, ma_ghe FROM VE_XEM_PHIM WHERE ma_don = ? ORDER BY ma_ve LIMIT 1 FOR UPDATE',
        [$id])->fetch();
    if ($ticket === false || (array_column($seats, 'trang_thai', 'ma_ghe')[$ticket['ma_ghe']] ?? null) !== 'SOLD') {
        return false;
    }
    return query($db, "UPDATE VE_XEM_PHIM SET trang_thai = 'USED', ngay_su_dung = ?
        WHERE ma_ve = ? AND trang_thai = 'ISSUED'", [$now, $ticket['ma_ve']])->rowCount() === 1;
}

function review(PDO $db, int $orderId, int $user, int $film, string $now = CLOCK): bool
{
    [$order, $show, $seats] = orderContext($db, $orderId);
    if ((int) $order['ma_nguoi_dung'] !== $user || (int) $show['ma_phim'] !== $film
        || $now < $show['gio_ket_thuc'] || $order['trang_thai'] !== 'CONFIRMED'
        || (int) value($db, 'SELECT bi_khoa FROM NGUOI_DUNG WHERE ma_nguoi_dung = ?', [$user]) !== 0) {
        return false;
    }
    $tickets = query($db, "SELECT ma_ghe FROM VE_XEM_PHIM WHERE ma_don = ? AND trang_thai IN ('ISSUED','USED') FOR UPDATE",
        [$orderId])->fetchAll(PDO::FETCH_COLUMN);
    if (array_intersect($tickets, array_keys(array_filter(array_column($seats, 'trang_thai', 'ma_ghe'),
        static fn (string $status): bool => $status === 'SOLD'))) === []) {
        return false;
    }
    if (value($db, 'SELECT ma_danh_gia FROM DANH_GIA WHERE ma_nguoi_dung = ? AND ma_phim = ?', [$user, $film]) !== false) {
        return false;
    }
    query($db, 'INSERT INTO DANH_GIA (ma_nguoi_dung, ma_phim, so_sao, ngay_tao) VALUES (?, ?, 5, ?)', [$user, $film, $now]);
    query($db, 'UPDATE DON_DAT_VE SET ma_danh_gia = ? WHERE ma_don = ?', [$db->lastInsertId(), $orderId]);
    return true;
}

function attemptId(PDO $db, int $order): int
{
    return (int) value($db, "SELECT ma_thanh_toan FROM THANH_TOAN WHERE ma_don = ? AND trang_thai = 'PENDING'", [$order]);
}

function runProtocols(PDO $db): void
{
    $cases = [
        'C overlap and 15-minute buffer, same and different rooms' => static function () use ($db): void {
            $end = '2026-12-29 13:00:00.000000';
            $nextEnd = '2026-12-29 14:55:00.000000';
            check(schedule($db, 1, '2026-12-29 11:20:00.000000', $end), 'First show rejected.');
            check(!schedule($db, 1, '2026-12-29 12:30:00.000000', $nextEnd), 'Overlap accepted.');
            check(!schedule($db, 1, '2026-12-29 13:14:59.999999', $nextEnd), 'Insufficient buffer accepted.');
            check(schedule($db, 1, '2026-12-29 13:15:00.000000', $nextEnd), 'Exact buffer rejected.');
            check(schedule($db, 2, '2026-12-29 12:30:00.000000', $nextEnd), 'Independent room rejected.');
        },
        'D valid hold, 10-minute and show-start cutoffs' => static function () use ($db): void {
            check(!hold($db, 90, 13, [1, 61]) && !hold($db, 90, 13, [2, 2]) && !hold($db, 90, 13, []),
                'Invalid seat list accepted.');
            check(hold($db, 90, 13, [2, 3]), 'Valid hold rejected.');
            check(value($db, 'SELECT giu_den FROM DON_DAT_VE WHERE ma_don = 90') === timeAt('+10 minutes')
                && (int) value($db, 'SELECT COUNT(*) FROM CHI_TIET_GHE WHERE ma_don = 90 AND khoa_ghe = 1') === 2,
                'Hold TTL or seat lines.');
            $start = value($db, 'SELECT gio_bat_dau FROM SUAT_CHIEU WHERE ma_suat = 13');
            check(hold($db, 91, 13, [4], null, timeAt('-5 minutes', $start))
                && value($db, 'SELECT giu_den FROM DON_DAT_VE WHERE ma_don = 91') === $start
                && !hold($db, 92, 13, [5], null, $start), 'Show-start TTL boundary.');
        },
        'D reassign at exact expiry and preserve old order and seat history' => static function () use ($db): void {
            $deadline = value($db, 'SELECT giu_den FROM DON_DAT_VE WHERE ma_don = 13');
            check(!hold($db, 90, 13, [1], null, timeAt('-1 microsecond', $deadline)), 'Early reassignment.');
            check(hold($db, 90, 13, [1], null, $deadline), 'Expired hold was not reassigned.');
            check(value($db, 'SELECT trang_thai FROM DON_DAT_VE WHERE ma_don = 13') === 'EXPIRED'
                && value($db, 'SELECT khoa_ghe FROM CHI_TIET_GHE WHERE ma_don = 13') === null
                && (int) value($db, 'SELECT khoa_ghe FROM CHI_TIET_GHE WHERE ma_don = 90') === 1, 'History or marker drift.');
        },
        'E price snapshots and half-up VND calculation' => static function () use ($db): void {
            check(hold($db, 90, 13, [2], 2, CLOCK, 1), 'Discounted hold rejected.');
            $db->exec('UPDATE SUAT_CHIEU SET gia_ve = 24000 WHERE ma_suat = 13');
            $db->exec('UPDATE COMBO SET gia = 2500 WHERE ma_combo = 1');
            $row = query($db, 'SELECT d.tong_tien, d.tien_giam, g.gia AS seat_price, c.gia AS combo_price
                FROM DON_DAT_VE d JOIN CHI_TIET_GHE g USING (ma_don) JOIN CHI_TIET_COMBO c USING (ma_don)
                WHERE d.ma_don = 90')->fetch();
            check(array_map('intval', array_values($row)) === [6200, 5001, 10001, 1200], 'Historical price changed.');
        },
        'E inactive/expired discount and quota released by expiry or cancellation' => static function () use ($db): void {
            check(!hold($db, 90, 13, [2], 3) && !hold($db, 90, 13, [2], 4), 'Invalid discount accepted.');
            check(hold($db, 90, 13, [2], 5) && !hold($db, 91, 14, [62], 5), 'Last quota not enforced.');
            $expiry = timeAt('+10 minutes');
            check(hold($db, 91, 14, [62], 5, $expiry), 'Expired hold still consumed quota.');
            check(closeHeld($db, 90, $expiry) && !closeHeld($db, 90, $expiry), 'Expiry cleanup is not idempotent.');
            check(closeHeld($db, 91, $expiry) && hold($db, 92, 15, [122], 5, $expiry)
                && value($db, 'SELECT trang_thai FROM CHI_TIET_GHE WHERE ma_don = 91') === 'RELEASED',
                'Cancellation did not release quota and seat.');
        },
        'F multiple attempts, success replay and exactly one issued ticket' => static function () use ($db): void {
            check((int) value($db, 'SELECT COUNT(*) FROM THANH_TOAN WHERE ma_don = 1') === 2, 'Multiple attempts missing.');
            $attempt = attemptId($db, 13);
            check(paymentResult($db, $attempt, 9001) === 'SUCCESS'
                && paymentResult($db, $attempt, 9001) === 'SUCCESS'
                && (int) value($db, 'SELECT COUNT(*) FROM VE_XEM_PHIM WHERE ma_don = 13') === 1
                && value($db, 'SELECT trang_thai FROM CHI_TIET_GHE WHERE ma_don = 13') === 'SOLD', 'Replay or issuance.');
        },
        'F wrong amount and late result after reassignment go to review' => static function () use ($db): void {
            $wrong = attemptId($db, 13);
            check(paymentResult($db, $wrong, 9002) === 'REVIEW_REQUIRED', 'Wrong amount was not reconciled.');
            $late = attemptId($db, 14);
            $deadline = value($db, 'SELECT giu_den FROM DON_DAT_VE WHERE ma_don = 14');
            check(hold($db, 90, 14, [61], null, $deadline) && paymentResult($db, $late, 11201, $deadline) === 'REVIEW_REQUIRED',
                'Late payment was not reconciled.');
            check(value($db, 'SELECT so_tien_nhan FROM THANH_TOAN WHERE ma_thanh_toan = ?', [$late]) === '11201'
                && value($db, 'SELECT ngay_thanh_toan FROM THANH_TOAN WHERE ma_thanh_toan = ?', [$late]) === null
                && (int) value($db, 'SELECT COUNT(*) FROM VE_XEM_PHIM WHERE ma_don IN (13,14,90)') === 0
                && value($db, 'SELECT trang_thai FROM CHI_TIET_GHE WHERE ma_don = 90') === 'HELD', 'Late payment affected seat owner.');
        },
        'F callback at the deadline expires an outstanding hold and emits no ticket' => static function () use ($db): void {
            $attempt = attemptId($db, 15);
            $deadline = value($db, 'SELECT giu_den FROM DON_DAT_VE WHERE ma_don = 15');
            check(paymentResult($db, $attempt, 10001, $deadline) === 'REVIEW_REQUIRED'
                && value($db, 'SELECT trang_thai FROM DON_DAT_VE WHERE ma_don = 15') === 'EXPIRED'
                && value($db, 'SELECT trang_thai FROM CHI_TIET_GHE WHERE ma_don = 15') === 'RELEASED'
                && (int) value($db, 'SELECT COUNT(*) FROM VE_XEM_PHIM WHERE ma_don = 15') === 0,
                'Callback retained an expired hold or issued a ticket.');
        },
        'F full refund before show releases ticket, seat and quota atomically' => static function () use ($db): void {
            check(hold($db, 90, 13, [2], 5), 'Hold with last quota failed.');
            query($db, "INSERT INTO THANH_TOAN (ma_don, phuong_thuc, so_tien) VALUES (90,'MOCK',9001)");
            $attempt = attemptId($db, 90);
            check(paymentResult($db, $attempt, 9001) === 'SUCCESS' && activeDiscountUses($db, 5, CLOCK) === 1,
                'Accepted payment or quota count.');
            check(!refund($db, 90, 'CUSTOMER') && refund($db, 90, 'ADMIN') && refund($db, 90, 'ADMIN'),
                'Refund authorization or replay.');
            check(value($db, 'SELECT trang_thai FROM DON_DAT_VE WHERE ma_don = 90') === 'REFUNDED'
                && value($db, 'SELECT trang_thai FROM VE_XEM_PHIM WHERE ma_don = 90') === 'VOID'
                && value($db, 'SELECT khoa_ghe FROM CHI_TIET_GHE WHERE ma_don = 90') === null
                && value($db, 'SELECT ngay_thanh_toan FROM THANH_TOAN WHERE ma_thanh_toan = ?', [$attempt]) === CLOCK
                && hold($db, 91, 14, [62], 5), 'Refund did not release resources or retain acceptance.');
        },
        'G scan requires correct role, show, confirmed order and sold seat; used ticket blocks refund' =>
            static function () use ($db): void {
                check(!scanTicket($db, 13, 13, 'ADMIN') && !scanTicket($db, 20, 20, 'ADMIN')
                    && !scanTicket($db, 11, 11, 'CUSTOMER') && !scanTicket($db, 11, 12, 'ADMIN'),
                    'Unqualified scan accepted.');
                check(scanTicket($db, 11, 11, 'ADMIN') && !scanTicket($db, 11, 11, 'ADMIN')
                    && !refund($db, 11, 'ADMIN') && !refund($db, 12, 'ADMIN',
                        value($db, 'SELECT gio_bat_dau FROM SUAT_CHIEU WHERE ma_suat = 12')), 'Scan or refund guard failed.');
            },
        'G review qualification checks order owner, film, show end and valid ticket' => static function () use ($db): void {
            check(!review($db, 1, 4, 1) && !review($db, 1, 3, 2) && !review($db, 11, 4, 6)
                && !review($db, 20, 4, 10, timeAt('+30 days')), 'Unqualified review accepted.');
            check((int) value($db, 'SELECT ma_danh_gia FROM DON_DAT_VE WHERE ma_don = 1') === 1,
                'Invalid request modified review link.');
            $db->exec('UPDATE DON_DAT_VE SET ma_danh_gia = NULL WHERE ma_don = 1');
            $db->exec('DELETE FROM DANH_GIA WHERE ma_danh_gia = 1');
            check(review($db, 1, 3, 1) && !review($db, 1, 3, 1)
                && (int) value($db, 'SELECT dg.ma_nguoi_dung FROM DANH_GIA dg JOIN DON_DAT_VE d USING (ma_danh_gia)
                    WHERE d.ma_don = 1 AND dg.ma_phim = 1') === 3, 'Eligible unused ticket or review linkage failed.');
        },
    ];
    foreach ($cases as $name => $test) {
        scenario('transaction', $name, static fn () => rolledBack($db, $test));
    }
    scenario('transaction', 'D second seat insert failure rolls back the order and its first seat', static function () use ($db): void {
        rolledBack($db, static function () use ($db): void {
            lockShow($db, 13);
            createOrder($db, 90, 13);
            insertSeat($db, 90, 2, 13);
            expectMySql(1062, static fn () => insertSeat($db, 90, 1, 13));
        });
        check((int) value($db, 'SELECT COUNT(*) FROM DON_DAT_VE WHERE ma_don = 90') === 0
            && (int) value($db, 'SELECT COUNT(*) FROM CHI_TIET_GHE WHERE ma_don = 90') === 0, 'Partial hold was committed.');
    });
    scenario('transaction', 'F issuance failure rolls back acceptance, order and seats', static function () use ($db): void {
        $attempt = attemptId($db, 13);
        rolledBack($db, static fn () => expectMySql(1062, static fn () =>
            paymentResult($db, $attempt, 9001, CLOCK, code(1))));
        check(value($db, 'SELECT trang_thai FROM THANH_TOAN WHERE ma_thanh_toan = ?', [$attempt]) === 'PENDING'
            && value($db, 'SELECT trang_thai FROM DON_DAT_VE WHERE ma_don = 13') === 'HELD'
            && value($db, 'SELECT trang_thai FROM CHI_TIET_GHE WHERE ma_don = 13') === 'HELD'
            && (int) value($db, 'SELECT COUNT(*) FROM VE_XEM_PHIM WHERE ma_don = 13') === 0, 'Partial issuance was committed.');
    });
}
