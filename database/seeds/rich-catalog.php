<?php
declare(strict_types=1);

namespace VietCinema\RichCatalog;

use App\Services\Booking\BookingService;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;
use function VietCinema\PremiumDemo\add;
use function VietCinema\PremiumDemo\utc;

require_once __DIR__ . '/rich-plan.php';
require_once __DIR__ . '/premium-demo.php';

function totals(PDO $db): array
{
    $counts = [];
    foreach (TABLES as $table) {
        $counts[$table] = (int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
    return $counts;
}

function seed(PDO $db, string $password, int $port): array
{
    $server = $db->query('SELECT DATABASE() AS name, @@port AS port, @@bind_address AS ip, @@foreign_key_checks AS fk')->fetch();
    if ($port < 1024 || $port === 3306 || (int) $server['port'] !== $port || $server['ip'] !== '127.0.0.1'
        || $server['name'] !== 'viet_cinema_rich_demo' || (int) $server['fk'] !== 1) {
        throw new RuntimeException('Rich Catalog requires its dedicated schema on an isolated loopback server.');
    }
    if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new RuntimeException('Provide a demo password of 12 to 72 bytes.');
    }
    if ((int) $db->query("SELECT GET_LOCK('viet_cinema_rich_demo_seed', 0)")->fetchColumn() !== 1) {
        throw new RuntimeException('Rich Catalog seed is already running.');
    }
    try {
        $counts = totals($db);
        $markers = array_column($db->query("SELECT ten_phim, poster FROM phim WHERE poster REGEXP '^rich-[0-9]{3}$'")->fetchAll(), 'ten_phim', 'poster');
        $expected = array_column(content(), 'name', 'ref');
        if (count($markers) === count($expected) && $markers == $expected && $counts['ghe'] >= 1198
            && $counts['don_dat_ve'] >= 1500 && $counts['danh_gia'] >= 1200) {
            return ['result' => 'already_installed', 'counts' => $counts];
        }
        if (array_sum($counts) > 0) {
            throw new RuntimeException('A partial or different dataset was detected. This seed leaves it intact.');
        }

        $now = clock();
        $plan = buildPlan($now);
        $db->beginTransaction();
        $accounts = accounts($db, $password);
        $rooms = rooms($db);
        $movies = movies($db, $plan['films']);
        [$combos, $discounts] = offers($db, $now);
        $past = shows($db, $plan['historical'], $movies, $rooms, 'CLOSED');
        $future = shows($db, $plan['future'], $movies, $rooms, 'OPEN');
        $service = new BookingService();
        $filmAudience = [];
        $orderIndex = 0;
        foreach ($past as $show) {
            $film = $show['film'];
            for ($seatGroup = 0; $seatGroup < $show['reviews']; $seatGroup++) {
                $reviewIndex = $filmAudience[$film] ?? 0;
                $filmAudience[$film] = $reviewIndex + 1;
                $account = $accounts[($film * 11 + $reviewIndex) % count($accounts)];
                $created = $show['start']->modify('-' . (70 + $orderIndex % 21) . ' minutes');
                $code = order($db, $account, $show, $seatGroup * 3, $orderIndex % 40 < 3 ? 3 : 2, $created, 'CONFIRMED',
                    $orderIndex % 3 === 0 ? $combos[$orderIndex % count($combos)] : null, null, $orderIndex % 4 === 0 ? 'ISSUED' : 'USED');
                [$rating, $comment] = opinion($movies[$film]['name'], $reviewIndex, $film);
                $service->review((string) $account['id'], $code, ['so_sao' => $rating, 'binh_luan' => $comment], $db);
                $orderIndex++;
            }
        }

        $saleSamples = array_slice($future, 0, 75);
        $cursor = array_fill(0, count($saleSamples), 0);
        for ($i = 0; $i < FUTURE_ORDERS; $i++) {
            $sample = $i % count($saleSamples);
            $show = $saleSamples[$sample];
            $position = ($i * 37) % FUTURE_ORDERS;
            $status = match (true) {
                $position < 250 => 'CONFIRMED', $position < 255 => 'REFUNDED', $position < 275 => 'HELD',
                $position < 290 => 'EXPIRED', default => 'CANCELLED',
            };
            $minutesAgo = match ($status) {
                'HELD' => 2 + $i % 4,
                'EXPIRED' => 21 + $i % 50,
                'CANCELLED' => 6 + $i % 50,
                default => 8 + $i % 45,
            };
            $created = $now->modify("-$minutesAgo minutes");
            $account = $accounts[($i * 7) % count($accounts)];
            $combo = $i % 2 === 0 ? $combos[$i % count($combos)] : null;
            $discount = $status === 'CONFIRMED' && $i % 4 === 0 ? $discounts[intdiv($i, 4) % 10] : null;
            order($db, $account, $show, $cursor[$sample], 2, $created, $status, $combo, $discount);
            $cursor[$sample] += 2;
        }

        $result = verify($db, $plan);
        $db->commit();
        return ['result' => 'installed', 'counts' => totals($db)] + $result;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    } finally {
        $db->query("SELECT RELEASE_LOCK('viet_cinema_rich_demo_seed')");
    }
}

function accounts(PDO $db, string $password): array
{
    $create = static function (array $account, string $role) use ($db, $password): array {
        return $account + ['id' => add($db, 'NGUOI_DUNG', $account + [
            'mat_khau_ma_hoa' => password_hash($password, PASSWORD_DEFAULT), 'vai_tro' => $role,
        ])];
    };
    $create(['ho_ten' => 'Quản trị Rich Catalog', 'email' => 'rich-admin@example.test', 'so_dien_thoai' => '0908000000'], 'ADMIN');
    $accounts = [];
    $names = ['Bình Lam', 'Hạ Trúc', 'Gia Nhiên', 'Khánh Vũ', 'Lâm Thư', 'Mai Mộc', 'Minh Thủy', 'Ngọc Đăng',
        'Phương Liên', 'Quang Viễn', 'Thanh Nhạn', 'Uyên Phong', 'Vân Đình', 'Xuân Thảo', 'Yến Kha', 'An Hải'];
    for ($i = 1; $i <= 200; $i++) {
        $accounts[] = $create(['ho_ten' => $names[($i - 1) % count($names)] . ' (mẫu ' . $i . ')',
            'email' => sprintf('rich-guest-%03d@example.test', $i), 'so_dien_thoai' => sprintf('0908%06d', $i)], 'CUSTOMER');
    }
    return $accounts;
}

function rooms(PDO $db): array
{
    $rooms = [];
    foreach (ROOMS as [$name, $rows, $columns]) {
        $room = add($db, 'PHONG_CHIEU', ['ten_phong' => "Phòng $name", 'so_hang' => $rows, 'so_ghe_moi_hang' => $columns,
            'trang_thai' => 'ACTIVE']);
        $seats = [];
        for ($row = 0; $row < $rows; $row++) {
            for ($column = 1; $column <= $columns; $column++) {
                $vip = $row >= intdiv($rows, 2) && $row < $rows - 1 && $column > 2 && $column <= $columns - 2;
                $seats[] = add($db, 'GHE', ['ma_phong' => $room, 'hang_ghe' => chr(65 + $row), 'so_ghe' => $column,
                    'loai_ghe' => $vip ? 'VIP' : 'STANDARD']);
            }
        }
        $rooms[] = ['id' => $room, 'seats' => $seats];
    }
    return $rooms;
}

function movies(PDO $db, array $source): array
{
    $genres = [];
    $directors = ['An Bách', 'Lam Duy', 'Hà Linh Chi', 'Đào Mộc', 'Viễn Phi', 'Trịnh Hải Yên', 'Võ Thiên Lý',
        'Uyên Thảo', 'Tâm Song', 'Vũ Thiên', 'Yên Quang', 'Dạ Giang', 'Bùi Kha', 'Mai Nghi', 'Lưu Hoàng', 'Sơn Vân'];
    $actors = ['Linh Hạ', 'Thiên Lam', 'Thuần Khê', 'Tô Hạc', 'Hạ Nam', 'Viên Đăng', 'Bảo Sương', 'Trí Quan',
        'Hương Nghi', 'Diệp Lan', 'Hồng Lĩnh', 'Triều Giang', 'Tịnh Phi', 'Lâm Kha', 'Yến Thạch', 'Bình Minh'];
    foreach ($source as $i => &$movie) {
        $genre = $movie['genre'];
        $genres[$genre] ??= add($db, 'THE_LOAI', ['ten_the_loai' => $genre]);
        $movie['id'] = add($db, 'PHIM', ['ten_phim' => $movie['name'], 'mo_ta' => $movie['synopsis'], 'poster' => $movie['ref'],
            'dao_dien' => $directors[($i * 7 + $movie['genre_index']) % count($directors)],
            'dien_vien' => $actors[$i % count($actors)] . ', ' . $actors[($i + 5 + $movie['genre_index'] % 4) % count($actors)],
            'thoi_luong' => $movie['duration'], 'gioi_han_tuoi' => $movie['age'], 'ngay_khoi_chieu' => $movie['release'],
            'ngay_ket_thuc' => $movie['end'], 'trang_thai' => 'PUBLISHED']);
        add($db, 'PHIM_THE_LOAI', ['ma_phim' => $movie['id'], 'ma_the_loai' => $genres[$genre]]);
    }
    unset($movie);
    return $source;
}

function offers(PDO $db, DateTimeImmutable $now): array
{
    $combos = [];
    foreach (COMBOS as $index => [$name, $price, $description]) {
        $image = sprintf('/assets/images/rich/combos/%02d.webp', $index + 1);
        $combos[] = ['price' => $price, 'id' => add($db, 'COMBO', [
            'ten_combo' => $name, 'gia' => $price, 'mo_ta' => $description,
            'hinh_anh' => is_file(dirname(__DIR__, 2) . '/public' . $image) ? $image : null, 'hoat_dong' => $index === 19 ? 0 : 1,
        ])];
    }
    $codes = ['RICHBAO', 'RICHDATVE', 'RICHXEMON', 'RICHNAM', 'RICHNHOM', 'RICHTHU', 'RICHHE', 'RICHVANG', 'RICHCHIEU',
        'RICHPHIM', 'RICHCUOITUAN', 'RICHTOITHU', 'RICHDON', 'RICHRAP', 'RICHCANH'];
    $discounts = [];
    foreach ($codes as $index => $code) {
        $type = $index % 2 === 0 ? 'FIXED' : 'PERCENT';
        $amount = $type === 'FIXED' ? 11000 + $index * 1000 : 5 + $index;
        $end = $now->modify($index === 13 ? '-1 day' : '+' . ($index + 3) . ' days');
        $discounts[] = compact('type', 'amount') + ['id' => add($db, 'MA_GIAM_GIA', [
            'ma_code' => $code, 'loai_giam' => $type, 'gia_tri_giam' => $amount,
            'han_su_dung' => utc($end), 'so_lan_toi_da' => 60, 'hoat_dong' => (int) ($index !== 14),
        ])];
    }
    return [$combos, $discounts];
}

function shows(PDO $db, array $events, array $movies, array $rooms, string $status): array
{
    foreach ($events as &$event) {
        $room = $rooms[$event['room']];
        $event['id'] = add($db, 'SUAT_CHIEU', ['ma_phim' => $movies[$event['film']]['id'], 'ma_phong' => $room['id'],
            'gio_bat_dau' => utc($event['start']), 'gio_ket_thuc' => utc($event['finish']), 'dinh_dang' => $event['format'],
            'gia_ve' => $event['price'], 'trang_thai' => $status]);
        $event['room'] = $room;
    }
    unset($event);
    return $events;
}

function order(PDO $db, array $account, array $show, int $seatOffset, int $quantity, DateTimeImmutable $created, string $status,
    ?array $combo, ?array $coupon, string $pastTicket = 'ISSUED'): string
{
    $booked = in_array($status, ['CONFIRMED', 'REFUNDED'], true);
    $room = $show['room'];
    $seats = array_slice($room['seats'], $seatOffset, $quantity);
    if (count($seats) !== $quantity) {
        throw new RuntimeException('Fixture allocation exceeded room capacity.');
    }
    $subtotal = $quantity * $show['price'];
    $discount = $coupon === null ? 0 : ($coupon['type'] === 'FIXED' ? min($subtotal, $coupon['amount']) : intdiv($subtotal * $coupon['amount'], 100));
    $comboQuantity = $combo === null ? 0 : ($quantity >= 3 ? 2 : 1);
    $total = $subtotal + $comboQuantity * ($combo['price'] ?? 0) - $discount;
    $code = strtoupper(bin2hex(random_bytes(16)));
    $order = add($db, 'DON_DAT_VE', ['ma_nguoi_dung' => $account['id'], 'ma_suat' => $show['id'], 'ma_giam_gia' => $coupon['id'] ?? null,
        'ma_dat_ve' => $code, 'tong_tien' => $total, 'tien_giam' => $discount, 'trang_thai' => $status,
        'ngay_tao' => utc($created), 'giu_den' => utc($created->modify('+10 minutes')), 'nguoi_dat_ho_ten' => $account['ho_ten'],
        'nguoi_dat_email' => $account['email'], 'nguoi_dat_so_dien_thoai' => $account['so_dien_thoai'],
        'nguoi_dat_ghi_chu' => $combo === null ? null : 'Nhận combo tại quầy khi vào rạp.']);
    $accepted = $created->modify('+2 minutes');
    foreach ($seats as $seat) {
        add($db, 'CHI_TIET_GHE', ['ma_don' => $order, 'ma_suat' => $show['id'], 'ma_phong' => $room['id'], 'ma_ghe' => $seat, 'gia' => $show['price'],
            'trang_thai' => match ($status) { 'CONFIRMED' => 'SOLD', 'HELD' => 'HELD', default => 'RELEASED' }]);
        if ($booked) {
            $ticket = $status === 'REFUNDED' ? 'VOID' : $pastTicket;
            add($db, 'VE_XEM_PHIM', ['ma_ve' => strtoupper(bin2hex(random_bytes(16))), 'ma_qr' => random_bytes(32), 'ma_don' => $order,
                'ma_ghe' => $seat, 'trang_thai' => $ticket, 'ngay_phat_hanh' => utc($accepted),
                'ngay_su_dung' => $ticket === 'USED' ? utc($show['start']->modify('-5 minutes')) : null]);
        }
    }
    if ($combo !== null) {
        add($db, 'CHI_TIET_COMBO', ['ma_don' => $order, 'ma_combo' => $combo['id'], 'so_luong' => $comboQuantity, 'gia' => $combo['price']]);
    }
    add($db, 'THANH_TOAN', ['ma_don' => $order, 'phuong_thuc' => 'MOCK', 'so_tien' => $total,
        'trang_thai' => match ($status) { 'CONFIRMED' => 'SUCCESS', 'REFUNDED' => 'REFUNDED', 'HELD' => 'PENDING', default => 'FAILED' },
        'so_tien_nhan' => $booked ? $total : null, 'ngay_thanh_toan' => $booked ? utc($accepted) : null,
        'cap_nhat_luc' => utc($status === 'REFUNDED' ? $accepted->modify('+1 minute') : $accepted)]);
    return $code;
}

function opinion(string $title, int $reviewer, int $film): array
{
    $aspects = ['cách giới thiệu nhân vật', 'âm thanh trong cảnh chuyển tiếp', 'nhịp kể ở hồi giữa', 'phần nhạc mở đầu',
        'màu sắc trong cảnh cuối', 'lời thoại của nhân vật chính', 'cách chuyển giữa hai địa điểm', 'phần diễn của tuyến phụ',
        'những chi tiết cài trước đoạn kết', 'ánh sáng trong các cảnh gần', 'nhịp dựng ở mở màn', 'phục trang',
        'không gian chính của câu chuyện', 'cách phim giải quyết mâu thuẫn', 'độ dài của phần cuối', 'bầu không khí trong rạp'];
    $rating = [1, 2, 3, 3, 4, 4, 4, 4, 4, 5, 5, 5, 5, 5, 5, 5][($film * 3 + $reviewer) % 16];
    $responses = [1 => 'chưa hợp với tôi', 'có vài đoạn làm tôi khó theo dõi', 'đủ để giữ sự chú ý', 'là điểm tôi thích nhất', 'khiến tôi muốn xem lại'];
    return [$rating, 'Khi xem ' . $title . ', ' . $aspects[$reviewer] . ' ' . $responses[$rating] . '.'];
}

function verify(PDO $db, array $plan): array
{
    $checks = [
        'room_turnaround' => "SELECT COUNT(*) FROM suat_chieu a JOIN suat_chieu b ON a.ma_phong = b.ma_phong AND a.ma_suat < b.ma_suat
            WHERE a.gio_bat_dau < b.gio_ket_thuc + INTERVAL 20 MINUTE AND b.gio_bat_dau < a.gio_ket_thuc + INTERVAL 20 MINUTE",
        'film_window' => "SELECT COUNT(*) FROM suat_chieu s JOIN phim p USING(ma_phim) WHERE
            DATE(s.gio_bat_dau + INTERVAL 7 HOUR) NOT BETWEEN p.ngay_khoi_chieu AND p.ngay_ket_thuc
            OR TIMESTAMPDIFF(MINUTE, s.gio_bat_dau, s.gio_ket_thuc) <> p.thoi_luong
            OR (p.ngay_ket_thuc < CURRENT_DATE() AND s.gio_bat_dau > UTC_TIMESTAMP())",
        'seat_capacity' => "SELECT COUNT(*) FROM phong_chieu p WHERE p.so_hang * p.so_ghe_moi_hang
            <> (SELECT COUNT(*) FROM ghe g WHERE g.ma_phong = p.ma_phong)",
        'duplicate_seats' => "SELECT COUNT(*) FROM (SELECT ma_suat, ma_ghe FROM chi_tiet_ghe
            WHERE trang_thai IN ('HELD','SOLD') GROUP BY ma_suat, ma_ghe HAVING COUNT(*) > 1) occupied",
        'duplicate_payments' => "SELECT COUNT(*) FROM (SELECT ma_don FROM thanh_toan WHERE ngay_thanh_toan IS NOT NULL
            GROUP BY ma_don HAVING COUNT(*) > 1) paid",
        'invalid_order' => "SELECT COUNT(*) FROM don_dat_ve d WHERE d.tong_tien <>
            (SELECT COALESCE(SUM(gia),0) FROM chi_tiet_ghe g WHERE g.ma_don = d.ma_don) +
            (SELECT COALESCE(SUM(gia * so_luong),0) FROM chi_tiet_combo c WHERE c.ma_don = d.ma_don) - d.tien_giam
            OR d.nguoi_dat_email IS NULL OR d.nguoi_dat_ho_ten IS NULL OR d.nguoi_dat_so_dien_thoai IS NULL
            OR NOT EXISTS (SELECT 1 FROM thanh_toan t WHERE t.ma_don = d.ma_don AND t.so_tien = d.tong_tien)",
        'review_ownership' => "SELECT COUNT(*) FROM danh_gia r WHERE NOT EXISTS (
            SELECT 1 FROM don_dat_ve d JOIN suat_chieu s USING (ma_suat)
            WHERE d.ma_danh_gia = r.ma_danh_gia AND d.ma_nguoi_dung = r.ma_nguoi_dung AND r.ma_phim = s.ma_phim
               AND s.gio_ket_thuc <= r.ngay_tao AND d.trang_thai = 'CONFIRMED'
               AND EXISTS (SELECT 1 FROM chi_tiet_ghe g WHERE g.ma_don = d.ma_don)
               AND NOT EXISTS (SELECT 1 FROM chi_tiet_ghe g LEFT JOIN ve_xem_phim v USING(ma_don,ma_ghe)
                    WHERE g.ma_don = d.ma_don AND (g.trang_thai <> 'SOLD' OR v.ma_ve IS NULL OR v.trang_thai NOT IN ('ISSUED','USED'))))",
        'rating_distribution' => "SELECT 5 - COUNT(DISTINCT so_sao) FROM danh_gia",
    ];
    $verified = [];
    $invalid = [
        'foreign_key' => [1452, "INSERT INTO ghe (ma_phong, hang_ghe, so_ghe, loai_ghe) VALUES (0, 'ZZ', 1, 'STANDARD')"],
        'unique_seat' => [1062, 'INSERT INTO ghe (ma_phong, hang_ghe, so_ghe, loai_ghe) SELECT ma_phong, hang_ghe, so_ghe, loai_ghe FROM ghe LIMIT 1'],
        'check_duration' => [3819, "INSERT INTO phim (ten_phim, thoi_luong) VALUES ('Constraint probe', 0)"],
    ];
    foreach ($invalid as $rule => [$code, $sql]) {
        try {
            $db->exec($sql);
            throw new RuntimeException("Constraint accepted invalid data: $rule");
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== $code) {
                throw $error;
            }
            $verified[] = $rule;
        }
    }
    foreach ($checks as $rule => $sql) {
        if ((int) $db->query($sql)->fetchColumn() !== 0) {
            throw new RuntimeException("Integrity rule failed: $rule");
        }
        $verified[] = $rule;
    }
    $counts = totals($db);
    if ($counts['phim'] !== 240 || $counts['the_loai'] !== 12 || $counts['ghe'] !== 1198
        || $counts['danh_gia'] !== HISTORICAL_ORDERS || $counts['don_dat_ve'] !== HISTORICAL_ORDERS + FUTURE_ORDERS
        || $counts['ve_xem_phim'] !== 3000 || $counts['suat_chieu'] !== count($plan['future']) + count($plan['historical'])) {
        throw new RuntimeException('The committed dataset would deviate from its plan.');
    }
    $genres = $db->query("SELECT t.ten_the_loai AS genre, COUNT(*) AS total,
        SUM(p.ngay_khoi_chieu <= DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR) AND p.ngay_ket_thuc >= DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) AS showing,
        SUM(p.ngay_khoi_chieu > DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) AS upcoming,
        SUM(p.ngay_ket_thuc < DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) AS ended
        FROM phim p JOIN phim_the_loai l USING(ma_phim) JOIN the_loai t USING(ma_the_loai)
        WHERE p.trang_thai = 'PUBLISHED' GROUP BY t.ma_the_loai ORDER BY t.ma_the_loai")->fetchAll();
    foreach ($genres as $genre) {
        if ([(int) $genre['total'], (int) $genre['showing'], (int) $genre['upcoming'], (int) $genre['ended']] !== [20, 10, 4, 6]) {
            throw new RuntimeException('A genre failed its screening mix.');
        }
    }
    $orders = array_column($db->query('SELECT trang_thai, COUNT(*) AS volume FROM don_dat_ve GROUP BY trang_thai')->fetchAll(), 'volume', 'trang_thai');
    $ratings = array_column($db->query('SELECT so_sao, COUNT(*) AS volume FROM danh_gia GROUP BY so_sao ORDER BY so_sao')->fetchAll(), 'volume', 'so_sao');
    return ['checks' => $verified, 'genres' => $genres, 'orders' => $orders, 'ratings' => $ratings, 'plan' => estimate($plan)];
}
