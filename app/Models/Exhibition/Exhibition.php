<?php
declare(strict_types=1);

namespace App\Models\Exhibition;

use App\Core\Model;

final class Exhibition extends Model
{
    private const PUBLIC_SHOWTIME = "s.trang_thai = 'OPEN' AND s.gio_bat_dau > UTC_TIMESTAMP(6)
        AND p.trang_thai = 'PUBLISHED' AND r.trang_thai = 'ACTIVE'";

    public const ROOM_STATUSES = [
        'ACTIVE' => 'Hoạt động',
        'INACTIVE' => 'Ngừng hoạt động',
        'MAINTENANCE' => 'Bảo trì',
    ];

    public function rooms(): array
    {
        return $this->query(
            "SELECT p.ma_phong, p.ten_phong, p.so_hang, p.so_ghe_moi_hang, p.trang_thai,
                (SELECT COUNT(*) FROM GHE g WHERE g.ma_phong = p.ma_phong) AS seat_count,
                (SELECT COUNT(*) FROM SUAT_CHIEU s WHERE s.ma_phong = p.ma_phong) AS showtime_count,
                (SELECT COUNT(*) FROM SUAT_CHIEU s WHERE s.ma_phong = p.ma_phong
                    AND s.trang_thai = 'OPEN' AND s.gio_bat_dau > UTC_TIMESTAMP(6)) AS open_count
             FROM PHONG_CHIEU p ORDER BY p.ten_phong, p.ma_phong"
        )->fetchAll();
    }

    public function room(string $id, bool $lock = false): ?array
    {
        $room = $this->query(
            'SELECT ma_phong, ten_phong, so_hang, so_ghe_moi_hang, trang_thai
             FROM PHONG_CHIEU WHERE ma_phong = CAST(? AS UNSIGNED)' . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        )->fetch();
        return $room === false ? null : $room;
    }

    public function seats(string $roomId): array
    {
        return $this->query(
            'SELECT g.ma_ghe, g.ma_phong, g.hang_ghe, g.so_ghe, g.loai_ghe,
                EXISTS (SELECT 1 FROM CHI_TIET_GHE d WHERE d.ma_ghe = g.ma_ghe) AS has_history
             FROM GHE g WHERE g.ma_phong = CAST(? AS UNSIGNED)
             ORDER BY g.hang_ghe, g.so_ghe, g.ma_ghe',
            [$roomId]
        )->fetchAll();
    }

    public function seat(string $id): ?array
    {
        $seat = $this->query(
            'SELECT ma_ghe, ma_phong, hang_ghe, so_ghe, loai_ghe
             FROM GHE WHERE ma_ghe = CAST(? AS UNSIGNED)',
            [$id]
        )->fetch();
        return $seat === false ? null : $seat;
    }

    public function movies(): array
    {
        return $this->query(
            'SELECT ma_phim, ten_phim, thoi_luong, trang_thai FROM PHIM ORDER BY ten_phim, ma_phim'
        )->fetchAll();
    }

    public function showtimes(bool $public = false, ?string $movie = null, ?array $period = null): array
    {
        $conditions = [];
        $values = [];
        if ($public) {
            $conditions[] = self::PUBLIC_SHOWTIME;
        }
        if ($movie !== null) {
            $conditions[] = 's.ma_phim = CAST(? AS UNSIGNED)';
            $values[] = $movie;
        }
        if ($period !== null) {
            $conditions[] = 's.gio_bat_dau >= ? AND s.gio_bat_dau < ?';
            array_push($values, ...$period);
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return $this->query(
            'SELECT s.ma_suat, s.ma_phim, s.ma_phong, s.gio_bat_dau, s.gio_ket_thuc,
                s.dinh_dang, s.gia_ve, s.trang_thai, p.ten_phim, p.thoi_luong,
                p.poster, r.ten_phong, r.trang_thai AS trang_thai_phong, r.so_hang, r.so_ghe_moi_hang,
                (SELECT COUNT(*) FROM GHE g WHERE g.ma_phong = s.ma_phong) AS seat_count
             FROM SUAT_CHIEU s JOIN PHIM p USING (ma_phim)
             JOIN PHONG_CHIEU r USING (ma_phong) ' . $where .
            ' ORDER BY s.gio_bat_dau, s.ma_suat',
            $values
        )->fetchAll();
    }

    public function publicShowtimeChoices(): array
    {
        return $this->query(
            'SELECT DISTINCT s.ma_phim, p.ten_phim, DATE(s.gio_bat_dau + INTERVAL 7 HOUR) AS ngay_chieu
             FROM SUAT_CHIEU s JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong)
             WHERE ' . self::PUBLIC_SHOWTIME . ' ORDER BY ngay_chieu, p.ten_phim, s.ma_phim'
        )->fetchAll();
    }

    public function showtime(string $id, bool $public = false): ?array
    {
        $showtime = $this->query(
            'SELECT s.ma_suat, s.ma_phim, s.ma_phong, s.gio_bat_dau, s.gio_ket_thuc,
                s.dinh_dang, s.gia_ve, s.trang_thai, p.ten_phim, p.thoi_luong,
                p.poster, r.ten_phong, r.trang_thai AS trang_thai_phong
             FROM SUAT_CHIEU s JOIN PHIM p USING (ma_phim)
             JOIN PHONG_CHIEU r USING (ma_phong)
             WHERE s.ma_suat = CAST(? AS UNSIGNED)' .
                ($public ? " AND p.trang_thai = 'PUBLISHED' AND r.trang_thai = 'ACTIVE'" : ''),
            [$id]
        )->fetch();
        return $showtime === false ? null : $showtime;
    }

    public function seatsForShowtime(string $showtimeId): array
    {
        return $this->query(
            "SELECT g.ma_ghe, g.hang_ghe, g.so_ghe, g.loai_ghe,
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM CHI_TIET_GHE d JOIN DON_DAT_VE o USING (ma_don)
                        WHERE d.ma_suat = s.ma_suat AND d.ma_ghe = g.ma_ghe AND d.trang_thai = 'SOLD'
                    ) THEN 'SOLD'
                    WHEN EXISTS (
                        SELECT 1 FROM CHI_TIET_GHE d JOIN DON_DAT_VE o USING (ma_don)
                        WHERE d.ma_suat = s.ma_suat AND d.ma_ghe = g.ma_ghe
                            AND d.trang_thai = 'HELD' AND o.trang_thai = 'HELD' AND o.giu_den > UTC_TIMESTAMP(6)
                    ) THEN 'HELD'
                    ELSE 'AVAILABLE'
                END AS availability
             FROM SUAT_CHIEU s JOIN GHE g ON g.ma_phong = s.ma_phong
             WHERE s.ma_suat = CAST(? AS UNSIGNED)
             ORDER BY g.hang_ghe, g.so_ghe, g.ma_ghe",
            [$showtimeId]
        )->fetchAll();
    }

