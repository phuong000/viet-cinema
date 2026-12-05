<?php
declare(strict_types=1);

namespace VietCinema\PremiumDemo;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

function add(PDO $db, string $table, array $fields): int
{
    $columns = implode(', ', array_keys($fields));
    $values = implode(', ', array_fill(0, count($fields), '?'));
    $db->prepare("INSERT INTO $table ($columns) VALUES ($values)")->execute(array_values($fields));
    return (int) $db->lastInsertId();
}

function utc(DateTimeImmutable $date): string
{
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function films(): array
{
    return [
        ['Hành động', 4, ['Vệt lửa Hoàng Liên', 'Ngã tư không tiếng súng', 'Chuyến xe qua đèo', 'Giờ cuối phương Nam', 'Mạch ngầm thành phố'],
            'Một đội cứu hộ phải tìm lối qua vùng sạt lở trước khi con đường duy nhất bị cơn mưa nhấn chìm.'],
        ['Phiêu lưu', 4, ['Đường mòn Ánh Nguyệt', 'Hải đồ thất lạc', 'Hang đá phía Tây', 'Dưới tán rừng bạc', 'Hành trình qua mây'],
            'Một tấm bản đồ vẽ tay dẫn nhóm bạn tới những miền đất từng bị lãng quên trong ký ức của gia đình.'],
        ['Kinh dị', 5, ['Đèn lồng lúc nửa đêm', 'Tiếng gọi trong giếng', 'Căn phòng không số', 'Gương cũ nhà bên', 'Đêm cuối ở phố Vắng'],
            'Mỗi đêm, căn nhà lại vang lên một âm thanh khác, buộc chủ nhân mới lần theo những dấu vết còn sót lại.'],
        ['Giật gân', 1, ['Bức thư sau mưa', 'Tầng hầm số bảy', 'Đêm không vé về', 'Đường ray im lặng', 'Người đứng sau cửa'],
            'Khi một nhân chứng biến mất, nữ phóng viên chỉ còn một cuộn băng hỏng để tìm ra chuyện đã xảy ra.'],
        ['Tình cảm', 9, ['Bờ sông có tiếng hát', 'Khoảng trời của mẹ', 'Thư gửi mùa hạ', 'Một chiều ở bến cũ', 'Ánh đèn cuối xóm'],
            'Cuộc gặp lại bên dòng sông mở ra những câu chuyện mà họ từng ngại kể vào mùa hè năm ấy.'],
        ['Lãng mạn', 3, ['Mùa gió gặp nhau', 'Màu nắng trên tay', 'Những ngày cỏ non', 'Hẹn nhau ở cuối đồng', 'Tình ca tháng Mười'],
            'Hai người trẻ cùng trở về quê làm dự án cộng đồng, rồi học cách dành chỗ cho những dự định khác nhau.'],
        ['Hoạt hình', 6, ['Thuyền giấy và dòng sao', 'Mèo Mây đi tìm mưa', 'Ngôi làng của Gió', 'Bản nhạc của Đom Đóm', 'Một chiếc nón biết bay'],
            'Trên hành trình đưa một chú đom đóm về nhà, một em bé khám phá những điều nhỏ bé làm nên cả bầu trời.'],
        ['Gia đình', 2, ['Chợ nhỏ ngày vui', 'Hẹn ăn cơm nhà', 'Chuyện của ông ngoại', 'Mâm bánh đầu năm', 'Căn bếp hôm Chủ nhật'],
            'Kế hoạch sum họp tưởng chừng đơn giản đưa cả nhà qua nhiều bất ngờ và một bữa cơm đáng nhớ.'],
        ['Hài hước', 2, ['Tiệm phim có hẹn', 'Đừng gọi tôi lúc trưa', 'Cả xóm đi chiếu bóng', 'Tấm vé cuối cùng', 'Ngày nghỉ của bác Tư'],
            'Một sự trao nhầm vé kéo những người xa lạ vào cuộc phiêu lưu dở khóc dở cười qua một khu phố nhỏ.'],
        ['Khoa học viễn tưởng', 7, ['Tín hiệu ngoài khơi', 'Thành phố sau quỹ đạo', 'Ga vũ trụ Trường Sơn', 'Kỷ nguyên nước lên', 'Mười phút tới Mặt Trăng'],
            'Tín hiệu từ một con tàu mất tích dẫn nhóm kỹ sư tới lựa chọn có thể thay đổi tương lai của cả vùng biển.'],
        ['Tâm lý', 8, ['Cuộn băng mùa mưa', 'Vai diễn chưa đặt tên', 'Đường về ga Đông', 'Rạp nhỏ không đèn', 'Khúc quanh tháng Sáu'],
            'Một nghệ sĩ quay về nơi từng bắt đầu sự nghiệp, đối diện những ký ức khác xa câu chuyện mình vẫn kể.'],
        ['Bí ẩn', 8, ['Người khách toa số ba', 'Hành lý không người nhận', 'Bí mật sau ô kính', 'Mật thư ở ghế trống', 'Vụ mất đèn trong rạp'],
            'Những người cùng chuyến tàu nhận được một mẩu giấy giống hệt nhau và bất đắc dĩ trở thành cộng sự.'],
    ];
}

function seed(PDO $db, string $password, int $port): array
{
    $identity = $db->query('SELECT DATABASE() AS name, @@port AS port, @@bind_address AS ip')->fetch(PDO::FETCH_ASSOC);
    if ($port === 3306 || $port < 1024 || (int) $identity['port'] !== $port
        || $identity['name'] !== 'viet_cinema_premium_demo' || $identity['ip'] !== '127.0.0.1') {
        throw new RuntimeException('Premium seed requires a separate loopback server and the dedicated demo schema.');
    }
    $lock = (int) $db->query("SELECT GET_LOCK('viet_cinema_premium_demo_seed', 0)")->fetchColumn();
    if ($lock !== 1) {
        throw new RuntimeException('Premium demo seed is already running.');
    }
    try {
        foreach (['NGUOI_DUNG', 'PHIM', 'THE_LOAI', 'PHONG_CHIEU', 'GHE', 'SUAT_CHIEU', 'COMBO', 'MA_GIAM_GIA',
            'DON_DAT_VE', 'CHI_TIET_GHE', 'CHI_TIET_COMBO', 'THANH_TOAN', 'VE_XEM_PHIM', 'DANH_GIA', 'PHIM_THE_LOAI'] as $table) {
            if ($db->query("SELECT 1 FROM $table LIMIT 1")->fetchColumn() !== false) {
                throw new RuntimeException('Premium demo seed requires an empty schema.');
            }
        }
        $zone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $clock = new DateTimeImmutable('now', $zone);
        $today = $clock->setTime(0, 0);
        $db->beginTransaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $accounts = [];
        for ($i = 0; $i < 25; $i++) {
            $email = $i === 0 ? 'premium-admin@example.test' : "premium-guest-$i@example.test";
            $name = $i === 0 ? 'Quản trị demo' : 'Khán giả demo ' . $i;
            $accounts[$i] = ['ho_ten' => $name, 'email' => $email, 'so_dien_thoai' => '090700' . str_pad((string) $i, 4, '0', STR_PAD_LEFT)];
            $accounts[$i]['id'] = add($db, 'NGUOI_DUNG', $accounts[$i] + [
                'mat_khau_ma_hoa' => $hash, 'vai_tro' => $i === 0 ? 'ADMIN' : 'CUSTOMER',
            ]);
        }
        $rooms = [];
        foreach (['Lantern', 'Lotus', 'Jade', 'Amber'] as $label) {
            $id = add($db, 'PHONG_CHIEU', ['ten_phong' => "Phòng $label", 'so_hang' => 6, 'so_ghe_moi_hang' => 10, 'trang_thai' => 'ACTIVE']);
            $seats = [];
            for ($i = 0; $i < 60; $i++) {
                $seats[] = add($db, 'GHE', ['ma_phong' => $id, 'hang_ghe' => chr(65 + intdiv($i, 10)),
                    'so_ghe' => 1 + $i % 10, 'loai_ghe' => $i >= 30 ? 'VIP' : 'STANDARD']);
            }
            $rooms[] = ['id' => $id, 'seats' => $seats];
        }
        $genres = [];
        foreach (films() as [$label]) {
            $genres[] = add($db, 'THE_LOAI', ['ten_the_loai' => $label]);
        }
        $combos = [];
        foreach (['Bắp bơ', 'Bắp caramel', 'Bắp phô mai', 'Bắp cacao', 'Nước táo', 'Trà đào',
            'Combo đôi', 'Combo gia đình', 'Bắp lắc rong biển', 'Soda chanh', 'Bắp ngọt và trà', 'Phần chiếu khuya'] as $index => $name) {
            $cost = 32000 + $index * 5000;
            $combos[] = ['id' => add($db, 'COMBO', ['ten_combo' => $name, 'mo_ta' => 'Thêm vào đơn vé khi thanh toán mô phỏng.',
                'gia' => $cost, 'hoat_dong' => 1]), 'cost' => $cost];
        }
        $coupons = [];
        foreach (['PREMIUM10', 'RAPTHANG', 'HENCUOITUAN', 'BAPNUOC', 'CHIEUTOI'] as $i => $code) {
            $value = 10000 + $i * 3000;
            $coupons[] = ['id' => add($db, 'MA_GIAM_GIA', ['ma_code' => $code, 'loai_giam' => 'FIXED', 'gia_tri_giam' => $value,
                'han_su_dung' => utc($clock->modify('+' . (10 + $i) . ' days')), 'so_lan_toi_da' => 100, 'hoat_dong' => 1]), 'value' => $value];
        }
        $content = films();
        $legacyPeriods = [92, 103, 113, 124, 135];
        $genreAge = [16, 13, 18, 16, 13, 13, 0, 0, 13, 13, 16, 13];
        $relatedGenre = [1, 0, 3, 2, 5, 4, 7, 6, 7, 1, 4, 3];
        $reviewNotes = ['Hình ảnh đẹp, đoạn kết để lại nhiều suy nghĩ.', 'Tôi thích cách kể chậm và phần nhạc cuối.',
            'Nhân vật chính thuyết phục, vài đoạn chuyển cảnh khá nhanh.', 'Màu phim và không khí trong rạp hợp nhau.',
            'Một lựa chọn thú vị cho buổi xem cùng bạn bè.', 'Âm thanh và những chi tiết trong bối cảnh rất đáng chú ý.'];
        for ($index = 0; $index < 60; $index++) {
            $genre = $index % count($content);
            [$label, $art, $titles, $summary] = $content[$genre];
            $title = $titles[intdiv($index, count($content))];
            $ended = $index >= 50;
            $soon = $index >= 30 && !$ended;
            $release = $today->modify($ended ? '-50 days' : ($soon ? '+' . (11 + intdiv($index - 30, 4)) . ' days' : '-' . (4 + $index % 17) . ' days'));
            $end = $ended ? $today->modify('-3 days') : ($index % 4 === 0 && !$soon ? null : $release->modify('+45 days'));
            $duration = $legacyPeriods[$index % count($legacyPeriods)];
            $movie = add($db, 'PHIM', ['ten_phim' => $title, 'thoi_luong' => $duration, 'ngay_khoi_chieu' => $release->format('Y-m-d'),
                'ngay_ket_thuc' => $end?->format('Y-m-d'), 'gioi_han_tuoi' => $genreAge[$genre],
                'dao_dien' => ['Mai An', 'Trần Minh Kha', 'Linh Đỗ', 'Nguyễn Lộc'][$index % 4],
                'dien_vien' => ['Phạm Hạ My, Vũ Thanh', 'An Nhiên, Trần Trí', 'Hoàng Ngân, Bùi Khải'][$index % 3],
                'mo_ta' => $summary, 'poster' => 'premium-demo-' . $art, 'trang_thai' => 'PUBLISHED']);
            foreach (array_unique([$genres[$genre], $genres[$relatedGenre[$genre]]]) as $genreId) {
                add($db, 'PHIM_THE_LOAI', ['ma_phim' => $movie, 'ma_the_loai' => $genreId]);
            }
            $room = $rooms[$index % 4];
            $day = $ended ? $today->modify('-' . (8 + intdiv($index - 50, 4)) . ' days')
                : ($soon ? $release : $today->modify('+' . (1 + intdiv($index, 4)) . ' days'));
            foreach ([12, 16, 20] as $slot => $hour) {
                $start = $day->setTime($hour, 15);
                $finish = $start->modify("+$duration minutes");
                $price = 85000 + 5000 * ($index % 6);
                $show = add($db, 'SUAT_CHIEU', ['ma_phim' => $movie, 'ma_phong' => $room['id'], 'gio_bat_dau' => utc($start),
                    'gio_ket_thuc' => utc($finish), 'dinh_dang' => $genre === 9 ? '3D' : '2D', 'gia_ve' => $price, 'trang_thai' => $ended ? 'CLOSED' : 'OPEN']);
                $paid = $ended ? 4 : ($slot === 0 && $index < 18 ? (($index % 5) + 1) : 0);
                for ($seat = 0; $seat < $paid; $seat++) {
                    $account = $accounts[$ended ? 1 + ($slot * 4 + $seat + $index) % 24 : 1 + ($index + $seat) % 24];
                    $combo = $seat % 2 === 0 ? $combos[($index + $seat) % 12] : null;
                    $coupon = !$ended && $seat % 3 === 0 ? $coupons[$index % 5] : null;
                    $created = $ended ? $start->modify('-2 hours') : $clock->modify('-5 minutes');
                    $order = order($db, $account, $show, $price, $room['id'], $room['seats'][$seat], $created, 'CONFIRMED', $combo, $coupon);
                    $accepted = $created->modify('+2 minutes');
                    add($db, 'VE_XEM_PHIM', ['ma_ve' => strtoupper(bin2hex(random_bytes(16))), 'ma_don' => $order,
                        'ma_ghe' => $room['seats'][$seat], 'ma_qr' => random_bytes(32), 'trang_thai' => $ended ? 'USED' : 'ISSUED',
                        'ngay_phat_hanh' => utc($accepted), 'ngay_su_dung' => $ended ? utc($start) : null]);
                    if ($ended) {
                        $id = add($db, 'DANH_GIA', ['ma_phim' => $movie, 'ma_nguoi_dung' => $account['id'], 'so_sao' => 3 + ($index + $slot + $seat) % 3,
                            'binh_luan' => $reviewNotes[($index + $slot + $seat) % count($reviewNotes)], 'ngay_tao' => utc($finish->modify('+2 hours'))]);
                        $db->prepare('UPDATE DON_DAT_VE SET ma_danh_gia = ? WHERE ma_don = ?')->execute([$id, $order]);
                    }
                }
                if ($index < 8 && $slot === 1) {
                    $status = $index % 2 === 0 ? 'HELD' : 'CANCELLED';
                    order($db, $accounts[1], $show, $price, $room['id'], $room['seats'][12], $clock->modify('-2 minutes'), $status, null, null);
                }
            }
        }
        verifyDemo($db);
        $db->commit();
        $stats = [];
        foreach (['PHIM', 'THE_LOAI', 'SUAT_CHIEU', 'DANH_GIA', 'COMBO', 'MA_GIAM_GIA', 'NGUOI_DUNG', 'DON_DAT_VE', 'VE_XEM_PHIM'] as $table) {
            $stats[$table] = (int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        }
        $stats['open'] = (int) $db->query("SELECT COUNT(*) FROM SUAT_CHIEU WHERE trang_thai = 'OPEN' AND gio_bat_dau > UTC_TIMESTAMP(6)")->fetchColumn();
        return $stats;
    } catch (\Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $failure;
    } finally {
        $db->query("SELECT RELEASE_LOCK('viet_cinema_premium_demo_seed')");
    }
}

function order(PDO $db, array $account, int $show, int $price, int $room, int $seat, DateTimeImmutable $created,
    string $status, ?array $combo, ?array $coupon): int
{
    $total = $price + ($combo['cost'] ?? 0) - ($coupon['value'] ?? 0);
    $id = add($db, 'DON_DAT_VE', ['ma_nguoi_dung' => $account['id'], 'ma_suat' => $show, 'ma_giam_gia' => $coupon['id'] ?? null,
        'ma_dat_ve' => strtoupper(bin2hex(random_bytes(16))), 'tong_tien' => $total, 'tien_giam' => $coupon['value'] ?? 0, 'trang_thai' => $status,
        'ngay_tao' => utc($created), 'giu_den' => utc($created->modify('+10 minutes')),
        'nguoi_dat_ho_ten' => $account['ho_ten'], 'nguoi_dat_email' => $account['email'],
        'nguoi_dat_so_dien_thoai' => $account['so_dien_thoai']]);
    add($db, 'CHI_TIET_GHE', ['ma_don' => $id, 'ma_suat' => $show, 'ma_phong' => $room, 'ma_ghe' => $seat, 'gia' => $price,
        'trang_thai' => match ($status) { 'HELD' => 'HELD', 'CONFIRMED' => 'SOLD', default => 'RELEASED' }]);
    if ($combo !== null) {
        add($db, 'CHI_TIET_COMBO', ['ma_don' => $id, 'ma_combo' => $combo['id'], 'so_luong' => 1, 'gia' => $combo['cost']]);
    }
    if ($status === 'CONFIRMED') {
        $accepted = utc($created->modify('+2 minutes'));
        add($db, 'THANH_TOAN', ['ma_don' => $id, 'phuong_thuc' => 'MOCK', 'so_tien' => $total, 'trang_thai' => 'SUCCESS',
            'so_tien_nhan' => $total, 'ngay_thanh_toan' => $accepted, 'cap_nhat_luc' => $accepted]);
    }
    return $id;
}

function verifyDemo(PDO $db): void
{
    $queries = [
        "SELECT COUNT(*) FROM SUAT_CHIEU a JOIN SUAT_CHIEU b ON a.ma_phong = b.ma_phong AND a.ma_suat < b.ma_suat
            WHERE a.gio_bat_dau < b.gio_ket_thuc + INTERVAL 15 MINUTE AND b.gio_bat_dau < a.gio_ket_thuc + INTERVAL 15 MINUTE",
        "SELECT COUNT(*) FROM SUAT_CHIEU s JOIN PHIM p USING (ma_phim)
            WHERE DATE(s.gio_bat_dau + INTERVAL 7 HOUR) < p.ngay_khoi_chieu
               OR DATE(s.gio_bat_dau + INTERVAL 7 HOUR) > p.ngay_ket_thuc",
        "SELECT COUNT(*) FROM DANH_GIA d LEFT JOIN DON_DAT_VE o USING (ma_danh_gia)
            LEFT JOIN SUAT_CHIEU s USING (ma_suat) LEFT JOIN VE_XEM_PHIM v USING (ma_don)
            WHERE o.ma_don IS NULL OR o.ma_nguoi_dung <> d.ma_nguoi_dung OR s.ma_phim <> d.ma_phim OR o.trang_thai <> 'CONFIRMED'
               OR d.ngay_tao < s.gio_ket_thuc OR v.ma_ve IS NULL OR v.trang_thai NOT IN ('USED', 'ISSUED')",
    ];
    foreach ($queries as $sql) {
        if ((int) $db->query($sql)->fetchColumn() !== 0) {
            throw new RuntimeException('Inconsistent Premium demo schedule or ticket history.');
        }
    }
}
