<?php
declare(strict_types=1);

namespace VietCinema\Demo;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use Throwable;

const CLOCK = '2026-11-29 12:00:00.000000';

function timeAt(string $relative, string $from = CLOCK): string
{
    return (new DateTimeImmutable($from, new DateTimeZone('UTC')))->modify($relative)->format('Y-m-d H:i:s.u');
}

function code(int $id): string
{
    return strtoupper(str_pad(dechex($id), 32, '0', STR_PAD_LEFT));
}

function insert(PDO $db, string $table, array $row): void
{
    $columns = implode(', ', array_keys($row));
    $placeholders = implode(', ', array_fill(0, count($row), '?'));
    $db->prepare("INSERT INTO $table ($columns) VALUES ($placeholders)")->execute(array_values($row));
}

function seed(PDO $db, string $password, string $clock = CLOCK, bool $withCheckoutContact = true): array
{
    $counts = [
        'NGUOI_DUNG' => 12, 'THE_LOAI' => 8, 'PHIM' => 15, 'PHIM_THE_LOAI' => 15,
        'PHONG_CHIEU' => 3, 'GHE' => 180, 'SUAT_CHIEU' => 30, 'COMBO' => 6, 'MA_GIAM_GIA' => 5,
        'DON_DAT_VE' => 20, 'CHI_TIET_GHE' => 20, 'CHI_TIET_COMBO' => 10, 'THANH_TOAN' => 19,
        'VE_XEM_PHIM' => 13, 'DANH_GIA' => 10,
    ];
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'viet_cinema_test') {
        throw new RuntimeException('Seed requires the isolated migration database.');
    }
    $db->beginTransaction();
    try {
        foreach ($counts as $table => $count) {
            if ((int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) {
                throw new RuntimeException("Seed requires empty tables. $table contains rows.");
            }
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        for ($id = 1; $id <= 12; $id++) {
            insert($db, 'NGUOI_DUNG', [
                'ma_nguoi_dung' => $id, 'ho_ten' => "Tài khoản mẫu $id", 'email' => "demo$id@example.test",
                'mat_khau_ma_hoa' => $hash, 'vai_tro' => $id <= 2 ? 'ADMIN' : 'CUSTOMER', 'bi_khoa' => (int) ($id === 12),
            ]);
        }
        $genres = ['Hành động', 'Hài', 'Phiêu lưu', 'Tâm lý', 'Hoạt hình', 'Giả tưởng', 'Bí ẩn', 'Tài liệu'];
        foreach ($genres as $index => $name) {
            insert($db, 'THE_LOAI', ['ma_the_loai' => $index + 1, 'ten_the_loai' => $name]);
        }
        $titles = ['Sân ga cuối mùa', 'Bên kia triền đồi', 'Mùa mưa ở phố nhỏ', 'Chuyến tàu giấy',
            'Đêm đèn lồng', 'Rạp chiếu ven sông', 'Chìa khóa mùa hạ', 'Bản đồ mây', 'Người trồng sao',
            'Tiếng chuông xa', 'Gió qua hiên', 'Khu vườn bí mật', 'Nhịp cầu tre', 'Bên dưới mặt hồ', 'Dấu chân cát'];
        foreach ($titles as $index => $title) {
            $id = $index + 1;
            $release = substr(timeAt($id <= 5 ? '-59 days' : ($id <= 10 ? '-28 days' : '+3 days'), $clock), 0, 10);
            $end = substr(timeAt($id <= 5 ? '-3 days' : '+32 days', $clock), 0, 10);
            insert($db, 'PHIM', [
                'ma_phim' => $id, 'ten_phim' => $title, 'thoi_luong' => 100,
                'ngay_khoi_chieu' => $release, 'ngay_ket_thuc' => $end, 'trang_thai' => $id <= 5 ? 'ARCHIVED' : 'PUBLISHED',
            ]);
            insert($db, 'PHIM_THE_LOAI', ['ma_phim' => $id, 'ma_the_loai' => 1 + $index % 8]);
        }
        for ($room = 1; $room <= 3; $room++) {
            insert($db, 'PHONG_CHIEU', [
                'ma_phong' => $room, 'ten_phong' => "Phòng mẫu $room", 'so_hang' => 6, 'so_ghe_moi_hang' => 10,
            ]);
            for ($position = 0; $position < 60; $position++) {
                insert($db, 'GHE', [
                    'ma_ghe' => ($room - 1) * 60 + $position + 1, 'ma_phong' => $room,
                    'hang_ghe' => chr(65 + intdiv($position, 10)), 'so_ghe' => 1 + $position % 10,
                    'loai_ghe' => $position < 40 ? 'STANDARD' : 'VIP',
                ]);
            }
        }
        $shows = [];
        for ($id = 1; $id <= 30; $id++) {
            $past = $id <= 10;
            $day = $past ? -20 + $id : $id - 10;
            $start = timeAt("$day days", $clock);
            $show = [
                'ma_suat' => $id, 'ma_phim' => $past ? $id : ($id <= 20 ? 6 + ($id - 11) % 5 : 11 + ($id - 21) % 5),
                'ma_phong' => 1 + ($id - 1) % 3, 'gio_bat_dau' => $start, 'gio_ket_thuc' => timeAt('+100 minutes', $start),
                'dinh_dang' => '2D', 'gia_ve' => 10001, 'trang_thai' => $past ? 'CLOSED' : 'OPEN',
            ];
            insert($db, 'SUAT_CHIEU', $show);
            $shows[$id] = $show;
        }
        for ($id = 1; $id <= 6; $id++) {
            insert($db, 'COMBO', ['ma_combo' => $id, 'ten_combo' => "Bắp nước mẫu $id", 'gia' => $id * 1200]);
        }
        $discounts = [
            ['DEMOFIXED', 'FIXED', 1000, '+30 days', 10, 1],
            ['DEMOPERCENT', 'PERCENT', 50, '+30 days', 10, 1],
            ['DEMOEXPIRED', 'FIXED', 500, 'now', 10, 1],
            ['DEMOOFF', 'FIXED', 500, '+30 days', 10, 0],
            ['DEMOLAST', 'FIXED', 1000, '+30 days', 1, 1],
        ];
        foreach ($discounts as $index => [$name, $type, $amount, $until, $quota, $active]) {
            insert($db, 'MA_GIAM_GIA', [
                'ma_giam_gia' => $index + 1, 'ma_code' => $name, 'loai_giam' => $type, 'gia_tri_giam' => $amount,
                'han_su_dung' => timeAt($until, $clock), 'so_lan_toi_da' => $quota, 'hoat_dong' => $active,
            ]);
        }
        for ($id = 1; $id <= 20; $id++) {
            $show = $shows[$id];
            $room = $show['ma_phong'];
            $seat = ($room - 1) * 60 + 1;
            $customer = 3 + ($id - 1) % 9;
            $status = match ($id) {
                13, 14, 15 => 'HELD', 16, 17 => 'EXPIRED', 18, 19 => 'CANCELLED', 20 => 'REFUNDED',
                default => 'CONFIRMED',
            };
            $created = match (true) {
                $id <= 10 => timeAt('-1 day', $show['gio_bat_dau']),
                $status === 'HELD' => timeAt('-2 minutes', $clock),
                default => timeAt('-30 minutes', $clock),
            };
            $paid = $status === 'CONFIRMED' || $status === 'REFUNDED';
            $hasCombo = $id % 2 === 0;
            $discountId = in_array($id, [13, 16, 18, 20], true) ? 1 : ($id === 4 ? 2 : null);
            $discount = match ($discountId) { 1 => 1000, 2 => 5001, default => 0 };
            $total = 10001 - $discount + ($hasCombo ? 1200 : 0);
            $contact = $withCheckoutContact && $id === 2 ? [
                'nguoi_dat_ho_ten' => 'Khách đặt vé mẫu',
                'nguoi_dat_email' => 'booking-demo@example.test',
                'nguoi_dat_so_dien_thoai' => '0900000000',
                'nguoi_dat_ghi_chu' => 'Ghi chú mẫu.',
            ] : [];
            insert($db, 'DON_DAT_VE', [
                'ma_don' => $id, 'ma_nguoi_dung' => $customer, 'ma_suat' => $id, 'ma_giam_gia' => $discountId,
                'ma_dat_ve' => code($id), 'ngay_tao' => $created, 'giu_den' => timeAt('+10 minutes', $created),
                'tong_tien' => $total, 'tien_giam' => $discount, 'trang_thai' => $status,
            ] + $contact);
            insert($db, 'CHI_TIET_GHE', [
                'ma_don' => $id, 'ma_ghe' => $seat, 'ma_suat' => $id, 'gia' => 10001, 'ma_phong' => $room,
                'trang_thai' => match ($status) { 'HELD' => 'HELD', 'CONFIRMED' => 'SOLD', default => 'RELEASED' },
            ]);
            if ($hasCombo) {
                insert($db, 'CHI_TIET_COMBO', ['ma_don' => $id, 'ma_combo' => 1, 'so_luong' => 1, 'gia' => 1200]);
            }
            if ($id <= 2) {
                insert($db, 'THANH_TOAN', [
                    'ma_don' => $id, 'phuong_thuc' => 'MOCK', 'so_tien' => $total,
                    'trang_thai' => 'FAILED', 'cap_nhat_luc' => timeAt('+1 minute', $created),
                ]);
            }
            $accepted = timeAt('+2 minutes', $created);
            if ($paid || $status === 'HELD' || $id === 16) {
                $paymentStatus = match ($status) {
                    'CONFIRMED' => 'SUCCESS', 'REFUNDED' => 'REFUNDED', 'EXPIRED' => 'REVIEW_REQUIRED', default => 'PENDING',
                };
                insert($db, 'THANH_TOAN', [
                    'ma_don' => $id, 'phuong_thuc' => 'MOCK', 'so_tien' => $total, 'trang_thai' => $paymentStatus,
                    'ngay_thanh_toan' => $paid ? $accepted : null, 'so_tien_nhan' => $paid || $id === 16 ? $total : null,
                    'cap_nhat_luc' => in_array($id, [16, 20], true) ? $clock : $accepted,
                ]);
            }
            if ($paid) {
                $used = $id <= 10 && $id % 2 === 0;
                insert($db, 'VE_XEM_PHIM', [
                    'ma_ve' => code($id), 'ma_don' => $id, 'ma_ghe' => $seat,
                    'ma_qr' => hash('sha256', "viet-cinema-demo-ticket-$id", true), 'ngay_phat_hanh' => $accepted,
                    'trang_thai' => $status === 'REFUNDED' ? 'VOID' : ($used ? 'USED' : 'ISSUED'),
                    'ngay_su_dung' => $used ? $show['gio_bat_dau'] : null,
                ]);
            }
            if ($id <= 10) {
                insert($db, 'DANH_GIA', [
                    'ma_danh_gia' => $id, 'ma_nguoi_dung' => $customer, 'ma_phim' => $show['ma_phim'],
                    'so_sao' => 3 + $id % 3, 'binh_luan' => 'Đánh giá mẫu.', 'ngay_tao' => $clock,
                ]);
                $db->prepare('UPDATE DON_DAT_VE SET ma_danh_gia = ? WHERE ma_don = ?')->execute([$id, $id]);
            }
        }
        foreach ($counts as $table => $count) {
            if ((int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== $count) {
                throw new RuntimeException("Unexpected seed row count for $table.");
            }
        }
        $db->commit();
        return $counts;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}
