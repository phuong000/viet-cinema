<?php
declare(strict_types=1);

use App\Core\Database;
use App\Helpers\ComboImage;
use App\Helpers\PremiumArtwork;
use App\Helpers\VisualAssets;
use App\Models\Movies\Movie;
use App\Models\Exhibition\Exhibition;

require dirname(__DIR__) . '/bootstrap.php';

$root = dirname(__DIR__);
$http = in_array('--http', $argv, true);
$db = Database::connection();
$metadata = $db->query('SELECT DATABASE() db, @@port port')->fetch();
if ($metadata['db'] !== 'viet_cinema' || (int) $metadata['port'] !== 3306) {
    throw new RuntimeException('This audit is for the local viet_cinema catalog.');
}

function differenceHash(string $file): ?string
{
    $image = @imagecreatefromstring(file_get_contents($file));
    if ($image === false) {
        return null;
    }
    $small = imagescale($image, 9, 8);
    imagefilter($small, IMG_FILTER_GRAYSCALE);
    $bits = '';
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $bits .= (imagecolorat($small, $x, $y) & 255) > (imagecolorat($small, $x + 1, $y) & 255) ? '1' : '0';
        }
    }
    return $bits;
}

function inspectAsset(?string $url, string $kind): array
{
    global $root, $http;
    static $cache = [];
    if ($url === null || $url === '') {
        return ['url' => null, 'status' => 'missing'];
    }
    if (preg_match('~\A/(?:assets/images/[a-zA-Z0-9/_-]+\.[a-zA-Z0-9]+|posters/[a-f0-9]{32}\.(?:jpg|png|webp))\z~D', $url) !== 1) {
        return ['url' => $url, 'status' => str_starts_with($url, 'https://') ? 'external_dependency' : 'invalid_url'];
    }
    if (!isset($cache[$url])) {
        $file = str_starts_with($url, '/posters/') ? $root . '/storage/uploads' . $url : $root . '/public' . $url;
        $size = is_file($file) ? @getimagesize($file) : false;
        $item = ['url' => $url, 'status' => $size ? 'ok' : (is_file($file) ? 'undecodable' : 'missing_file')];
        if ($size) {
            $item += ['width' => $size[0], 'height' => $size[1], 'bytes' => filesize($file),
                'sha256' => hash_file('sha256', $file), 'dhash' => differenceHash($file)];
        }
        if ($http) {
            $context = stream_context_create(['http' => ['method' => 'HEAD', 'timeout' => 3, 'ignore_errors' => true, 'follow_location' => 0]]);
            $headers = @get_headers('http://127.0.0.1:8003' . $url, false, $context);
            $item['http'] = preg_match('~^HTTP/\S+ (\d+)~', $headers[0] ?? '', $match) ? (int) $match[1] : null;
            if ($item['http'] !== 200 && $item['status'] === 'ok') {
                $item['status'] = 'http_failure';
            }
        }
        $cache[$url] = $item;
    }
    $item = $cache[$url];
    $targets = ['poster' => [600, 900], 'backdrop' => [1280, 720], 'hero' => [1920, 1080]];
    if (isset($targets[$kind], $item['width'])) {
        [$width, $height] = $targets[$kind];
        $item['below_target'] = $item['width'] < $width || $item['height'] < $height;
        $item['wrong_ratio'] = abs(($item['width'] / $item['height']) / ($width / $height) - 1) > .02;
    }
    return $item;
}

