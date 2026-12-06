<?php
declare(strict_types=1);

use App\Core\Database;
use App\Helpers\CinemaDates;
use App\Helpers\ShowtimeSchedule;
use function VietCinema\PremiumDemo\add;
use function VietCinema\PremiumDemo\order;
use function VietCinema\PremiumDemo\utc;

require dirname(__DIR__, 3) . '/bootstrap.php';
require dirname(__DIR__) . '/Database/run.php';
require dirname(__DIR__, 3) . '/database/seeds/premium-demo.php';

$port = getenv('VC_TEST_PORT');
check(is_string($port) && ctype_digit($port) && $port !== '3306'
    && getenv('DB_DSN') === "mysql:host=127.0.0.1;port=$port;dbname=viet_cinema_test;charset=utf8mb4"
    && getenv('DB_USERNAME') === 'vc_app' && getenv('APP_ENV') === 'local', 'Expected isolated showtime test.');
$db = Database::connection();
verifyInstance($db, 'viet_cinema_test');
configureSession($db);

$boundary = ShowtimeSchedule::days(CinemaDates::date('2026-12-31'));
check(count($boundary) === 14 && isset($boundary['2026-12-31'], $boundary['2027-01-01'], $boundary['2027-01-13'])
    && !isset($boundary['2027-01-14']), 'Expected fourteen local days crossing month and year.');
check(CinemaDates::window($boundary['2027-01-01']) === ['2026-12-31 17:00:00', '2027-01-01 17:00:00'], 'Expected UTC day boundaries.');
check(ShowtimeSchedule::returnUrl('//example.test', '1', true) === null
    && ShowtimeSchedule::returnUrl('/movies/2?day=2027-01-01#lich-chieu', '1', true) === null, 'Unexpected return target.');

$today = CinemaDates::today();
$tomorrow = $today->modify('+1 day');
$clock = new DateTimeImmutable('now', new DateTimeZone(CinemaDates::ZONE));
$filmData = ['thoi_luong' => 100, 'gioi_han_tuoi' => 13, 'ngay_khoi_chieu' => $today->modify('-10 days')->format('Y-m-d'),
    'trang_thai' => 'PUBLISHED', 'poster' => 'premium-demo-3'];
$movie = add($db, 'PHIM', ['ten_phim' => 'Đường Gió Điện Ảnh'] + $filmData);
$hidden = add($db, 'PHIM', ['ten_phim' => 'Phim ẩn kiểm thử', 'trang_thai' => 'DRAFT'] + $filmData);
$ended = add($db, 'PHIM', ['ten_phim' => 'Phim hết hạn kiểm thử', 'ngay_ket_thuc' => $today->modify('-1 day')->format('Y-m-d')] + $filmData);
$genre = add($db, 'THE_LOAI', ['ten_the_loai' => 'Thể loại lịch chiếu']);
add($db, 'PHIM_THE_LOAI', ['ma_phim' => $movie, 'ma_the_loai' => $genre]);

function roomFixture(PDO $db, string $label, int $count): array
{
    $id = add($db, 'PHONG_CHIEU', ['ten_phong' => $label, 'so_hang' => 1, 'so_ghe_moi_hang' => $count, 'trang_thai' => 'ACTIVE']);
    $seats = [];
    for ($number = 1; $number <= $count; $number++) {
        $seats[] = add($db, 'GHE', ['ma_phong' => $id, 'hang_ghe' => 'A', 'so_ghe' => $number, 'loai_ghe' => 'STANDARD']);
    }
    return [$id, $seats];
}

function showFixture(PDO $db, int $movie, int $room, DateTimeImmutable $start, string $format = '2D', string $status = 'OPEN'): int
{
    return add($db, 'SUAT_CHIEU', ['ma_phim' => $movie, 'ma_phong' => $room, 'gio_bat_dau' => utc($start),
        'gio_ket_thuc' => utc($start->modify('+100 minutes')), 'dinh_dang' => $format, 'gia_ve' => 89000, 'trang_thai' => $status]);
}

[$roomA, $seatsA] = roomFixture($db, 'Phòng A lịch chiếu', 6);
[$roomB, $seatsB] = roomFixture($db, 'Phòng B lịch chiếu', 2);
[$roomC] = roomFixture($db, 'Phòng C lịch chiếu', 4);
$first = showFixture($db, $movie, $roomA, $tomorrow->setTime(9, 30));
$full = showFixture($db, $movie, $roomB, $tomorrow->setTime(9, 30));
$open = showFixture($db, $movie, $roomA, $tomorrow->setTime(19, 0), '3D');
$closed = showFixture($db, $movie, $roomB, $tomorrow->setTime(13, 0), '2D', 'CLOSED');
$past = showFixture($db, $movie, $roomA, $today);
$hiddenShow = showFixture($db, $hidden, $roomC, $tomorrow->setTime(12, 0));
$endedShow = showFixture($db, $ended, $roomC, $tomorrow->setTime(16, 0));
$account = query($db, "SELECT ma_nguoi_dung AS id, ho_ten, email, so_dien_thoai FROM NGUOI_DUNG WHERE email = 'demo3@example.test'")->fetch();
$account['so_dien_thoai'] = '0900123456';
order($db, $account, $first, 89000, $roomA, $seatsA[0], $clock->modify('-3 minutes'), 'CONFIRMED', null, null);
order($db, $account, $first, 89000, $roomA, $seatsA[1], $clock->modify('-2 minutes'), 'HELD', null, null);
order($db, $account, $first, 89000, $roomA, $seatsA[2], $clock->modify('-25 minutes'), 'HELD', null, null);
order($db, $account, $full, 89000, $roomB, $seatsB[0], $clock->modify('-3 minutes'), 'CONFIRMED', null, null);
order($db, $account, $full, 89000, $roomB, $seatsB[1], $clock->modify('-2 minutes'), 'HELD', null, null);

echo json_encode(compact('movie', 'genre', 'first', 'full', 'open', 'closed', 'past', 'hiddenShow', 'endedShow') +
    ['today' => $today->format('Y-m-d'), 'day' => $tomorrow->format('Y-m-d')], JSON_THROW_ON_ERROR);