    public function combos(): array
    {
        return $this->query(
            'SELECT ma_combo, ten_combo, mo_ta, gia, hinh_anh FROM COMBO
             WHERE hoat_dong = 1 ORDER BY ten_combo, ma_combo'
        )->fetchAll();
    }

    public function couponForBooking(string $bookingId): ?array
    {
        $coupon = $this->query(
            'SELECT c.ma_code FROM DON_DAT_VE o JOIN MA_GIAM_GIA c USING (ma_giam_gia)
             WHERE o.ma_don = CAST(? AS UNSIGNED)',
            [$bookingId]
        )->fetch();
        return $coupon === false ? null : $coupon;
    }

    public function latestPayment(string $bookingId): ?array
    {
        $payment = $this->query(
            'SELECT ma_thanh_toan, phuong_thuc, so_tien, trang_thai, ngay_thanh_toan, cap_nhat_luc
             FROM THANH_TOAN WHERE ma_don = CAST(? AS UNSIGNED)
             ORDER BY ma_thanh_toan DESC LIMIT 1',
            [$bookingId]
        )->fetch();
        return $payment === false ? null : $payment;
    }

    public function orderPayments(string $id): array
    {
        return $this->query(
            'SELECT ma_thanh_toan, phuong_thuc, trang_thai, so_tien, ngay_thanh_toan, cap_nhat_luc
             FROM THANH_TOAN WHERE ma_don = CAST(? AS UNSIGNED) ORDER BY ma_thanh_toan DESC', [$id]
        )->fetchAll();
    }

    public function review(string $reviewId): ?array
    {
        $review = $this->query(
            'SELECT ma_danh_gia, ma_nguoi_dung, ma_phim, so_sao, binh_luan, ngay_tao
             FROM DANH_GIA WHERE ma_danh_gia = CAST(? AS UNSIGNED)',
            [$reviewId]
        )->fetch();
        return $review === false ? null : $review;
    }

    public function movieReviews(string $movieId): array
    {
        return $this->query(
            'SELECT d.so_sao, d.binh_luan, d.ngay_tao, u.ho_ten
             FROM DANH_GIA d JOIN NGUOI_DUNG u USING (ma_nguoi_dung)
             WHERE d.ma_phim = CAST(? AS UNSIGNED)
             ORDER BY d.ngay_tao DESC, d.ma_danh_gia DESC LIMIT 20',
            [$movieId]
        )->fetchAll();
    }