function duplicates(array $rows, string $slot): array
{
    $hashes = $members = $near = [];
    foreach ($rows as $row) {
        $asset = $row[$slot];
        if (($asset['status'] ?? '') !== 'ok' || !isset($asset['sha256'], $asset['dhash'])) {
            continue;
        }
        $hashes[$asset['sha256']][] = $row['id'];
        $members[] = [$row['id'], $asset['sha256'], $asset['dhash']];
    }
    foreach ($members as $index => [$id, $sha, $dhash]) {
        for ($prior = 0; $prior < $index; $prior++) {
            [$otherId, $otherSha, $otherHash] = $members[$prior];
            if ($sha !== $otherSha && substr_count($dhash ^ $otherHash, "\1") <= 4) {
                $near[] = [$otherId, $id];
            }
        }
    }
    return ['exact_groups' => array_values(array_filter($hashes, static fn (array $ids): bool => count($ids) > 1)),
        'near_candidates_distance_at_most_4' => $near];
}

$rich = json_decode(file_get_contents($root . '/database/seeds/rich/artwork.json'), true, 512, JSON_THROW_ON_ERROR);
$updatesPath = $root . '/config/premium-visual-assets.json';
$updates = is_file($updatesPath) ? json_decode(file_get_contents($updatesPath), true, 512, JSON_THROW_ON_ERROR) : [];
$seed = [];
foreach (json_decode(file_get_contents($root . '/database/seeds/rich/content.json'), true, 512, JSON_THROW_ON_ERROR) as $genre) {
    foreach ($genre['films'] as [$title, $synopsis]) {
        $seed[sprintf('rich-%03d', count($seed) + 1)] = ['title' => $title, 'synopsis' => $synopsis, 'genre' => $genre['genre']];
    }
}
$movies = [];
$rows = $db->query("SELECT p.ma_phim, p.ten_phim, p.mo_ta, p.poster, p.trang_thai,
    GROUP_CONCAT(t.ten_the_loai ORDER BY t.ten_the_loai SEPARATOR ' · ') AS genres
    FROM PHIM p LEFT JOIN PHIM_THE_LOAI pt USING (ma_phim) LEFT JOIN THE_LOAI t USING (ma_the_loai)
    GROUP BY p.ma_phim ORDER BY p.ma_phim")->fetchAll();
foreach ($rows as $movie) {
    $marker = $movie['poster'] ?? '';
    $source = $seed[$marker] ?? null;
    $bundled = $rich['movies'][$marker] ?? null;
    $updated = isset($updates['movies'][$marker !== '' ? $marker : 'legacy-' . $movie['ma_phim']]);
    $portrait = inspectAsset(PremiumArtwork::portrait($movie), 'poster');
    $wide = PremiumArtwork::wide($movie);
    $backdrop = inspectAsset($wide, 'backdrop');
    if ($wide === PremiumArtwork::BACKDROP) {
        $backdrop['status'] = 'generic_fallback';
    }
    $movies[] = ['id' => (int) $movie['ma_phim'], 'title' => $movie['ten_phim'], 'synopsis' => $movie['mo_ta'],
        'genres' => $movie['genres'], 'publication' => $movie['trang_thai'], 'database_poster' => $movie['poster'],
        'rich_source_id' => $source ? (int) substr($marker, 5) : null,
        'rich_identity_matches' => $source === null ? null : $source['title'] === $movie['ten_phim'] && $source['synopsis'] === $movie['mo_ta'],
        'source_kind' => $updated ? 'imagegen-premium-expansion' : ($bundled['source'] ?? null),
        'needs_scene_specific_review' => !$updated && ($bundled['source'] ?? null) === 'original-illustration',
        'poster' => $portrait, 'backdrop' => $backdrop];
}

$combos = [];
foreach ($db->query('SELECT ma_combo, ten_combo, mo_ta, hinh_anh, hoat_dong FROM COMBO ORDER BY ma_combo')->fetchAll() as $combo) {
    $original = $combo['hinh_anh'] ?? '';
    $url = method_exists(ComboImage::class, 'forCombo') ? ComboImage::forCombo($combo)['url']
        : (ComboImage::validUrl($original) ? $original : ComboImage::FALLBACK);
    $artwork = inspectAsset($url, 'combo');
    if ($url === ComboImage::fallback()['url']) {
        $artwork['status'] = 'generic_fallback';
    }
    $combos[] = ['id' => (int) $combo['ma_combo'], 'title' => $combo['ten_combo'], 'recipe' => $combo['mo_ta'],
        'active' => (int) $combo['hoat_dong'] === 1, 'database_image' => $combo['hinh_anh'], 'image' => $artwork];
}

$catalog = new Movie();
$slides = [...$catalog->featured('now'), ...$catalog->featured('soon')];
usort($slides, static fn (array $a, array $b): int => PremiumArtwork::hero($a)['priority'] <=> PremiumArtwork::hero($b)['priority']);
$banners = array_map(static fn (array $movie): array => [
    'id' => (int) $movie['ma_phim'], 'title' => $movie['ten_phim'], 'publication' => $movie['trang_thai'],
    'image' => inspectAsset(PremiumArtwork::hero($movie)['url'], 'hero'),
], array_slice($slides, 0, 7));
$variants = [];
foreach ($updates['movies'] ?? [] as $item) {
    array_push($variants, ...$item['poster'], ...$item['backdrop'], ...($item['hero'] ?? []));
}
foreach ($updates['combos'] ?? [] as $item) {
    array_push($variants, ...$item['image']);
}
foreach ($updates['campaigns'] ?? [] as $item) {
    array_push($variants, ...$item);
}
$variants = array_map(static fn (string $url): array => inspectAsset($url, 'variant'), array_values(array_unique($variants)));
$originalChecksums = ['match' => 0, 'mismatches' => []];
foreach ($rich['movies'] as $marker => $item) {
    foreach (['poster', 'backdrop', 'hero'] as $role) {
        if (!isset($item[$role])) {
            continue;
        }
        $asset = inspectAsset($item[$role]['url'], 'original');
        if (($asset['sha256'] ?? null) === $item[$role]['sha256'] && $asset['status'] === 'ok') {
            $originalChecksums['match']++;
        } else {
            $originalChecksums['mismatches'][] = ['ref' => $marker, 'role' => $role, 'asset' => $asset];
        }
    }
}
foreach ($rich['combos'] as $url => $checksum) {
    $asset = inspectAsset($url, 'original');
    if (($asset['sha256'] ?? null) === $checksum && $asset['status'] === 'ok') {
        $originalChecksums['match']++;
    } else {
        $originalChecksums['mismatches'][] = ['ref' => $url, 'role' => 'combo', 'asset' => $asset];
    }
}
$path = $root . '/public/assets/images';
$assets = ['files' => 0, 'bytes' => 0, 'folders' => []];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['svg', 'webp', 'avif', 'png', 'jpg', 'jpeg', 'gif'], true)) {
        continue;
    }
    $folder = str_replace('\\', '/', substr($file->getPath(), strlen($path) + 1)) ?: '.';
    $assets['folders'][$folder] ??= ['files' => 0, 'bytes' => 0];
    $assets['files']++;
    $assets['bytes'] += $file->getSize();
    $assets['folders'][$folder]['files']++;
    $assets['folders'][$folder]['bytes'] += $file->getSize();
}
ksort($assets['folders']);

echo json_encode(['database' => $metadata, 'http_tested' => $http, 'assets' => $assets, 'movies' => $movies,
    'combos' => $combos, 'banners' => $banners, 'promotion_counts' => $db->query('SELECT COUNT(*) total, SUM(hoat_dong) enabled FROM MA_GIAM_GIA')->fetch(),
    'currently_usable_promotions' => count((new Exhibition())->activeDiscounts(30)),
    'promotions_artwork' => inspectAsset(VisualAssets::campaign('promotions')['url'] ?? null, 'promotion'),
    'responsive_variants' => $variants, 'rich_original_manifest' => $originalChecksums,
    'duplicates' => ['poster' => duplicates($movies, 'poster'), 'backdrop' => duplicates($movies, 'backdrop'), 'combo' => duplicates($combos, 'image')],
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
