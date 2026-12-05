<?php
declare(strict_types=1);

use App\Core\Database;
use App\Helpers\UnsignedId;
use App\Services\Booking\BookingService;

require dirname(__DIR__, 3) . '/bootstrap.php';
require dirname(__DIR__) . '/Database/run.php';

$port = getenv('VC_TEST_PORT');
check(is_string($port) && ctype_digit($port) && $port !== '3306'
    && getenv('DB_DSN') === "mysql:host=127.0.0.1;port=$port;dbname=viet_cinema_test;charset=utf8mb4"
    && getenv('DB_USERNAME') === 'vc_app' && getenv('APP_ENV') === 'local', 'Expected isolated full system test.');
$db = Database::connection();
verifyInstance($db, 'viet_cinema_test');
configureSession($db);
[, $mode, $key] = $argv;

switch ($mode) {
    case 'snapshot':
        $order = query($db, 'SELECT ma_don, ma_suat, ma_dat_ve, tong_tien, tien_giam, trang_thai,
            nguoi_dat_ho_ten, nguoi_dat_email, nguoi_dat_so_dien_thoai, nguoi_dat_ghi_chu
            FROM DON_DAT_VE WHERE ma_dat_ve = ?', [$key])->fetch();
        check(is_array($order), 'Expected isolated order fixture.');
        $id = [(string) $order['ma_don']];
        $order['seats'] = query($db, 'SELECT ma_ghe, gia, trang_thai FROM CHI_TIET_GHE WHERE ma_don = ?', $id)->fetchAll();
        $order['combos'] = query($db, 'SELECT ma_combo, gia, so_luong FROM CHI_TIET_COMBO WHERE ma_don = ?', $id)->fetchAll();
        $order['payments'] = query($db, 'SELECT trang_thai, so_tien FROM THANH_TOAN WHERE ma_don = ? ORDER BY ma_thanh_toan', $id)->fetchAll();
        $tickets = query($db, 'SELECT ma_ve, ma_qr, trang_thai FROM VE_XEM_PHIM WHERE ma_don = ?', $id)->fetchAll();
        foreach ($tickets as &$ticket) {
            $ticket['ma_qr'] = 'VC:' . rtrim(strtr(base64_encode($ticket['ma_qr']), '+/', '-_'), '=');
        }
        unset($ticket);
        $order['tickets'] = $tickets;
        $order['reviews'] = (int) value($db, 'SELECT COUNT(*) FROM DON_DAT_VE WHERE ma_don = ? AND ma_danh_gia IS NOT NULL', $id);
        echo json_encode($order, JSON_THROW_ON_ERROR);
        break;
    case 'account':
        $profile = query($db, 'SELECT ho_ten, email, so_dien_thoai FROM NGUOI_DUNG WHERE email = ?', [$key])->fetch();
        check(is_array($profile), 'Expected isolated account fixture.');
        echo json_encode($profile, JSON_THROW_ON_ERROR);
        break;
    case 'change-profile':
        check(str_starts_with($key, 'full-system-') && str_ends_with($key, '@example.test'), 'Expected test account.');
        query($db, 'UPDATE NGUOI_DUNG SET ho_ten = ?, so_dien_thoai = ? WHERE email = ?',
            ['Tên tài khoản sau cập nhật', '0988888888', $key]);
        break;
    case 'invalid-combo-image':
        query($db, 'UPDATE COMBO SET hinh_anh = ? WHERE ma_combo = 2', ['http://legacy-images.example.test/combo.webp']);
        break;
    case 'obsidian-today':
        $start = gmdate('Y-m-d', time() + 7 * 3600) . ' 00:00:00';
        $period = "t.trang_thai = 'SUCCESS' AND t.ngay_thanh_toan >= CAST(? AS DATETIME) - INTERVAL 7 HOUR
            AND t.ngay_thanh_toan < CAST(? AS DATETIME) + INTERVAL 17 HOUR";
        $amount = value($db, "SELECT COALESCE(SUM(t.so_tien_nhan), 0) FROM THANH_TOAN t WHERE $period", [$start, $start]);
        $combo = value($db, "SELECT COALESCE(SUM(c.gia * c.so_luong), 0)
            FROM THANH_TOAN t JOIN CHI_TIET_COMBO c USING (ma_don) WHERE $period", [$start, $start]);
        echo json_encode([(int) $amount, (int) $combo], JSON_THROW_ON_ERROR);
        break;
    case 'customer-end-film':
        check(UnsignedId::valid($key), 'Expected isolated movie ID.');
        query($db, 'UPDATE PHIM SET ngay_ket_thuc = DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR) - INTERVAL 1 DAY WHERE ma_phim = CAST(? AS UNSIGNED)', [$key]);
        break;
    case 'past':
        check(UnsignedId::valid($key), 'Expected isolated showtime ID.');
        query($db, "UPDATE SUAT_CHIEU SET gio_bat_dau = UTC_TIMESTAMP(6) - INTERVAL 2 HOUR,
            gio_ket_thuc = UTC_TIMESTAMP(6) - INTERVAL 1 HOUR, trang_thai = 'CLOSED' WHERE ma_suat = ?", [$key]);
        break;
    case 'age':
        query($db, "UPDATE DON_DAT_VE SET ngay_tao = UTC_TIMESTAMP(6) - INTERVAL 20 MINUTE,
            giu_den = UTC_TIMESTAMP(6) - INTERVAL 10 MINUTE WHERE ma_dat_ve = ? AND trang_thai = 'HELD'", [$key]);
        break;
    case 'sweep':
        echo json_encode((new BookingService())->releaseExpired(), JSON_THROW_ON_ERROR);
        break;
    case 'lock':
    case 'lock-maintenance':
    case 'lock-coupon':
        check(UnsignedId::valid($key), 'Expected isolated fixture ID.');
        $db->beginTransaction();
        match ($mode) {
            'lock-maintenance' => query($db,
                "UPDATE PHONG_CHIEU SET trang_thai = 'MAINTENANCE' WHERE ma_phong = ?", [$key]),
            'lock-coupon' => query($db, 'SELECT ma_giam_gia FROM MA_GIAM_GIA WHERE ma_giam_gia = ? FOR UPDATE', [$key]),
            default => query($db, 'SELECT ma_phong FROM PHONG_CHIEU WHERE ma_phong = ? FOR UPDATE', [$key]),
        };
        echo "ready\n";
        fflush(STDOUT);
        $finish = fgets(STDIN);
        if ($mode === 'lock-maintenance' && $finish !== false) {
            $db->commit();
        } else {
            $db->rollBack();
        }
        break;
    default:
        throw new RuntimeException('Unknown fixture action.');
}
