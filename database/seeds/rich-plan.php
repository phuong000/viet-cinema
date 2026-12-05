<?php
declare(strict_types=1);

namespace VietCinema\RichCatalog;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

const TABLES = ['nguoi_dung', 'phim', 'the_loai', 'phim_the_loai', 'danh_gia', 'phong_chieu', 'ghe', 'suat_chieu',
    'combo', 'ma_giam_gia', 'don_dat_ve', 'chi_tiet_ghe', 'chi_tiet_combo', 'thanh_toan', 've_xem_phim'];
const ROOMS = [
    ['Hải Đăng', 8, 10], ['Đồi Thông', 8, 12], ['Sông Hàn', 10, 10], ['Mây Hồng', 10, 12],
    ['Trúc Lâm', 9, 10], ['Thiên Hà', 8, 11], ['Hồ Gươm', 11, 10], ['Cánh Đồng', 10, 11],
    ['Vịnh Ngọc', 9, 12], ['Bình Minh', 10, 10], ['Bến Phà', 8, 12], ['Đêm Sao', 10, 10],
];
const COMBOS = [
    ['Bắp bơ cá nhân', 45000, 'Một phần bắp bơ và một nước ngọt nhỏ.'],
    ['Caramel và soda gừng', 57000, 'Bắp caramel và soda gừng mát lạnh.'],
    ['Bắp rong biển và trà đào', 62000, 'Bắp rong biển ăn kèm trà đào.'],
    ['Bắp phô mai và soda chanh', 65000, 'Bắp phô mai kèm soda chanh.'],
    ['Đôi bắp vị mặn', 99000, 'Hai phần bắp nhỏ và hai nước ngọt.'],
    ['Đôi caramel và trà', 112000, 'Bắp caramel lớn và hai ly trà.'],
    ['Hẹn ở rạp', 125000, 'Hai nước trái cây, bắp lớn và bánh quy.'],
    ['Gia đình cuối tuần', 159000, 'Hai phần bắp, ba nước và hạt rang.'],
    ['Gia đình bốn ghế', 185000, 'Hai phần bắp lớn, bốn nước và bánh giòn.'],
    ['Gia đình bắp đa vị', 199000, 'Bắp ba vị và bốn ly nước.'],
    ['Bắp sữa cho bé', 49000, 'Bắp ít vị và một hộp sữa.'],
    ['Túi giấy vui nhộn', 55000, 'Bắp nhỏ, nước táo và một bánh quy.'],
    ['Nước táo và bắp mật ong', 59000, 'Một ly nước táo kèm bắp mật ong.'],
    ['Nhóm bạn bốn ly', 179000, 'Hai phần bắp lớn và bốn ly soda.'],
    ['Buổi chiếu khuya', 170000, 'Ba phần bắp nhỏ, trà đen và bánh giòn.'],
    ['Nhóm bạn năm chỗ', 235000, 'Hai phần bắp lớn, năm nước và hạt rang.'],
    ['Suất chiếu vàng', 129000, 'Bắp bơ cao cấp và trà trái cây.'],
    ['Phim đầu tuần', 76000, 'Bắp bơ lớn và hai nước suối.'],
    ['Bắp cacao đậm', 69000, 'Bắp cacao và một ly trà đen.'],
    ['Premium dành cho hai người', 156000, 'Bắp hai vị, trà trái cây và bánh giòn.'],
];
const HISTORICAL_ORDERS = 1200;
const FUTURE_ORDERS = 300;

function clock(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
}

function content(): array
{
    $groups = json_decode(file_get_contents(__DIR__ . '/rich/content.json'), true, 512, JSON_THROW_ON_ERROR);
    $films = [];
    $age = [16, 13, 18, 13, 13, 0, 13, 16, 16, 0, 16, 13];
    foreach ($groups as $groupIndex => $group) {
        if (count($group['films']) !== 20) {
            throw new RuntimeException('Each primary genre requires 20 films.');
        }
        foreach ($group['films'] as $position => [$title, $synopsis]) {
            $film = count($films);
            $films[] = [
                'ref' => sprintf('rich-%03d', $film + 1), 'genre' => $group['genre'], 'genre_index' => $groupIndex,
                'name' => $title, 'synopsis' => $synopsis, 'age' => $age[$groupIndex],
                'duration' => 88 + ($film * 17 + $groupIndex * 7) % 59,
                'state' => $position < 10 ? 'now' : ($position < 14 ? 'soon' : 'ended'),
            ];
        }
    }
    foreach (['ref', 'name', 'synopsis'] as $key) {
        if (count(array_unique(array_column($films, $key))) !== 240) {
            throw new RuntimeException('The 240 films require unique identifiers, titles and synopses.');
        }
    }
    if (count(array_unique(array_column($films, 'genre'))) !== 12) {
        throw new RuntimeException('Expected twelve unique primary genres.');
    }
    return $films;
}