    public function reviewSummary(string $movieId): array
    {
        return $this->query(
            'SELECT COUNT(*) AS total, AVG(so_sao) AS average FROM DANH_GIA WHERE ma_phim = CAST(? AS UNSIGNED)',
            [$movieId]
        )->fetch();
    }

    public function history(string $userId): array
    {
        return $this->query(
            "SELECT o.ma_don, o.ma_dat_ve, o.tong_tien, o.tien_giam,
                CASE WHEN o.trang_thai = 'HELD' AND o.giu_den <= UTC_TIMESTAMP(6)
                    THEN 'EXPIRED' ELSE o.trang_thai END AS trang_thai,
                o.ngay_tao, o.giu_den, s.gio_bat_dau, s.gio_ket_thuc,
                p.ma_phim, p.ten_phim, r.ten_phong,
                (SELECT COUNT(*) FROM CHI_TIET_GHE d WHERE d.ma_don = o.ma_don) AS seat_count
             FROM DON_DAT_VE o JOIN SUAT_CHIEU s USING (ma_suat)
             JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong)
             WHERE o.ma_nguoi_dung = CAST(? AS UNSIGNED)
             ORDER BY o.ngay_tao DESC, o.ma_don DESC",
            [$userId]
        )->fetchAll();
    }

    public function booking(string $code, string $userId): ?array
    {
        $booking = $this->query(
            "SELECT o.ma_don, o.ma_nguoi_dung, o.ma_suat, o.ma_giam_gia, o.ma_danh_gia,
                o.ma_dat_ve, o.tong_tien, o.tien_giam, o.ngay_tao, o.giu_den,
                o.nguoi_dat_ho_ten, o.nguoi_dat_email, o.nguoi_dat_so_dien_thoai, o.nguoi_dat_ghi_chu,
                u.ho_ten AS account_name, u.email AS account_email, u.so_dien_thoai AS account_phone,
                GREATEST(0, TIMESTAMPDIFF(MICROSECOND, UTC_TIMESTAMP(6), o.giu_den)) AS hold_remaining_us,
                CASE WHEN o.trang_thai = 'HELD' AND o.giu_den <= UTC_TIMESTAMP(6)
                    THEN 'EXPIRED' ELSE o.trang_thai END AS trang_thai,
                s.ma_phim, s.ma_phong, s.gio_bat_dau, s.gio_ket_thuc, s.dinh_dang,
                s.gia_ve, p.ten_phim, r.ten_phong
             FROM DON_DAT_VE o JOIN SUAT_CHIEU s USING (ma_suat)
             JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong)
             JOIN NGUOI_DUNG u USING (ma_nguoi_dung)
             WHERE o.ma_dat_ve = ? AND o.ma_nguoi_dung = CAST(? AS UNSIGNED)",
            [$code, $userId]
        )->fetch();
        return $booking === false ? null : $booking;
    }

    public function bookingDetails(string $bookingId): array
    {
        return $this->query(
            'SELECT d.ma_ghe, d.gia, d.trang_thai, g.hang_ghe, g.so_ghe, g.loai_ghe
             FROM CHI_TIET_GHE d JOIN GHE g USING (ma_ghe)
             WHERE d.ma_don = CAST(? AS UNSIGNED) ORDER BY g.hang_ghe, g.so_ghe',
            [$bookingId]
        )->fetchAll();
    }

    public function comboDetails(string $bookingId): array
    {
        return $this->query(
            'SELECT d.ma_combo, d.so_luong, d.gia, c.ten_combo, c.mo_ta, c.hinh_anh
             FROM CHI_TIET_COMBO d JOIN COMBO c USING (ma_combo)
             WHERE d.ma_don = CAST(? AS UNSIGNED) ORDER BY c.ten_combo, d.ma_combo',
            [$bookingId]
        )->fetchAll();
    }

    public function tickets(string $bookingId): array
    {
        return $this->query(
            'SELECT v.ma_ve, v.trang_thai, v.ngay_phat_hanh, v.ma_ghe,
                g.hang_ghe, g.so_ghe
             FROM VE_XEM_PHIM v JOIN GHE g USING (ma_ghe)
             WHERE v.ma_don = CAST(? AS UNSIGNED) ORDER BY g.hang_ghe, g.so_ghe',
            [$bookingId]
        )->fetchAll();
    }

    public function ownedTicket(string $code, string $ticket, string $userId): ?array
    {
        return $this->query(
            "SELECT v.ma_qr FROM VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don)
             WHERE o.ma_dat_ve = ? AND v.ma_ve = ? AND o.ma_nguoi_dung = CAST(? AS UNSIGNED)
                 AND o.trang_thai = 'CONFIRMED' AND v.trang_thai IN ('ISSUED', 'USED')",
            [$code, $ticket, $userId]
        )->fetch() ?: null;
    }
}
