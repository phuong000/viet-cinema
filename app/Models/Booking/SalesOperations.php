<?php
declare(strict_types=1);

namespace App\Models\Booking;

use App\Core\Model;
use App\Services\Booking\PaymentMode;

final class SalesOperations extends Model
{
    public const ORDER_STATUSES = ['HELD', 'CONFIRMED', 'EXPIRED', 'CANCELLED', 'REFUNDED'];
    public const ORDER_STATUS = "CASE WHEN o.trang_thai = 'HELD' AND o.giu_den <= UTC_TIMESTAMP(6)
        THEN 'EXPIRED' ELSE o.trang_thai END";
    private const ORDER_FROM = ' FROM DON_DAT_VE o JOIN NGUOI_DUNG u USING (ma_nguoi_dung)
        JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong)';
    private const ORDER_FIELDS = "o.ma_don, o.ma_dat_ve, o.ma_nguoi_dung, u.ho_ten, o.nguoi_dat_ho_ten, p.ten_phim, r.ten_phong,
        s.gio_bat_dau, s.gio_ket_thuc, o.tong_tien, o.tien_giam, o.ngay_tao,
        " . self::ORDER_STATUS . ' AS trang_thai';
    private const TICKET_FROM = ' FROM VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don)
        JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim)
        JOIN PHONG_CHIEU r USING (ma_phong) JOIN GHE g ON g.ma_ghe = v.ma_ghe';
    private const TICKET_FIELDS = 'v.ma_ve, v.trang_thai, v.ngay_phat_hanh, v.ngay_su_dung, o.ma_dat_ve,
        o.trang_thai AS order_status, p.ten_phim, r.ten_phong, s.gio_bat_dau, s.gio_ket_thuc, g.hang_ghe, g.so_ghe';

    public function orders(string $search, int $page, string $status = ''): array
    {
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $offset = 25 * ($page - 1);
        $condition = " WHERE (CONVERT(o.ma_dat_ve USING utf8mb4) COLLATE utf8mb4_0900_bin LIKE ? ESCAPE '!'
            OR u.ho_ten LIKE ? ESCAPE '!' OR o.nguoi_dat_ho_ten LIKE ? ESCAPE '!' OR p.ten_phim LIKE ? ESCAPE '!')";
        $binds = [$term, $term, $term, $term];
        if ($status !== '') {
            $condition .= ' AND (' . self::ORDER_STATUS . ') = ?';
            $binds[] = $status;
        }
        return $this->query('SELECT ' . self::ORDER_FIELDS .
            ", (SELECT GROUP_CONCAT(CONCAT(g.hang_ghe, g.so_ghe) ORDER BY g.hang_ghe, g.so_ghe SEPARATOR ', ')
                FROM CHI_TIET_GHE d JOIN GHE g USING (ma_ghe) WHERE d.ma_don = o.ma_don) AS seat_labels"
            . self::ORDER_FROM . $condition . " ORDER BY o.ma_don DESC LIMIT 26 OFFSET $offset", $binds)->fetchAll();
    }

    public function order(string $code): ?array
    {
        return $this->query('SELECT ' . self::ORDER_FIELDS . ', o.nguoi_dat_email, o.nguoi_dat_so_dien_thoai,
            o.nguoi_dat_ghi_chu, s.ma_suat, m.ma_code AS discount_code' . self::ORDER_FROM
            . ' LEFT JOIN MA_GIAM_GIA m ON m.ma_giam_gia = o.ma_giam_gia WHERE o.ma_dat_ve = ?', [$code])->fetch() ?: null;
    }

    public function payment(string $id): ?array
    {
        $audit = PaymentMode::schemaReady();
        $auditFields = $audit ? 't.tao_luc, t.bao_chuyen_khoan_luc, t.ma_giao_dich_ngan_hang, t.nguoi_xac_nhan,
                t.doi_soat_luc, t.ghi_chu_doi_soat, t.ly_do_doi_soat, reviewer.ho_ten AS reviewer_name'
            : 'NULL AS tao_luc, NULL AS bao_chuyen_khoan_luc, NULL AS ma_giao_dich_ngan_hang, NULL AS nguoi_xac_nhan,
                NULL AS doi_soat_luc, NULL AS ghi_chu_doi_soat, NULL AS ly_do_doi_soat, NULL AS reviewer_name';
        $join = $audit ? ' LEFT JOIN NGUOI_DUNG reviewer ON reviewer.ma_nguoi_dung = t.nguoi_xac_nhan' : '';
        return $this->query('SELECT t.ma_thanh_toan, o.ma_dat_ve, t.phuong_thuc, t.trang_thai,
            t.so_tien, t.so_tien_nhan, t.ngay_thanh_toan, t.cap_nhat_luc, p.ten_phim,
            COALESCE(o.nguoi_dat_ho_ten, u.ho_ten) AS customer, ' . self::ORDER_STATUS . ' AS order_status, ' . $auditFields . '
            FROM THANH_TOAN t JOIN DON_DAT_VE o USING (ma_don)
            JOIN NGUOI_DUNG u ON u.ma_nguoi_dung = o.ma_nguoi_dung
            JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim)' . $join
            . ' WHERE t.ma_thanh_toan = CAST(? AS UNSIGNED)', [$id])->fetch() ?: null;
    }

    public function manualForOrder(string $id): ?array
    {
        if (!PaymentMode::schemaReady()) {
            return null;
        }
        return $this->query("SELECT ma_thanh_toan, phuong_thuc, so_tien, trang_thai, phien_cau_hinh, bao_chuyen_khoan_luc
            FROM THANH_TOAN WHERE ma_don = CAST(? AS UNSIGNED) AND phuong_thuc IN ('BANK_QR', 'CASH')", [$id])->fetch() ?: null;
    }

    public function ticketCodeForQr(string $token): ?string
    {
        $code = $this->query('SELECT ma_ve FROM VE_XEM_PHIM WHERE ma_qr = ?', [$token])->fetchColumn();
        return is_string($code) ? $code : null;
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
        $methods = self::revenueMethods();
        return $this->query(
            "SELECT (SELECT COUNT(*) FROM DON_DAT_VE) AS orders,
                (SELECT COUNT(*) FROM VE_XEM_PHIM WHERE trang_thai IN ('ISSUED', 'USED')) AS tickets,
                (SELECT COALESCE(SUM(so_tien_nhan), 0) FROM THANH_TOAN WHERE trang_thai = 'SUCCESS' AND phuong_thuc $methods) AS revenue,
                (SELECT COALESCE(SUM(so_tien_nhan), 0) FROM THANH_TOAN WHERE trang_thai = 'SUCCESS'
                    AND phuong_thuc $methods AND ngay_thanh_toan >= TIMESTAMP(DATE(UTC_TIMESTAMP(6) + INTERVAL 7 HOUR)) - INTERVAL 7 HOUR) AS today"
        )->fetch();
    }

    public function dailyRevenue(int $days = 14): array
    {
        [$first, $until, $bounds] = $this->dashboardWindow($days);
        $methods = self::revenueMethods();
        $rows = $this->query(
            "SELECT DATE(t.ngay_thanh_toan + INTERVAL 7 HOUR) AS day, SUM(t.so_tien_nhan) AS revenue,
                SUM(COALESCE((SELECT SUM(c.gia * c.so_luong) FROM CHI_TIET_COMBO c WHERE c.ma_don = t.ma_don), 0)) AS combo
             FROM THANH_TOAN t WHERE t.trang_thai = 'SUCCESS' AND t.phuong_thuc $methods
                AND t.ngay_thanh_toan >= ? AND t.ngay_thanh_toan < ?
             GROUP BY day ORDER BY day",
            $bounds
        )->fetchAll();
        $revenue = array_column($rows, null, 'day');
        $daily = [];
        foreach (new \DatePeriod($first, new \DateInterval('P1D'), $until) as $day) {
            $key = $day->format('Y-m-d');
            $daily[$key] = ['revenue' => (int) ($revenue[$key]['revenue'] ?? 0), 'combo' => (int) ($revenue[$key]['combo'] ?? 0)];
        }
        return $daily;
    }

    private static function revenueMethods(): string
    {
        return PaymentMode::reportsManualRevenue() ? "IN ('BANK_QR', 'CASH')" : "IN ('MOCK', 'INTERNAL')";
    }

    public function topMovies(int $days): array
    {
        [, , $bounds] = $this->dashboardWindow($days);
        return $this->query(
            "SELECT p.ma_phim, p.ten_phim, p.poster, COUNT(*) AS tickets
             FROM VE_XEM_PHIM v JOIN DON_DAT_VE d USING (ma_don)
             JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim)
             WHERE d.trang_thai = 'CONFIRMED' AND v.trang_thai IN ('ISSUED', 'USED')
                AND v.ngay_phat_hanh >= ? AND v.ngay_phat_hanh < ?
             GROUP BY p.ma_phim ORDER BY tickets DESC, p.ma_phim LIMIT 4",
            $bounds
        )->fetchAll();
    }

    private function dashboardWindow(int $days): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Ho_Chi_Minh'));
        $first = $today->modify('-' . ($days - 1) . ' days');
        $until = $today->modify('+1 day');
        $utc = new \DateTimeZone('UTC');
        return [$first, $until, [$first->setTimezone($utc)->format('Y-m-d H:i:s'),
            $until->setTimezone($utc)->format('Y-m-d H:i:s')]];
    }
}