function buildPlan(DateTimeImmutable $clock): array
{
    $today = $clock->setTime(0, 0);
    $films = content();
    $running = $ended = [];
    foreach ($films as $film => &$row) {
        switch ($row['state']) {
            case 'now':
                $running[] = $film;
                $release = $today->modify('-' . ($film % 20 === 0 ? 4 : 10 + $film % 14) . ' days');
                $end = $today->modify('+' . ($film % 20 === 9 ? 6 : 25 + $film % 9) . ' days');
                break;
            case 'soon':
                $release = $today->modify('+' . (1 + $film % 7) . ' days');
                $end = $release->modify('+28 days');
                break;
            default:
                $ended[] = $film;
                $release = $today->modify('-' . (48 + $film % 10) . ' days');
                $end = $today->modify('-2 days');
        }
        $row['release'] = $release->format('Y-m-d');
        $row['end'] = $end->format('Y-m-d');
    }
    unset($row);

    $historical = [];
    foreach ($ended as $index => $film) {
        for ($slot = 0; $slot < 2; $slot++) {
            $ordinal = $index * 2 + $slot;
            $day = $today->modify('-' . (27 - intdiv($ordinal, 6)) . ' days');
            $historical[] = show($day, $film, $ordinal % 6, $ordinal % 4, 8, $films);
        }
    }
    foreach (array_slice($running, 0, 24) as $index => $film) {
        $day = $today->modify($index < 12 ? '-3 days' : '-2 days');
        $historical[] = show($day, $film, $index % 12, $index % 4, 2, $films);
    }

    $future = [];
    $count = array_fill(0, count($films), 0);
    $recent = [];
    for ($offset = 0; $offset < 14; $offset++) {
        $day = $today->modify("+$offset days");
        $key = $day->format('Y-m-d');
        $available = array_keys(array_filter($films, static fn (array $movie): bool => $movie['release'] <= $key && $key <= $movie['end']));
        for ($slot = 0; $slot < 4; $slot++) {
            for ($room = 0; $room < count(ROOMS); $room++) {
                $ordered = $available;
                $anchor = (count($future) * 37) % 240;
                usort($ordered, static fn (int $a, int $b): int => [$count[$a], ($a - $anchor + 240) % 240]
                    <=> [$count[$b], ($b - $anchor + 240) % 240]);
                foreach ($ordered as $film) {
                    $event = show($day, $film, $room, $slot, 0, $films);
                    if ($event['start'] <= $clock->modify('+20 minutes')) {
                        break;
                    }
                    if (isset($recent[$key][$slot][$film])) {
                        continue;
                    }
                    $future[] = $event;
                    $count[$film]++;
                    $recent[$key][$slot][$film] = true;
                    break;
                }
            }
        }
    }
    foreach ($films as $index => $film) {
        if ($film['state'] !== 'ended' && $count[$index] === 0) {
            throw new RuntimeException('An active or upcoming film has no eligible show.');
        }
    }
    return compact('films', 'historical', 'future', 'today');
}

function show(DateTimeImmutable $day, int $film, int $room, int $slot, int $reviews, array $films): array
{
    [$hour, $minute] = [[9, 10], [12, 15], [15, 30], [19, 10]][$slot];
    $start = $day->setTime($hour, $minute);
    $finish = $start->modify('+' . $films[$film]['duration'] . ' minutes');
    $price = 69000 + $slot * 5000 + ($room % 4) * 3000;
    $format = (in_array($films[$film]['genre_index'], [5, 6, 11], true) && $room % 3 === 0) ? '3D' : '2D';
    return compact('film', 'room', 'start', 'finish', 'price', 'format', 'reviews');
}

function estimate(array $plan): array
{
    return ['anchor' => $plan['today']->format('Y-m-d'), 'genres' => 12, 'films' => ['now' => 120, 'soon' => 48, 'ended' => 72],
        'screens' => count(ROOMS), 'seats' => array_sum(array_map(static fn (array $room): int => $room[1] * $room[2], ROOMS)),
        'historical_showtimes' => count($plan['historical']), 'future_showtimes' => count($plan['future']),
        'customers' => 200, 'admins' => 1, 'orders' => HISTORICAL_ORDERS + FUTURE_ORDERS,
        'tickets' => 3000, 'reviews' => HISTORICAL_ORDERS, 'combos' => count(COMBOS), 'discounts' => 15];
}
