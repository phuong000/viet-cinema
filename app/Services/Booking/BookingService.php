<?php
declare(strict_types=1);

namespace App\Services\Booking;

use App\Core\Database;
use App\Helpers\CinemaDates;
use App\Helpers\UnsignedId;

final class BookingService
{
    private const MAX_SEATS = 8;
    private const MAX_COMBOS = 20;
    private const MAX_TOTAL = 99999999999999;

    public function createHold(string $userId, string $showtimeId, array $seatIds, string $code): string
    {
        if (!UnsignedId::valid($userId) || !UnsignedId::valid($showtimeId)
            || preg_match('/\A[A-F0-9]{32}\z/D', $code) !== 1) {
            throw new \InvalidArgumentException('Thông tin giữ ghế không hợp lệ.');
        }
        $seatIds = $this->ids($seatIds, self::MAX_SEATS, 'Danh sách ghế không hợp lệ.');
        if ($seatIds === []) {
            throw new \InvalidArgumentException('Chọn ít nhất một ghế.');
        }

        try {
            return $this->transaction(function (\PDO $pdo) use ($userId, $showtimeId, $seatIds, $code): string {
                $showtime = $this->lockRoomAndShowtime($pdo, $showtimeId);
                $this->lockActiveUser($pdo, $userId);
                $existing = $this->one($pdo,
                    'SELECT ma_don, ma_nguoi_dung, ma_suat FROM DON_DAT_VE WHERE ma_dat_ve = ?', [$code]);
                if ($existing !== null) {
                    $this->assertHoldReplay($pdo, $existing, $userId, $showtimeId, $seatIds);
                    return $code;
                }

                $movie = $this->one($pdo, 'SELECT trang_thai, ngay_khoi_chieu, ngay_ket_thuc
                    FROM PHIM WHERE ma_phim = CAST(? AS UNSIGNED) FOR SHARE', [(string) $showtime['ma_phim']]);
                if ($showtime['trang_thai'] !== 'OPEN' || $showtime['trang_thai_phong'] !== 'ACTIVE'
                    || ($movie['trang_thai'] ?? null) !== 'PUBLISHED'
                    || !CinemaDates::withinFilm($showtime['gio_bat_dau'], $movie)) {
                    throw new \DomainException('Suất chiếu không còn mở bán.');
                }
                $now = (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)');
                if ((string) $showtime['gio_bat_dau'] <= $now) {
                    throw new \DomainException('Suất chiếu đã bắt đầu.');
                }

                $markers = $this->markers(count($seatIds));
                $seatCount = (int) $this->scalar($pdo,
                    "SELECT COUNT(*) FROM GHE WHERE ma_phong = CAST(? AS UNSIGNED)
                     AND ma_ghe IN ($markers)",
                    array_merge([(string) $showtime['ma_phong']], $seatIds));
                if ($seatCount !== count($seatIds)) {
                    throw new \InvalidArgumentException('Có ghế không thuộc phòng chiếu đã chọn.');
                }

                $expired = $this->all($pdo,
                    "SELECT DISTINCT o.ma_don, o.ma_giam_gia
                     FROM DON_DAT_VE o JOIN CHI_TIET_GHE d USING (ma_don)
                     WHERE o.ma_suat = CAST(? AS UNSIGNED) AND o.trang_thai = 'HELD'
                        AND o.giu_den <= UTC_TIMESTAMP(6) AND d.trang_thai = 'HELD'
                        AND d.ma_ghe IN ($markers)
                     ORDER BY o.ma_don",
                    array_merge([$showtimeId], $seatIds));
                $discountIds = array_values(array_unique(array_filter(array_map(
                    static fn (array $row): ?string => $row['ma_giam_gia'] === null ? null : (string) $row['ma_giam_gia'],
                    $expired
                ))));
                $this->lockDiscounts($pdo, $discountIds);
                foreach ($expired as $order) {
                    $this->expireOrder($pdo, (string) $order['ma_don']);
                }

                $occupied = $this->scalar($pdo,
                    "SELECT EXISTS (
                        SELECT 1 FROM CHI_TIET_GHE d JOIN DON_DAT_VE o USING (ma_don)
                        WHERE d.ma_suat = CAST(? AS UNSIGNED) AND d.ma_ghe IN ($markers)
                            AND (d.trang_thai = 'SOLD'
                                OR (d.trang_thai = 'HELD' AND o.trang_thai = 'HELD'
                                    AND o.giu_den > UTC_TIMESTAMP(6)))
                    )",
                    array_merge([$showtimeId], $seatIds));
                if ($occupied) {
                    throw new \DomainException('Một hoặc nhiều ghế vừa được giữ hoặc bán.');
                }

                $subtotal = (int) $showtime['gia_ve'] * count($seatIds);
                $this->assertTotal($subtotal);
                $this->execute($pdo,
                    "INSERT INTO DON_DAT_VE
                        (ma_nguoi_dung, ma_suat, ma_dat_ve, tong_tien, trang_thai, ngay_tao, giu_den, tien_giam)
                     VALUES (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED), ?, ?, 'HELD', ?,
                        LEAST(TIMESTAMPADD(MINUTE, 10, ?), ?), 0)",
                    [$userId, $showtimeId, $code, (string) $subtotal, $now, $now, $showtime['gio_bat_dau']]);
                $orderId = $pdo->lastInsertId();
                foreach ($seatIds as $seatId) {
                    $this->execute($pdo,
                        "INSERT INTO CHI_TIET_GHE
                            (ma_don, ma_ghe, ma_suat, gia, ma_phong, trang_thai)
                         VALUES (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED), CAST(? AS UNSIGNED), ?,
                            CAST(? AS UNSIGNED), 'HELD')",
                        [$orderId, $seatId, $showtimeId, (string) $showtime['gia_ve'], (string) $showtime['ma_phong']]);
                }
                return $code;
            });
        } catch (\PDOException $failure) {
            if ($failure->getCode() === '23000') {
                $existing = $this->one(Database::connection(),
                    'SELECT ma_don, ma_nguoi_dung, ma_suat FROM DON_DAT_VE WHERE ma_dat_ve = ?', [$code]);
                if ($existing !== null) {
                    $this->assertHoldReplay(Database::connection(), $existing, $userId, $showtimeId, $seatIds);
                    return $code;
                }
            }
            throw $failure;
        }
    }

    private function assertHoldReplay(\PDO $pdo, array $order, string $userId, string $showtimeId, array $seatIds): void
    {
        if ((string) $order['ma_nguoi_dung'] !== $userId || (string) $order['ma_suat'] !== $showtimeId) {
            throw new \DomainException('Mã yêu cầu đã được sử dụng.');
        }
        $existing = $this->all($pdo, 'SELECT ma_ghe FROM CHI_TIET_GHE WHERE ma_don = CAST(? AS UNSIGNED)',
            [(string) $order['ma_don']]);
        $existingIds = array_map('strval', array_column($existing, 'ma_ghe'));
        sort($existingIds, SORT_STRING);
        if ($seatIds !== $existingIds) {
            throw new \DomainException('Mã giữ ghế đã được dùng cho một lựa chọn khác.');
        }
    }

    public function updateHold(string $userId, string $code, array $comboSelection, string $discountCode,
        array $contactInput): bool
    {
        $comboSelection = $this->comboSelection($comboSelection);
        $discountCode = strtoupper(trim($discountCode));
        if ($discountCode !== '' && preg_match('/\A[A-Z0-9_-]{1,40}\z/D', $discountCode) !== 1) {
            throw new \InvalidArgumentException('Mã giảm giá không hợp lệ.');
        }
        $preliminary = $this->bookingKey($code, $userId);
        return $this->transaction(function (\PDO $pdo) use (
            $userId, $code, $comboSelection, $discountCode, $contactInput, $preliminary
        ): bool {
            $showtime = $this->lockRoomAndShowtime($pdo, (string) $preliminary['ma_suat']);
            $this->lockActiveUser($pdo, $userId);

            $orderRead = $this->one($pdo,
                'SELECT ma_don, ma_giam_gia FROM DON_DAT_VE
                 WHERE ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED)',
                [$code, $userId]) ?? throw new \OutOfBoundsException();
            $existingDiscountId = $orderRead['ma_giam_gia'] === null ? null : (string) $orderRead['ma_giam_gia'];
            $existingCoupon = $existingDiscountId === null ? null : $this->one($pdo,
                'SELECT ma_giam_gia, ma_code FROM MA_GIAM_GIA WHERE ma_giam_gia = CAST(? AS UNSIGNED)',
                [$existingDiscountId]);
            $sameDiscount = $discountCode !== '' && $existingCoupon !== null
                && hash_equals((string) $existingCoupon['ma_code'], $discountCode);
            $newDiscountId = null;
            if ($discountCode !== '' && !$sameDiscount) {
                $newDiscountId = $this->scalar($pdo,
                    'SELECT ma_giam_gia FROM MA_GIAM_GIA WHERE ma_code = ?', [$discountCode]);
                if ($newDiscountId === false) {
                    throw new \InvalidArgumentException('Mã giảm giá không tồn tại.');
                }
                $newDiscountId = (string) $newDiscountId;
            }
            $discountIds = array_values(array_unique(array_filter([$existingDiscountId, $newDiscountId])));
            $lockedDiscounts = $this->lockDiscounts($pdo, $discountIds);

            $oldComboRows = $this->all($pdo,
                'SELECT ma_combo, so_luong, gia FROM CHI_TIET_COMBO WHERE ma_don = CAST(? AS UNSIGNED)',
                [(string) $orderRead['ma_don']]);
            $oldCombos = [];
            foreach ($oldComboRows as $row) {
                $oldCombos[(string) $row['ma_combo']] = $row;
            }
            $comboIds = array_values(array_unique(array_merge(array_keys($oldCombos), array_keys($comboSelection))));
            $lockedCombos = $this->lockCombos($pdo, $comboIds);

            $order = $this->one($pdo,
                'SELECT ma_don, ma_nguoi_dung, ma_suat, ma_giam_gia, tong_tien, tien_giam,
                    trang_thai, giu_den
                 FROM DON_DAT_VE WHERE ma_don = CAST(? AS UNSIGNED)
                    AND ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED) FOR UPDATE',
                [(string) $orderRead['ma_don'], $code, $userId]) ?? throw new \OutOfBoundsException();
            if ((string) $order['ma_suat'] !== (string) $showtime['ma_suat']) {
                throw new \DomainException('Thông tin suất chiếu đã thay đổi.');
            }
            if ($order['trang_thai'] !== 'HELD') {
                return false;
            }
            if ((string) $order['giu_den'] <= (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)')) {
                $this->expireOrder($pdo, (string) $order['ma_don']);
                return false;
            }
            if ($this->manualPayment($pdo, (string) $order['ma_don']) !== null) {
                throw new \DomainException('Đơn đã có yêu cầu thanh toán. Tổng tiền và thông tin người đặt đã được cố định.');
            }
            $contact = BookingContact::validate($contactInput);
            $seatRows = $this->lockSeatDetails($pdo, (string) $order['ma_don']);
            if ($seatRows === [] || count(array_filter($seatRows,
                static fn (array $row): bool => $row['trang_thai'] === 'HELD')) !== count($seatRows)) {
                throw new \DomainException('Các ghế của đơn không còn được giữ.');
            }
            $seatSubtotal = array_sum(array_map(static fn (array $row): int => (int) $row['gia'], $seatRows));
            $comboSubtotal = 0;
            $nextCombos = [];
            foreach ($comboSelection as $comboId => $quantity) {
                $old = $oldCombos[$comboId] ?? null;
                $combo = $lockedCombos[$comboId] ?? null;
                if ($old !== null && (int) $old['so_luong'] === $quantity) {
                    $price = (int) $old['gia'];
                } else {
                    if ($combo === null || (int) $combo['hoat_dong'] !== 1) {
                        throw new \InvalidArgumentException('Một combo đã chọn không còn được bán.');
                    }
                    $price = (int) $combo['gia'];
                }
                $comboSubtotal += $price * $quantity;
                $nextCombos[] = ['id' => $comboId, 'quantity' => $quantity, 'price' => $price];
            }
            $discount = 0;
            $discountId = null;
            if ($sameDiscount) {
                $discount = (int) $order['tien_giam'];
                $discountId = $existingDiscountId;
            } elseif ($newDiscountId !== null) {
                $coupon = $lockedDiscounts[$newDiscountId] ?? null;
                if ($coupon === null || (int) $coupon['hoat_dong'] !== 1
                    || (string) $coupon['han_su_dung'] <= (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)')) {
                    throw new \InvalidArgumentException('Mã giảm giá đã hết hạn hoặc đang tắt.');
                }
                $used = (int) $this->scalar($pdo,
                    "SELECT COUNT(*) FROM DON_DAT_VE
                     WHERE ma_giam_gia = CAST(? AS UNSIGNED) AND ma_don <> CAST(? AS UNSIGNED)
                        AND (trang_thai = 'CONFIRMED'
                            OR (trang_thai = 'HELD' AND giu_den > UTC_TIMESTAMP(6)))",
                    [$newDiscountId, (string) $order['ma_don']]);
                if ($used >= (int) $coupon['so_lan_toi_da']) {
                    throw new \InvalidArgumentException('Mã giảm giá đã hết lượt sử dụng.');
                }
                $discount = $this->discountAmount($seatSubtotal, $coupon);
                $discountId = $newDiscountId;
            }
            $total = $seatSubtotal - $discount + $comboSubtotal;
            $this->assertTotal($total);
            $this->execute($pdo,
                'UPDATE DON_DAT_VE SET ma_giam_gia = ?, tien_giam = ?, tong_tien = ?,
                    nguoi_dat_ho_ten = ?, nguoi_dat_email = ?, nguoi_dat_so_dien_thoai = ?, nguoi_dat_ghi_chu = ?
                 WHERE ma_don = CAST(? AS UNSIGNED)',
                [$discountId, (string) $discount, (string) $total, ...$contact, (string) $order['ma_don']]);
            $this->execute($pdo, 'DELETE FROM CHI_TIET_COMBO WHERE ma_don = CAST(? AS UNSIGNED)',
                [(string) $order['ma_don']]);
            foreach ($nextCombos as $item) {
                $this->execute($pdo,
                    'INSERT INTO CHI_TIET_COMBO (ma_don, ma_combo, so_luong, gia)
                     VALUES (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED), ?, ?)',
                    [(string) $order['ma_don'], $item['id'], $item['quantity'], (string) $item['price']]);
            }
            return true;
        });
    }

    public function pay(string $userId, string $code, string $outcome, string $previousAttempt, string $seenTotal): string
    {
        if (!in_array($outcome, ['success', 'failure'], true)
            || ($previousAttempt !== '0' && !UnsignedId::valid($previousAttempt))
            || preg_match('/\A(?:0|[1-9][0-9]{0,13})\z/D', $seenTotal) !== 1) {
            throw new \InvalidArgumentException('Kết quả mô phỏng thanh toán không hợp lệ.');
        }
        if (!PaymentMode::mockEnabled()) {
            throw new \DomainException('Thanh toán mô phỏng chỉ khả dụng trên database kiểm thử biệt lập.');
        }
        $preliminary = $this->bookingKey($code, $userId);
        return $this->transaction(function (\PDO $pdo) use ($userId, $code, $outcome, $previousAttempt, $seenTotal, $preliminary): string {
            $showtime = $this->lockRoomAndShowtime($pdo, (string) $preliminary['ma_suat']);
            $this->lockActiveUser($pdo, $userId);
            $read = $this->one($pdo,
                'SELECT ma_don, ma_giam_gia FROM DON_DAT_VE
                 WHERE ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED)',
                [$code, $userId]) ?? throw new \OutOfBoundsException();
            $discountIds = $read['ma_giam_gia'] === null ? [] : [(string) $read['ma_giam_gia']];
            $this->lockDiscounts($pdo, $discountIds);
            $comboRows = $this->all($pdo,
                'SELECT ma_combo FROM CHI_TIET_COMBO WHERE ma_don = CAST(? AS UNSIGNED)',
                [(string) $read['ma_don']]);
            $comboIds = array_map(static fn (array $row): string => (string) $row['ma_combo'], $comboRows);
            $this->lockCombos($pdo, $comboIds);
            $order = $this->one($pdo,
                'SELECT ma_don, ma_suat, ma_danh_gia, tong_tien, tien_giam, trang_thai, giu_den,
                    nguoi_dat_ho_ten, nguoi_dat_email, nguoi_dat_so_dien_thoai, nguoi_dat_ghi_chu
                 FROM DON_DAT_VE WHERE ma_don = CAST(? AS UNSIGNED)
                    AND ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED) FOR UPDATE',
                [(string) $read['ma_don'], $code, $userId]) ?? throw new \OutOfBoundsException();
            $seatRows = $this->lockSeatDetails($pdo, (string) $order['ma_don']);
            if ($seatRows === []) {
                throw new \DomainException('Đơn không có ghế để thanh toán.');
            }
            $orderCombos = $this->all($pdo,
                'SELECT ma_combo, so_luong, gia FROM CHI_TIET_COMBO
                 WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_combo FOR UPDATE',
                [(string) $order['ma_don']]);
            $payments = $this->all($pdo,
                'SELECT ma_thanh_toan, phuong_thuc, so_tien, trang_thai, ngay_thanh_toan
                 FROM THANH_TOAN WHERE ma_don = CAST(? AS UNSIGNED)
                 ORDER BY ma_thanh_toan FOR UPDATE', [(string) $order['ma_don']]);
            if (array_intersect(array_keys(PaymentMode::MANUAL_METHODS), array_column($payments, 'phuong_thuc'))) {
                throw new \DomainException('Đơn đã có yêu cầu thanh toán thủ công.');
            }
            $tickets = $this->all($pdo,
                'SELECT ma_ve, ma_ghe, trang_thai FROM VE_XEM_PHIM
                 WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_ghe FOR UPDATE',
                [(string) $order['ma_don']]);
            if ((string) $order['ma_suat'] !== (string) $showtime['ma_suat']) {
                throw new \DomainException('Thông tin suất chiếu đã thay đổi.');
            }
            if ($order['trang_thai'] === 'CONFIRMED') {
                return 'CONFIRMED';
            }
            if ($order['trang_thai'] !== 'HELD') {
                return (string) $order['trang_thai'];
            }
            if ((string) $order['giu_den'] <= (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)')
                || (string) $showtime['gio_bat_dau'] <= (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)')) {
                $this->expireOrder($pdo, (string) $order['ma_don']);
                return 'EXPIRED';
            }
            try {
                BookingContact::validate($order);
            } catch (\InvalidArgumentException) {
                throw new \DomainException('Vui lòng lưu thông tin người đặt hợp lệ trước khi thanh toán.');
            }
            $latest = $payments === [] ? null : $payments[array_key_last($payments)];
            if ((string) ($latest['ma_thanh_toan'] ?? '0') !== $previousAttempt) {
                return (string) ($latest['trang_thai'] ?? 'HELD');
            }
            if (count(array_filter($seatRows,
                static fn (array $row): bool => $row['trang_thai'] === 'HELD')) !== count($seatRows)) {
                throw new \DomainException('Các ghế của đơn không còn được giữ.');
            }
            $amount = $this->snapshotAmount($order, $seatRows, $orderCombos);
            $this->assertTotal($amount);
            if ((string) $amount !== (string) $order['tong_tien']) {
                throw new \DomainException('Tổng tiền của đơn không khớp snapshot.');
            }
            if ((string) $amount !== $seenTotal) {
                throw new \DomainException('Tổng tiền đã thay đổi. Hãy kiểm tra lại trước khi thanh toán.');
            }
            if (count($tickets) !== 0) {
                throw new \DomainException('Đơn đang giữ ghế đã có vé phát hành.');
            }
            $method = $amount === 0 ? 'INTERNAL' : 'MOCK';
            if (($latest['trang_thai'] ?? null) === 'PENDING') {
                $paymentId = (string) $latest['ma_thanh_toan'];
                $this->execute($pdo,
                    'UPDATE THANH_TOAN SET phuong_thuc = ?, so_tien = ? WHERE ma_thanh_toan = CAST(? AS UNSIGNED)',
                    [$method, (string) $amount, $paymentId]);
            } else {
                $this->execute($pdo,
                    "INSERT INTO THANH_TOAN (ma_don, phuong_thuc, so_tien, trang_thai, cap_nhat_luc)
                     VALUES (CAST(? AS UNSIGNED), ?, ?, 'PENDING', UTC_TIMESTAMP(6))",
                    [(string) $order['ma_don'], $method, (string) $amount]);
                $paymentId = $pdo->lastInsertId();
            }
            if ($outcome === 'failure') {
                $this->execute($pdo,
                    "UPDATE THANH_TOAN SET trang_thai = 'FAILED', cap_nhat_luc = UTC_TIMESTAMP(6)
                     WHERE ma_thanh_toan = CAST(? AS UNSIGNED) AND trang_thai = 'PENDING'",
                    [$paymentId]);
                return 'FAILED';
            }
            $this->execute($pdo,
                "UPDATE THANH_TOAN SET trang_thai = 'SUCCESS', so_tien_nhan = so_tien,
                    ngay_thanh_toan = UTC_TIMESTAMP(6), cap_nhat_luc = UTC_TIMESTAMP(6)
                 WHERE ma_thanh_toan = CAST(? AS UNSIGNED) AND trang_thai = 'PENDING'",
                [$paymentId]);
            $this->completeOrder($pdo, (string) $order['ma_don'], $seatRows);
            return 'CONFIRMED';
        });
    }

    public function startManualPayment(string $userId, string $code, string $method, string $seenTotal): void
    {
        $this->requireManualMode();
        if (!isset(PaymentMode::MANUAL_METHODS[$method])) {
            throw new \InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }
        $key = $this->bookingKey($code, $userId);
        $this->transaction(function (\PDO $pdo) use ($key, $userId, $method, $seenTotal): void {
            $id = (string) $key['ma_don'];
            $show = $this->lockRoomAndShowtime($pdo, (string) $key['ma_suat']);
            $this->lockActiveUser($pdo, $userId);
            $order = $this->paymentOrder($pdo, $id);
            $now = (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)');
            if ($order['trang_thai'] !== 'HELD' || $order['giu_den'] <= $now) {
                throw new \DomainException('Đơn đã hết thời gian giữ ghế hoặc không còn chờ thanh toán.');
            }
            $existing = $this->manualPayment($pdo, $id);
            if ($existing !== null) {
                if ($existing['phuong_thuc'] !== $method) {
                    throw new \DomainException('Phương thức đã được cố định cho đơn này.');
                }
                return;
            }
            if (!$this->showOnSale($pdo, $show, $now)) {
                throw new \DomainException('Suất chiếu không còn mở bán.');
            }
            $profile = (new PaymentSettings())->current();
            $enabled = $method === PaymentMode::BANK_QR ? $profile['bank_enabled'] : $profile['cash_enabled'];
            if (!$enabled || $profile['version'] === '') {
                throw new \DomainException('Phương thức này chưa được mở.');
            }
            BookingContact::validate($order);
            $seats = $this->lockSeatDetails($pdo, $id);
            if (!$this->heldSeats($seats)) {
                throw new \DomainException('Ghế của đơn không còn được giữ.');
            }
            $amount = $this->snapshotAmount($order, $seats, $this->paymentCombos($pdo, $id));
            $this->assertTotal($amount);
            if ($amount <= 0 || (string) $amount !== (string) $order['tong_tien'] || (string) $amount !== $seenTotal) {
                throw new \DomainException('Hãy kiểm tra lại tổng tiền đã lưu. Đơn thanh toán thủ công phải có số tiền dương.');
            }
            if ($this->scalar($pdo, "SELECT ma_thanh_toan FROM THANH_TOAN WHERE ma_don = CAST(? AS UNSIGNED)
                AND (trang_thai = 'PENDING' OR ngay_thanh_toan IS NOT NULL) LIMIT 1", [$id]) !== false
                || $this->hasTickets($pdo, $id)) {
                throw new \DomainException('Đơn đã có giao dịch hoặc vé cần kiểm tra.');
            }
            $now = (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)');
            if ($order['giu_den'] <= $now || $show['gio_bat_dau'] <= $now) {
                throw new \DomainException('Đã hết thời gian để bắt đầu thanh toán.');
            }
            $this->execute($pdo, "INSERT INTO THANH_TOAN
                (ma_don, phuong_thuc, so_tien, trang_thai, tao_luc, cap_nhat_luc, phien_cau_hinh)
                VALUES (CAST(? AS UNSIGNED), ?, ?, 'PENDING', UTC_TIMESTAMP(6), UTC_TIMESTAMP(6), ?)",
                [$id, $method, (string) $amount, $profile['version']]);
        });
    }

    public function reportBankTransfer(string $userId, string $code): void
    {
        $this->requireManualMode();
        $key = $this->bookingKey($code, $userId);
        $this->transaction(function (\PDO $pdo) use ($key, $userId): void {
            $id = (string) $key['ma_don'];
            $this->lockActiveUser($pdo, $userId);
            $this->paymentOrder($pdo, $id);
            $payment = $this->manualPayment($pdo, $id);
            if (($payment['phuong_thuc'] ?? null) !== PaymentMode::BANK_QR) {
                throw new \OutOfBoundsException();
            }
            $this->execute($pdo, "UPDATE THANH_TOAN SET bao_chuyen_khoan_luc = UTC_TIMESTAMP(6), cap_nhat_luc = UTC_TIMESTAMP(6)
                WHERE ma_thanh_toan = CAST(? AS UNSIGNED) AND bao_chuyen_khoan_luc IS NULL
                    AND trang_thai IN ('PENDING', 'FAILED')", [(string) $payment['ma_thanh_toan']]);
        });
    }

    public function confirmManualPayment(string $adminId, string $paymentId, string $received, string $reference, string $note): string
    {
        $this->requireManualMode();
        $reference = strtoupper(trim($reference));
        $note = trim($note);
        if (!UnsignedId::valid($adminId) || !UnsignedId::valid($paymentId)
            || preg_match('/\A[1-9][0-9]{0,13}\z/D', $received) !== 1
            || $note === '' || mb_strlen($note, 'UTF-8') > 500 || !mb_check_encoding($note, 'UTF-8')
            || preg_match('/[<>\p{C}]/u', $note)) {
            throw new \InvalidArgumentException('Nhập số tiền thực nhận và ghi chú đối soát hợp lệ.');
        }
        $key = $this->one(Database::connection(), 'SELECT o.ma_suat, o.ma_don FROM THANH_TOAN t
            JOIN DON_DAT_VE o USING (ma_don) WHERE t.ma_thanh_toan = CAST(? AS UNSIGNED)', [$paymentId])
            ?? throw new \OutOfBoundsException();
        try {
            return $this->transaction(function (\PDO $pdo) use ($key, $adminId, $paymentId, $received, $reference, $note): string {
                $show = $this->lockRoomAndShowtime($pdo, (string) $key['ma_suat']);
                $admin = $this->one($pdo, 'SELECT vai_tro, bi_khoa FROM NGUOI_DUNG
                    WHERE ma_nguoi_dung = CAST(? AS UNSIGNED) FOR UPDATE', [$adminId]);
                if (($admin['vai_tro'] ?? null) !== 'ADMIN' || (int) $admin['bi_khoa'] !== 0) {
                    throw new \App\Core\HttpException(403);
                }
                $id = (string) $key['ma_don'];
                $coupon = $this->scalar($pdo, 'SELECT ma_giam_gia FROM DON_DAT_VE WHERE ma_don = CAST(? AS UNSIGNED)', [$id]);
                $this->lockDiscounts($pdo, $coupon === null ? [] : [(string) $coupon]);
                $order = $this->paymentOrder($pdo, $id);
                $seats = $this->lockSeatDetails($pdo, $id);
                $combos = $this->paymentCombos($pdo, $id);
                $payment = $this->manualPayment($pdo, $id);
                if ((string) ($payment['ma_thanh_toan'] ?? '') !== $paymentId) {
                    throw new \OutOfBoundsException();
                }
                if (!in_array($payment['trang_thai'], ['PENDING', 'FAILED'], true)) {
                    return $payment['trang_thai'];
                }
                $bank = $payment['phuong_thuc'] === PaymentMode::BANK_QR;
                if ($bank ? preg_match('/\A[A-Z0-9][A-Z0-9._\/-]{0,95}\z/D', $reference) !== 1 : $reference !== '') {
                    throw new \InvalidArgumentException($bank ? 'Nhập mã giao dịch ngân hàng hợp lệ.' : 'Thanh toán tiền mặt dùng ghi chú biên nhận.');
                }
                $hasTickets = $this->hasTickets($pdo, $id);
                $snapshot = $this->snapshotAmount($order, $seats, $combos);
                $now = (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)');
                $onSale = $this->showOnSale($pdo, $show, $now);
                $now = (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)');
                $reason = match (true) {
                    $order['trang_thai'] === 'EXPIRED' || ($order['trang_thai'] === 'HELD' && $order['giu_den'] <= $now) => 'HOLD_EXPIRED',
                    $order['trang_thai'] !== 'HELD' || $payment['trang_thai'] !== 'PENDING' => 'ORDER_UNAVAILABLE',
                    !$onSale || $show['gio_bat_dau'] <= $now => 'SHOW_UNAVAILABLE',
                    !$this->heldSeats($seats) || $hasTickets => 'SEATS_UNAVAILABLE',
                    (string) $snapshot !== (string) $order['tong_tien']
                        || (string) $snapshot !== (string) $payment['so_tien'] => 'SNAPSHOT_CHANGED',
                    (int) $received < $snapshot => 'UNDERPAID',
                    (int) $received > $snapshot => 'OVERPAID',
                    default => null,
                };
                if ($reason === 'HOLD_EXPIRED') {
                    $this->expireOrder($pdo, $id);
                }
                $status = $reason === null ? 'SUCCESS' : 'REVIEW_REQUIRED';
                $count = $this->execute($pdo, "UPDATE THANH_TOAN SET trang_thai = ?, so_tien_nhan = ?,
                    ma_giao_dich_ngan_hang = ?, nguoi_xac_nhan = CAST(? AS UNSIGNED), doi_soat_luc = ?,
                    ghi_chu_doi_soat = ?, ly_do_doi_soat = ?, ngay_thanh_toan = ?, cap_nhat_luc = ?
                    WHERE ma_thanh_toan = CAST(? AS UNSIGNED) AND trang_thai IN ('PENDING', 'FAILED')",
                    [$status, $received, $bank ? $reference : null, $adminId, $now, $note, $reason,
                        $reason === null ? $now : null, $now, $paymentId]);
                if ($count !== 1) {
                    throw new \DomainException('Giao dịch đã thay đổi, vui lòng mở lại.');
                }
                if ($reason === null) {
                    $this->completeOrder($pdo, $id, $seats);
                }
                return $status;
            });
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062 && str_contains($error->getMessage(), 'uq_thanh_toan_gd_ngan_hang')) {
                throw new \DomainException('Mã giao dịch ngân hàng đã được ghi nhận cho đơn khác.');
            }
            throw $error;
        }
    }

    private function requireManualMode(): void
    {
        if (!PaymentMode::manualEnabled()) {
            throw new \DomainException('Thanh toán xác nhận thủ công chưa được mở.');
        }
    }

    private function paymentOrder(\PDO $pdo, string $id): array
    {
        return $this->one($pdo, 'SELECT ma_don, ma_suat, tong_tien, tien_giam, trang_thai, giu_den,
            nguoi_dat_ho_ten, nguoi_dat_email, nguoi_dat_so_dien_thoai, nguoi_dat_ghi_chu
            FROM DON_DAT_VE WHERE ma_don = CAST(? AS UNSIGNED) FOR UPDATE', [$id]) ?? throw new \OutOfBoundsException();
    }

    private function manualPayment(\PDO $pdo, string $id): ?array
    {
        return $this->one($pdo, "SELECT ma_thanh_toan, phuong_thuc, so_tien, trang_thai
            FROM THANH_TOAN WHERE ma_don = CAST(? AS UNSIGNED) AND phuong_thuc IN ('BANK_QR', 'CASH') FOR UPDATE", [$id]);
    }

    private function paymentCombos(\PDO $pdo, string $id): array
    {
        return $this->all($pdo, 'SELECT gia, so_luong FROM CHI_TIET_COMBO
            WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_combo FOR UPDATE', [$id]);
    }

    private function hasTickets(\PDO $pdo, string $id): bool
    {
        return $this->scalar($pdo, 'SELECT ma_ve FROM VE_XEM_PHIM WHERE ma_don = CAST(? AS UNSIGNED) LIMIT 1 FOR UPDATE', [$id]) !== false;
    }

    private function heldSeats(array $seats): bool
    {
        return $seats !== [] && array_unique(array_column($seats, 'trang_thai')) === ['HELD'];
    }

    private function showOnSale(\PDO $pdo, array $show, string $now): bool
    {
        if ($show['trang_thai'] !== 'OPEN' || $show['trang_thai_phong'] !== 'ACTIVE' || $show['gio_bat_dau'] <= $now) {
            return false;
        }
        $movie = $this->one($pdo, 'SELECT trang_thai, ngay_khoi_chieu, ngay_ket_thuc
            FROM PHIM WHERE ma_phim = CAST(? AS UNSIGNED) FOR SHARE', [(string) $show['ma_phim']]);
        return ($movie['trang_thai'] ?? null) === 'PUBLISHED' && CinemaDates::withinFilm($show['gio_bat_dau'], $movie);
    }

    private function snapshotAmount(array $order, array $seats, array $combos): int
    {
        return array_sum(array_map(static fn (array $seat): int => (int) $seat['gia'], $seats))
            + array_sum(array_map(static fn (array $combo): int => (int) $combo['gia'] * (int) $combo['so_luong'], $combos))
            - (int) $order['tien_giam'];
    }

    private function completeOrder(\PDO $pdo, string $id, array $seats): void
    {
        if ($this->execute($pdo, "UPDATE DON_DAT_VE SET trang_thai = 'CONFIRMED'
            WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'HELD'", [$id]) !== 1
            || $this->execute($pdo, "UPDATE CHI_TIET_GHE SET trang_thai = 'SOLD'
            WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'HELD'", [$id]) !== count($seats)) {
            throw new \DomainException('Đơn hoặc ghế đã thay đổi trước khi phát hành vé.');
        }
        foreach ($seats as $seat) {
            $this->execute($pdo, "INSERT INTO VE_XEM_PHIM (ma_ve, ma_don, ma_qr, trang_thai, ma_ghe)
                VALUES (?, CAST(? AS UNSIGNED), ?, 'ISSUED', CAST(? AS UNSIGNED))",
                [strtoupper(bin2hex(random_bytes(16))), $id, random_bytes(32), (string) $seat['ma_ghe']]);
        }
    }

    public function cancel(string $userId, string $code, bool $allowLockedOwner = false): string
    {
        $preliminary = $this->bookingKey($code, $userId);
        return $this->transaction(function (\PDO $pdo) use ($userId, $code, $preliminary, $allowLockedOwner): string {
            $showtime = $this->lockRoomAndShowtime($pdo, (string) $preliminary['ma_suat']);
            if (!$allowLockedOwner) {
                $this->lockActiveUser($pdo, $userId);
            }
            $read = $this->one($pdo,
                'SELECT ma_don, ma_giam_gia FROM DON_DAT_VE
                 WHERE ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED)',
                [$code, $userId]) ?? throw new \OutOfBoundsException();
            $discountIds = $read['ma_giam_gia'] === null ? [] : [(string) $read['ma_giam_gia']];
            $this->lockDiscounts($pdo, $discountIds);
            $combos = $this->all($pdo,
                'SELECT ma_combo FROM CHI_TIET_COMBO WHERE ma_don = CAST(? AS UNSIGNED)',
                [(string) $read['ma_don']]);
            $this->lockCombos($pdo, array_map(static fn (array $row): string => (string) $row['ma_combo'], $combos));
            $order = $this->one($pdo,
                'SELECT ma_don, ma_suat, trang_thai, giu_den FROM DON_DAT_VE
                 WHERE ma_don = CAST(? AS UNSIGNED) AND ma_dat_ve = ?
                    AND ma_nguoi_dung = CAST(? AS UNSIGNED) FOR UPDATE',
                [(string) $read['ma_don'], $code, $userId]) ?? throw new \OutOfBoundsException();
            $seats = $this->lockSeatDetails($pdo, (string) $order['ma_don']);
            $this->all($pdo,
                'SELECT ma_don, trang_thai FROM THANH_TOAN
                 WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_thanh_toan FOR UPDATE',
                [(string) $order['ma_don']]);
            if ((string) $order['ma_suat'] !== (string) $showtime['ma_suat']) {
                throw new \DomainException('Thông tin suất chiếu đã thay đổi.');
            }
            if ($order['trang_thai'] === 'CANCELLED' || $order['trang_thai'] === 'EXPIRED') {
                return (string) $order['trang_thai'];
            }
            if ($order['trang_thai'] !== 'HELD') {
                throw new \DomainException('Chỉ có thể hủy đơn đang giữ ghế.');
            }
            if ((string) $order['giu_den'] <= (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)')) {
                $this->expireOrder($pdo, (string) $order['ma_don']);
                return 'EXPIRED';
            }
            $this->execute($pdo,
                "UPDATE THANH_TOAN SET trang_thai = 'FAILED', cap_nhat_luc = UTC_TIMESTAMP(6)
                 WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'PENDING'",
                [(string) $order['ma_don']]);
            $this->execute($pdo,
                "UPDATE DON_DAT_VE SET trang_thai = 'CANCELLED'
                 WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'HELD'",
                [(string) $order['ma_don']]);
            $this->execute($pdo,
                "UPDATE CHI_TIET_GHE SET trang_thai = 'RELEASED'
                 WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'HELD'",
                [(string) $order['ma_don']]);
            return 'CANCELLED';
        });
    }

    public function review(string $userId, string $code, array $input, ?\PDO $transaction = null): string
    {
        $rating = filter_var($input['so_sao'] ?? null, FILTER_VALIDATE_INT);
        $comment = $input['binh_luan'] ?? '';
        $comment = is_string($comment) ? trim($comment) : null;
        if ($rating === false || $rating < 1 || $rating > 5 || $comment === null
            || preg_match('/\A.{0,2000}\z/us', $comment) !== 1) {
            throw new \InvalidArgumentException('Số sao hoặc nội dung đánh giá không hợp lệ.');
        }
        if ($transaction !== null && !$transaction->inTransaction()) {
            throw new \LogicException('An active transaction is required when supplying a review connection.');
        }
        $preliminary = $this->bookingKey($code, $userId, $transaction);
        $review = function (\PDO $pdo) use ($userId, $code, $rating, $comment, $preliminary): string {
            $showtime = $this->lockRoomAndShowtime($pdo, (string) $preliminary['ma_suat']);
            $this->lockActiveUser($pdo, $userId);
            $read = $this->one($pdo,
                'SELECT ma_don, ma_giam_gia FROM DON_DAT_VE
                 WHERE ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED)',
                [$code, $userId]) ?? throw new \OutOfBoundsException();
            $discountIds = $read['ma_giam_gia'] === null ? [] : [(string) $read['ma_giam_gia']];
            $this->lockDiscounts($pdo, $discountIds);
            $combos = $this->all($pdo,
                'SELECT ma_combo FROM CHI_TIET_COMBO WHERE ma_don = CAST(? AS UNSIGNED)',
                [(string) $read['ma_don']]);
            $this->lockCombos($pdo, array_map(static fn (array $row): string => (string) $row['ma_combo'], $combos));
            $order = $this->one($pdo,
                'SELECT ma_don, ma_nguoi_dung, ma_suat, ma_danh_gia, trang_thai
                 FROM DON_DAT_VE WHERE ma_don = CAST(? AS UNSIGNED) AND ma_dat_ve = ?
                    AND ma_nguoi_dung = CAST(? AS UNSIGNED) FOR UPDATE',
                [(string) $read['ma_don'], $code, $userId]) ?? throw new \OutOfBoundsException();
            $seats = $this->lockSeatDetails($pdo, (string) $order['ma_don']);
            $this->all($pdo,
                'SELECT ma_thanh_toan, trang_thai FROM THANH_TOAN
                 WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_thanh_toan FOR UPDATE',
                [(string) $order['ma_don']]);
            $tickets = $this->all($pdo,
                'SELECT ma_ve, ma_ghe, trang_thai FROM VE_XEM_PHIM
                 WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_ghe FOR UPDATE',
                [(string) $order['ma_don']]);
            if ((string) $order['ma_suat'] !== (string) $showtime['ma_suat']
                || $order['trang_thai'] !== 'CONFIRMED' || $seats === [] || count($tickets) !== count($seats)
                || count(array_filter($seats, static fn (array $seat): bool => $seat['trang_thai'] === 'SOLD')) !== count($seats)
                || count(array_filter($tickets, static fn (array $ticket): bool => in_array($ticket['trang_thai'], ['ISSUED', 'USED'], true))) !== count($tickets)) {
                throw new \DomainException('Chỉ chủ đơn có vé hợp lệ mới được đánh giá.');
            }
            if ((string) $showtime['gio_ket_thuc'] > (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)')) {
                throw new \DomainException('Chỉ có thể đánh giá sau khi suất chiếu kết thúc.');
            }
            $existing = $this->one($pdo,
                'SELECT ma_danh_gia, ma_nguoi_dung, ma_phim FROM DANH_GIA
                 WHERE ma_nguoi_dung = CAST(? AS UNSIGNED) AND ma_phim = CAST(? AS UNSIGNED)
                 FOR UPDATE', [$userId, (string) $showtime['ma_phim']]);
            if ($existing !== null) {
                throw new \DomainException('Bạn đã đánh giá phim này.');
            }
            $this->execute($pdo,
                'INSERT INTO DANH_GIA (ma_nguoi_dung, ma_phim, so_sao, binh_luan)
                 VALUES (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED), ?, ?)',
                [$userId, (string) $showtime['ma_phim'], $rating, $comment === '' ? null : $comment]);
            $reviewId = $pdo->lastInsertId();
            $this->execute($pdo,
                'UPDATE DON_DAT_VE SET ma_danh_gia = CAST(? AS UNSIGNED)
                 WHERE ma_don = CAST(? AS UNSIGNED)',
                [$reviewId, (string) $order['ma_don']]);
            return $reviewId;
        };
        return $transaction === null ? $this->transaction($review) : $review($transaction);
    }

    public function releaseExpired(): int
    {
        $rows = $this->all(Database::connection(),
            "SELECT ma_don, ma_suat FROM DON_DAT_VE
             WHERE trang_thai = 'HELD' AND giu_den <= UTC_TIMESTAMP(6)
             ORDER BY giu_den, ma_don LIMIT 500", []);
        $released = 0;
        foreach ($rows as $row) {
            $released += $this->transaction(function (\PDO $pdo) use ($row): int {
                $this->lockRoomAndShowtime($pdo, (string) $row['ma_suat']);
                $id = (string) $row['ma_don'];
                $order = $this->one($pdo, 'SELECT ma_giam_gia, trang_thai FROM DON_DAT_VE WHERE ma_don = CAST(? AS UNSIGNED)', [$id]);
                if (($order['trang_thai'] ?? null) !== 'HELD') {
                    return 0;
                }
                $this->lockDiscounts($pdo, $order['ma_giam_gia'] === null ? [] : [(string) $order['ma_giam_gia']]);
                $this->expireOrder($pdo, $id);
                return 1;
            });
        }
        return $released;
    }

    private function transaction(callable $operation): mixed
    {
        $pdo = Database::connection();
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $pdo->exec("SET time_zone = '+00:00'");
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $pdo->beginTransaction();
            try {
                $result = $operation($pdo);
                $pdo->commit();
                return $result;
            } catch (RetryBookingTransaction $retry) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($attempt === 3) {
                    throw new \DomainException('Dữ liệu đang được cập nhật đồng thời; vui lòng thử lại.');
                }
                usleep(random_int(10000, 40000) * $attempt);
            } catch (\PDOException $failure) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (!$this->retryable($failure) || $attempt === 3) {
                    throw $failure;
                }
                usleep(random_int(10000, 40000) * $attempt);
            } catch (\Throwable $failure) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $failure;
            }
        }
        throw new \LogicException('Unreachable transaction state.');
    }

    private function lockRoomAndShowtime(\PDO $pdo, string $showtimeId): array
    {
        $preliminary = $this->one($pdo,
            'SELECT ma_phong FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED)', [$showtimeId]);
        if ($preliminary === null) {
            throw new \OutOfBoundsException();
        }
        $room = $this->one($pdo,
            'SELECT ma_phong, trang_thai FROM PHONG_CHIEU WHERE ma_phong = CAST(? AS UNSIGNED) FOR UPDATE',
            [(string) $preliminary['ma_phong']]);
        if ($room === null) {
            throw new \OutOfBoundsException();
        }
        $showtime = $this->one($pdo,
            'SELECT ma_suat, ma_phim, ma_phong, gio_bat_dau, gio_ket_thuc, gia_ve, trang_thai
             FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED) FOR UPDATE', [$showtimeId]);
        if ($showtime === null) {
            throw new \OutOfBoundsException();
        }
        if ((string) $showtime['ma_phong'] !== (string) $room['ma_phong']) {
            throw new RetryBookingTransaction();
        }
        return $showtime + ['trang_thai_phong' => $room['trang_thai']];
    }

    private function lockActiveUser(\PDO $pdo, string $userId): void
    {
        $user = $this->one($pdo,
            'SELECT ma_nguoi_dung, bi_khoa FROM NGUOI_DUNG
             WHERE ma_nguoi_dung = CAST(? AS UNSIGNED) FOR UPDATE', [$userId]);
        if ($user === null) {
            throw new \OutOfBoundsException();
        }
        if ((int) $user['bi_khoa'] !== 0) {
            throw new \DomainException('Tài khoản đang bị khóa.');
        }
    }

    private function expireOrder(\PDO $pdo, string $orderId): void
    {
        $this->execute($pdo,
            "UPDATE DON_DAT_VE SET trang_thai = 'EXPIRED'
             WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'HELD'
                AND giu_den <= UTC_TIMESTAMP(6)", [$orderId]);
        $this->execute($pdo,
            "UPDATE CHI_TIET_GHE SET trang_thai = 'RELEASED'
             WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'HELD'
                AND EXISTS (SELECT 1 FROM DON_DAT_VE
                    WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'EXPIRED')",
            [$orderId, $orderId]);
        $this->execute($pdo,
            "UPDATE THANH_TOAN SET trang_thai = 'FAILED', cap_nhat_luc = UTC_TIMESTAMP(6)
             WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'PENDING'
                AND EXISTS (SELECT 1 FROM DON_DAT_VE
                    WHERE ma_don = CAST(? AS UNSIGNED) AND trang_thai = 'EXPIRED')",
            [$orderId, $orderId]);
    }

    private function bookingKey(string $code, string $userId, ?\PDO $pdo = null): array
    {
        if (preg_match('/\A[A-F0-9]{32}\z/D', $code) !== 1 || !UnsignedId::valid($userId)) {
            throw new \InvalidArgumentException('Mã đơn không hợp lệ.');
        }
        $row = $this->one($pdo ?? Database::connection(),
            'SELECT ma_don, ma_suat FROM DON_DAT_VE
             WHERE ma_dat_ve = ? AND ma_nguoi_dung = CAST(? AS UNSIGNED)',
            [$code, $userId]);
        return $row ?? throw new \OutOfBoundsException();
    }

    private function lockDiscounts(\PDO $pdo, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        usort($ids, static fn (string $left, string $right): int => (int) $left <=> (int) $right);
        $rows = $this->all($pdo,
            'SELECT ma_giam_gia, ma_code, loai_giam, gia_tri_giam, han_su_dung,
                so_lan_toi_da, hoat_dong
             FROM MA_GIAM_GIA WHERE ma_giam_gia IN (' . $this->markers(count($ids)) . ')
             ORDER BY ma_giam_gia FOR UPDATE', $ids);
        $locked = [];
        foreach ($rows as $row) {
            $locked[(string) $row['ma_giam_gia']] = $row;
        }
        return $locked;
    }

    private function lockCombos(\PDO $pdo, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        usort($ids, static fn (string $left, string $right): int => (int) $left <=> (int) $right);
        $rows = $this->all($pdo,
            'SELECT ma_combo, gia, hoat_dong FROM COMBO
             WHERE ma_combo IN (' . $this->markers(count($ids)) . ')
             ORDER BY ma_combo FOR UPDATE', $ids);
        $locked = [];
        foreach ($rows as $row) {
            $locked[(string) $row['ma_combo']] = $row;
        }
        return $locked;
    }

    private function lockSeatDetails(\PDO $pdo, string $orderId): array
    {
        return $this->all($pdo,
            'SELECT ma_ghe, gia, trang_thai FROM CHI_TIET_GHE
             WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_ghe FOR UPDATE', [$orderId]);
    }

    private function comboSelection(array $selection): array
    {
        if (count($selection) > self::MAX_COMBOS) {
            throw new \InvalidArgumentException('Đã chọn quá nhiều loại combo.');
        }
        $result = [];
        foreach ($selection as $id => $quantity) {
            $id = (string) $id;
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if (!UnsignedId::valid($id) || $quantity === false || $quantity < 1 || $quantity > 20) {
                throw new \InvalidArgumentException('Số lượng combo không hợp lệ.');
            }
            $result[$id] = $quantity;
        }
        ksort($result, SORT_NUMERIC);
        return $result;
    }

    private function ids(array $ids, int $maximum, string $message): array
    {
        if (count($ids) > $maximum) {
            throw new \InvalidArgumentException($message);
        }
        $result = [];
        foreach ($ids as $id) {
            if (!UnsignedId::valid($id)) {
                throw new \InvalidArgumentException($message);
            }
            $result[] = $id;
        }
        if (count(array_unique($result)) !== count($result)) {
            throw new \InvalidArgumentException($message);
        }
        sort($result, SORT_STRING);
        return $result;
    }

    private function discountAmount(int $seatSubtotal, array $coupon): int
    {
        $value = (string) $coupon['gia_tri_giam'];
        if ($coupon['loai_giam'] === 'FIXED') {
            return min($seatSubtotal, (int) $value);
        }
        if (preg_match('/\A([0-9]{1,3})(?:\.([0-9]{1,2}))?\z/D', $value, $parts) !== 1) {
            throw new \UnexpectedValueException('Stored discount value is invalid.');
        }
        $basisPoints = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
        return min($seatSubtotal, intdiv($seatSubtotal * $basisPoints + 5000, 10000));
    }

    private function assertTotal(int $total): void
    {
        if ($total < 0 || $total > self::MAX_TOTAL) {
            throw new \InvalidArgumentException('Tổng tiền vượt giới hạn đặt vé.');
        }
    }

    private function markers(int $count): string
    {
        return implode(', ', array_fill(0, $count, 'CAST(? AS UNSIGNED)'));
    }

    private function execute(\PDO $pdo, string $sql, array $values): int
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        return $statement->rowCount();
    }

    private function one(\PDO $pdo, string $sql, array $values): ?array
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    private function all(\PDO $pdo, string $sql, array $values): array
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        return $statement->fetchAll();
    }

    private function scalar(\PDO $pdo, string $sql, array $values = []): mixed
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        return $statement->fetchColumn();
    }

    private function retryable(\PDOException $failure): bool
    {
        $driverCode = $failure->errorInfo[1] ?? null;
        return $failure->getCode() === '40001' || in_array($driverCode, [1205, 1213], true);
    }
}

final class RetryBookingTransaction extends \RuntimeException
{
}
