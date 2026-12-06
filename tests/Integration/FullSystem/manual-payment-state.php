<?php
declare(strict_types=1);

use App\Core\Database;
use App\Models\Booking\SalesOperations;

require dirname(__DIR__, 3) . '/bootstrap.php';
require dirname(__DIR__) . '/Database/run.php';

$port = getenv('VC_TEST_PORT');
check(is_string($port) && ctype_digit($port) && $port !== '3306'
    && getenv('DB_DSN') === "mysql:host=127.0.0.1;port=$port;dbname=viet_cinema_test;charset=utf8mb4"
    && getenv('DB_USERNAME') === 'vc_app' && getenv('APP_ENV') === 'test'
    && getenv('VC_PAYMENT_MODE') === 'manual-test', 'Expected the isolated manual payment fixture.');
$db = Database::connection();
verifyInstance($db, 'viet_cinema_test');
configureSession($db);
[$script, $mode, $code] = $argv;

if ($mode === 'qr') {
    $payload = $code === 'replacement' ? 'VIET-CINEMA-TEST-REPLACEMENT' : 'VIET-CINEMA-TEST-ONLY';
    $qr = (new Endroid\QrCode\Writer\PngWriter())->write(Endroid\QrCode\QrCode::create($payload)->setSize(220));
    echo base64_encode($qr->getString());
    exit;
}
if ($mode === 'revenue') {
    echo json_encode((new SalesOperations())->metrics()['today'], JSON_THROW_ON_ERROR);
    exit;
}

check(preg_match('/\A[A-F0-9]{32}\z/D', $code) === 1, 'Expected an isolated fixture order code.');
if ($mode === 'expire') {
    query($db, "UPDATE DON_DAT_VE SET ngay_tao = UTC_TIMESTAMP(6) - INTERVAL 20 MINUTE,
        giu_den = UTC_TIMESTAMP(6) - INTERVAL 10 MINUTE WHERE ma_dat_ve = ? AND trang_thai = 'HELD'", [$code]);
    exit;
}
check($mode === 'state', 'Unknown fixture operation.');
$order = query($db, 'SELECT ma_don, trang_thai, tong_tien FROM DON_DAT_VE WHERE ma_dat_ve = ?', [$code])->fetch();
check(is_array($order), 'Missing fixture order.');
$id = [$order['ma_don']];
$order['seats'] = query($db, 'SELECT ma_ghe, trang_thai FROM CHI_TIET_GHE WHERE ma_don = ? ORDER BY ma_ghe', $id)->fetchAll();
$order['payment'] = query($db, 'SELECT ma_thanh_toan, phuong_thuc, so_tien, so_tien_nhan, trang_thai, bao_chuyen_khoan_luc,
    nguoi_xac_nhan, doi_soat_luc, ngay_thanh_toan, ma_giao_dich_ngan_hang, ly_do_doi_soat,
    ghi_chu_doi_soat FROM THANH_TOAN WHERE ma_don = ?', $id)->fetch() ?: null;
$order['tickets'] = query($db, 'SELECT ma_ve, HEX(ma_qr) AS qr FROM VE_XEM_PHIM WHERE ma_don = ? ORDER BY ma_ve', $id)->fetchAll();
echo json_encode($order, JSON_THROW_ON_ERROR);
