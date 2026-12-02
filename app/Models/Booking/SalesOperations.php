<?php
declare(strict_types=1);

namespace App\Models\Booking;

use App\Core\Model;

final class SalesOperations extends Model
{
    private const ORDER_FROM = ' FROM DON_DAT_VE o JOIN NGUOI_DUNG u USING (ma_nguoi_dung)
        JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong)';
    private const ORDER_FIELDS = "o.ma_don, o.ma_dat_ve, o.ma_nguoi_dung, u.ho_ten, o.nguoi_dat_ho_ten, p.ten_phim, r.ten_phong,
        s.gio_bat_dau, s.gio_ket_thuc, o.tong_tien, o.tien_giam, o.ngay_tao,
        CASE WHEN o.trang_thai = 'HELD' AND o.giu_den <= UTC_TIMESTAMP(6) THEN 'EXPIRED' ELSE o.trang_thai END AS trang_thai";
    private const TICKET_FROM = ' FROM VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don)
        JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim)
        JOIN PHONG_CHIEU r USING (ma_phong) JOIN GHE g ON g.ma_ghe = v.ma_ghe';
    private const TICKET_FIELDS = 'v.ma_ve, v.trang_thai, v.ngay_phat_hanh, v.ngay_su_dung, o.ma_dat_ve,
        o.trang_thai AS order_status, p.ten_phim, r.ten_phong, s.gio_bat_dau, s.gio_ket_thuc, g.hang_ghe, g.so_ghe';

    public function orders(string $search, int $page): array
    {
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $offset = 25 * ($page - 1);
        return $this->query('SELECT ' . self::ORDER_FIELDS . self::ORDER_FROM .
            " WHERE CONVERT(o.ma_dat_ve USING utf8mb4) COLLATE utf8mb4_0900_bin LIKE ? ESCAPE '!'
                OR u.ho_ten LIKE ? ESCAPE '!'
                OR o.nguoi_dat_ho_ten LIKE ? ESCAPE '!' OR p.ten_phim LIKE ? ESCAPE '!'
              ORDER BY o.ma_don DESC LIMIT 26 OFFSET $offset", [$term, $term, $term, $term])->fetchAll();
    }

    public function order(string $code): ?array
    {
        return $this->query('SELECT ' . self::ORDER_FIELDS . ', o.nguoi_dat_email, o.nguoi_dat_so_dien_thoai,
            o.nguoi_dat_ghi_chu' . self::ORDER_FROM . ' WHERE o.ma_dat_ve = ?', [$code])->fetch() ?: null;
    }

    public function payments(string $search, int $page): array
    {
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $offset = 25 * ($page - 1);
        return $this->query(
            "SELECT t.ma_thanh_toan, o.ma_dat_ve, t.phuong_thuc, t.trang_thai, t.so_tien, t.so_tien_nhan, t.cap_nhat_luc
             FROM THANH_TOAN t JOIN DON_DAT_VE o USING (ma_don)
             WHERE o.ma_dat_ve LIKE ? ESCAPE '!' OR t.trang_thai LIKE ? ESCAPE '!'
             ORDER BY t.ma_thanh_toan DESC LIMIT 26 OFFSET $offset", [$term, $term]
        )->fetchAll();
    }

    public function tickets(string $search, int $page): array
    {
        if (preg_match('/\AVC:([A-Za-z0-9_-]{43})\z/D', $search, $parts) === 1) {
            $binary = base64_decode(strtr($parts[1], '-_', '+/'), true);
            return $this->query('SELECT ' . self::TICKET_FIELDS . self::TICKET_FROM . ' WHERE v.ma_qr = ?', [$binary])->fetchAll();
        }
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $offset = 25 * ($page - 1);
        return $this->query('SELECT ' . self::TICKET_FIELDS . self::TICKET_FROM .
            " WHERE v.ma_ve LIKE ? ESCAPE '!' OR o.ma_dat_ve LIKE ? ESCAPE '!'
              ORDER BY v.ngay_phat_hanh DESC, v.ma_ve DESC LIMIT 26 OFFSET $offset", [$term, $term])->fetchAll();
    }

    public function ticket(string $code): ?array
    {
        return $this->query('SELECT ' . self::TICKET_FIELDS . self::TICKET_FROM . ' WHERE v.ma_ve = ?', [$code])->fetch() ?: null;
    }

    public function ticketQrToken(string $code): ?string
    {
        $token = $this->query("SELECT v.ma_qr FROM VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don)
            WHERE v.ma_ve = ? AND o.trang_thai = 'CONFIRMED' AND v.trang_thai IN ('ISSUED', 'USED')",
            [$code])->fetchColumn();
        return is_string($token) ? $token : null;
    }

    public function useTicket(string $code): bool
    {
        return $this->query(
            "UPDATE VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don)
             JOIN SUAT_CHIEU s USING (ma_suat) JOIN CHI_TIET_GHE d ON d.ma_don = v.ma_don AND d.ma_ghe = v.ma_ghe
             SET v.trang_thai = 'USED', v.ngay_su_dung = UTC_TIMESTAMP(6)
             WHERE v.ma_ve = ? AND v.trang_thai = 'ISSUED' AND o.trang_thai = 'CONFIRMED'
                AND d.trang_thai = 'SOLD' AND s.trang_thai <> 'CANCELLED' AND s.gio_ket_thuc > UTC_TIMESTAMP(6)
                AND v.ngay_phat_hanh <= UTC_TIMESTAMP(6)",
            [$code]
        )->rowCount() === 1;
    }

    public function metrics(): array
    {
        return $this->query(
            "SELECT (SELECT COUNT(*) FROM DON_DAT_VE) AS orders,
                (SELECT COUNT(*) FROM VE_XEM_PHIM WHERE trang_thai IN ('ISSUED', 'USED')) AS tickets,
                (SELECT COALESCE(SUM(so_tien_nhan), 0) FROM THANH_TOAN WHERE trang_thai = 'SUCCESS') AS revenue,
                (SELECT COALESCE(SUM(so_tien_nhan), 0) FROM THANH_TOAN WHERE trang_thai = 'SUCCESS'
                    AND ngay_thanh_toan >= TIMESTAMP(DATE(UTC_TIMESTAMP(6) + INTERVAL 7 HOUR)) - INTERVAL 7 HOUR) AS today"
        )->fetch();
    }

    public function dailyRevenue(): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Ho_Chi_Minh'));
        $first = $today->modify('-13 days');
        $until = $today->modify('+1 day');
        $utc = new \DateTimeZone('UTC');
        $rows = $this->query(
            "SELECT DATE(ngay_thanh_toan + INTERVAL 7 HOUR) AS day, SUM(so_tien_nhan) AS revenue
             FROM THANH_TOAN WHERE trang_thai = 'SUCCESS' AND ngay_thanh_toan >= ? AND ngay_thanh_toan < ?
             GROUP BY day ORDER BY day",
            [$first->setTimezone($utc)->format('Y-m-d H:i:s'), $until->setTimezone($utc)->format('Y-m-d H:i:s')]
        )->fetchAll();
        $revenue = array_column($rows, 'revenue', 'day');
        $daily = [];
        foreach (new \DatePeriod($first, new \DateInterval('P1D'), $until) as $day) {
            $key = $day->format('Y-m-d');
            $daily[$key] = (int) ($revenue[$key] ?? 0);
        }
        return $daily;
    }
}
