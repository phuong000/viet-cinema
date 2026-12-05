<?php
declare(strict_types=1);

namespace VietCinema\RichCatalog\Art;

use GdImage;
use RuntimeException;
use const VietCinema\RichCatalog\COMBOS;
use function VietCinema\RichCatalog\content;

require_once __DIR__ . '/rich-plan.php';

const ROOT = __DIR__ . '/../..';
const ART = ROOT . '/public/assets/images/rich';
const SOURCE = __DIR__ . '/rich/sources';
const FONT = ROOT . '/public/assets/fonts/plus-jakarta-sans.ttf';
const PALETTES = [
    [[17, 24, 45], [112, 44, 43], [255, 127, 73]], [[16, 44, 60], [33, 103, 113], [229, 197, 113]],
    [[14, 17, 30], [64, 42, 74], [230, 72, 79]], [[44, 33, 58], [165, 74, 94], [255, 210, 136]],
    [[12, 60, 64], [48, 129, 107], [250, 178, 69]], [[30, 47, 91], [85, 107, 167], [247, 146, 175]],
    [[16, 22, 58], [58, 56, 130], [113, 231, 240]], [[34, 39, 47], [113, 91, 79], [236, 175, 119]],
    [[14, 26, 48], [26, 110, 126], [217, 65, 109]], [[42, 64, 101], [166, 108, 94], [240, 196, 148]],
    [[23, 26, 38], [80, 73, 64], [242, 167, 77]], [[24, 29, 74], [83, 48, 110], [226, 193, 139]],
];
const TILES = [
    'rich-001' => [0, 0], 'rich-021' => [0, 1], 'rich-041' => [0, 2], 'rich-061' => [0, 3],
    'rich-081' => [0, 4], 'rich-101' => [0, 5], 'rich-121' => [0, 6], 'rich-141' => [0, 7], 'rich-161' => [0, 8],
    'rich-181' => [1, 0], 'rich-201' => [1, 1], 'rich-221' => [1, 2], 'rich-002' => [1, 3], 'rich-062' => [1, 4],
    'rich-082' => [1, 5], 'rich-122' => [1, 6], 'rich-042' => [1, 7], 'rich-022' => [1, 8],
];

function palette(GdImage $surface, array $value, int $alpha = 0): int
{
    return imagecolorallocatealpha($surface, max(0, min(255, (int) $value[0])), max(0, min(255, (int) $value[1])),
        max(0, min(255, (int) $value[2])), $alpha);
}

function mix(array $from, array $to, float $ratio): array
{
    return array_map(static fn (int $x, int $y): int => (int) round($x + ($y - $x) * $ratio), $from, $to);
}

function cover(GdImage $input, int $w, int $h, float $anchor = .58): GdImage
{
    $iw = imagesx($input);
    $ih = imagesy($input);
    $scale = max($w / $iw, $h / $ih);
    $cropW = (int) round($w / $scale);
    $cropH = (int) round($h / $scale);
    $output = imagecreatetruecolor($w, $h);
    imagecopyresampled($output, $input, 0, 0, (int) round(($iw - $cropW) * $anchor), (int) round(($ih - $cropH) * .4),
        $w, $h, $cropW, $cropH);
    return $output;
}

function atlasTile(GdImage $source, int $index): GdImage
{
    $left = (int) round(($index % 3) * imagesx($source) / 3) + 2;
    $right = (int) round((1 + $index % 3) * imagesx($source) / 3) - 2;
    $top = (int) round(intdiv($index, 3) * imagesy($source) / 3) + 2;
    $bottom = (int) round((intdiv($index, 3) + 1) * imagesy($source) / 3) - 2;
    $tile = imagecrop($source, ['x' => $left, 'y' => $top, 'width' => $right - $left, 'height' => $bottom - $top]);
    if ($tile === false) {
        throw new RuntimeException('Unable to crop source artwork.');
    }
    return $tile;
}

function background(int $w, int $h, int $number, int $genre): GdImage
{
    mt_srand($number * 8831 + $w * 7);
    [$night, $sky, $light] = PALETTES[$genre];
    $shift = [mt_rand(-18, 24), mt_rand(-22, 24), mt_rand(-22, 30)];
    $sky = array_map(static fn (int $channel, int $variant): int => $channel + $variant, $sky, $shift);
    $light = array_map(static fn (int $channel, int $variant): int => $channel + $variant, $light, $shift);
    $im = imagecreatetruecolor($w, $h);
    $horizon = (int) ($h * mt_rand(43, 65) / 100);
    $cx = (int) ($w * mt_rand(55, 80) / 100);
    $cy = (int) ($h * mt_rand(18, 48) / 100);
    for ($y = 0; $y < $h; $y++) {
        $ratio = $y < $horizon ? $y / $horizon : 1 - ($y - $horizon) / ($h - $horizon);
        imageline($im, 0, $y, $w, $y, palette($im, mix($night, $sky, sqrt($ratio))));
    }
    $orb = (int) ($h * mt_rand(8, 21) / 100);
    for ($halo = 7; $halo >= 1; $halo--) {
        $diameter = $orb + $halo * (int) ($h * .07);
        imagefilledellipse($im, $cx, $cy, $diameter, $diameter, palette($im, $light, 113 + $halo));
    }
    imagefilledellipse($im, $cx, $cy, $orb, $orb, palette($im, $light, 16));

    for ($layer = 0; $layer < 5; $layer++) {
        $line = $horizon - (int) ($h * .16) + $layer * (int) ($h * .052);
        $points = [];
        for ($x = -24; $x <= $w + 48; $x += 24) {
            $ridge = (int) (sin($x / ($w / (5 + $layer)) + $number + $layer) * ($h * .045));
            $points[] = $x;
            $points[] = $line + $ridge + mt_rand(-14, 14);
        }
        array_push($points, $w + 48, $h, -24, $h);
        imagefilledpolygon($im, $points, palette($im, mix($sky, $night, .45 + $layer * .09)));
    }

    if (in_array($genre, [0, 8, 10], true)) {
        for ($x = 3; $x < $w; $x += mt_rand(13, 32)) {
            $width = mt_rand(10, 31);
            $roof = $horizon - mt_rand(8, (int) ($h * .35));
            imagefilledrectangle($im, $x, $roof, $x + $width, $horizon + 24, palette($im, mix($night, $sky, .23)));
            for ($ky = $roof + 5; $ky < $horizon + 14; $ky += 8) {
                if (mt_rand(0, 3) !== 0) {
                    imagefilledrectangle($im, $x + 3, $ky, $x + (int) ($width * .66), $ky + 1,
                        palette($im, mt_rand(0, 1) ? $light : [98, 170, 183], mt_rand(60, 99)));
                }
            }
        }
        imageline($im, $cx, $horizon - 22, (int) ($w * .42), $h, palette($im, $light, 32));
        imageline($im, $cx + 7, $horizon - 22, (int) ($w * .82), $h, palette($im, $light, 81));
    } elseif (in_array($genre, [6, 11], true)) {
        for ($orbit = 0; $orbit < 5; $orbit++) {
            imageellipse($im, $cx, $cy, $orb * (2 + $orbit), (int) ($orb * (.65 + $orbit * .35)),
                palette($im, $light, 48 + $orbit * 10));
        }
        $spires = mt_rand(3, 8);
        for ($i = 0; $i < $spires; $i++) {
            $x = (int) ($w * (0.45 + mt_rand(0, 45) / 100));
            $s = mt_rand(12, (int) ($h * .28));
            imagefilledpolygon($im, [$x - 6, $horizon + 102, $x, $horizon + 10 - $s, $x + mt_rand(8, 20), $horizon + 102], palette($im, $night, 14));
            imageline($im, $x, $horizon + 12 - $s, $x, $horizon + 39, palette($im, $light, 32));
        }
    } elseif ($genre === 2 || $genre === 7) {
        $base = $horizon + (int) (.18 * $h);
        $s = (int) (.22 * $h);
        imagefilledpolygon($im, [$cx-$s, $base, $cx-$s, $base-$s, $cx-($s*1.27), $base-$s,
            $cx, $base-(int) ($s*1.7), $cx+(int) ($s*1.27), $base-$s, $cx+$s, $base-$s, $cx+$s, $base], palette($im, $night, 12));
        imagefilledrectangle($im, $cx - 6, $base - (int) ($s * .75), $cx + 6, $base, palette($im, $light, 25));
        imageline($im, $cx - $s, $base - $s, $cx + $s, $base - $s, palette($im, $light, 83));
    } else {
        for ($ripple = 0; $ripple < 38; $ripple++) {
            $x = mt_rand(0, $w);
            $y = mt_rand($horizon + 8, $h - 5);
            imageline($im, $x, $y, $x + mt_rand(3, 40), $y, palette($im, $light, mt_rand(85, 122)));
        }
        $figures = 1 + $number % 3;
        for ($i = 0; $i < $figures; $i++) {
            $x = $cx - 20 + $i * mt_rand(11, 37);
            $base = (int) ($h * .73);
            $size = mt_rand(10, 22);
            imagefilledellipse($im, $x, $base - $size * 2, (int) ($size * .62), (int) ($size * .7), palette($im, $night));
            imagefilledpolygon($im, [$x - 3, $base - $size * 2 + 5, $x - $size, $base, $x + $size, $base, $x + 5, $base - $size * 2 + 4], palette($im, $night));
        }
    }
    for ($i = 0; $i < (int) ($w * $h / 28); $i++) {
        $x = mt_rand(0, $w - 1);
        $y = mt_rand(0, $h - 1);
        imagesetpixel($im, $x, $y, palette($im, mt_rand(0, 1) ? [242, 216, 176] : [5, 8, 16], mt_rand(107, 124)));
    }
    return $im;
}

function title(GdImage $canvas, string $text, string $genre): void
{
    $width = imagesx($canvas);
    $height = imagesy($canvas);
    for ($y = (int) ($height * .49); $y < $height; $y++) {
        $fade = ($y / $height - .49) / .51;
        imageline($canvas, 0, $y, $width, $y, palette($canvas, [5, 7, 14], 127 - (int) (119 * $fade)));
    }
    $lines = [];
    $line = '';
    $size = 24;
    foreach (explode(' ', $text) as $word) {
        $candidate = trim("$line $word");
        $box = imagettfbbox($size, 0, FONT, $candidate);
        if ($box[2] - $box[0] > $width - 44 && $line !== '') {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $candidate;
        }
    }
    $lines[] = $line;
    $y = $height - 52 - (count($lines) - 1) * 40;
    imageline($canvas, 22, $y - 32, 68, $y - 32, palette($canvas, [250, 180, 98]));
    foreach ($lines as $line) {
        imagettftext($canvas, $size, 0, 22, $y, palette($canvas, [246, 246, 242]), FONT, $line);
        $y += 40;
    }
    imagettftext($canvas, 11, 0, 22, $height - 18, palette($canvas, [249, 195, 124]), FONT, $genre);
}

function save(GdImage $image, string $url, int $quality = 79): array
{
    $path = ROOT . '/public' . $url;
    if (!imagewebp($image, $path, $quality) || filesize($path) < 1000) {
        throw new RuntimeException("Could not encode artwork: $url");
    }
    return ['url' => $url, 'sha256' => hash_file('sha256', $path)];
}

function combo(int $index): GdImage
{
    $im = background(400, 250, 500 + $index, [3, 4, 6, 8, 9][$index % 5]);
    $visible = 1 + intdiv($index, 7);
    $light = [246, 188, 106];
    for ($cup = 0; $cup < $visible; $cup++) {
        $cx = 160 + $cup * 44 + $index % 9;
        $height = 96 + ($index + $cup * 3) % 23;
        $color = mix($light, PALETTES[$index % 12][2], .5);
        imagefilledellipse($im, $cx, 206, 95, 18, palette($im, [8, 9, 13], 32));
        imagefilledpolygon($im, [$cx-40, 195-$height, $cx+39, 195-$height, $cx+27, 201, $cx-26, 201], palette($im, $color));
        for ($stripe = -29; $stripe <= 29; $stripe += 13) {
            imageline($im, $cx + $stripe, 195 - $height, $cx + (int) ($stripe * .7), 200, palette($im, [108, 31, 39], 31));
        }
        for ($kernel = 0; $kernel < 54; $kernel++) {
            $x = $cx + mt_rand(-38, 37);
            $y = 195 - $height - mt_rand(0, 23);
            imagefilledellipse($im, $x, $y, mt_rand(6, 12), mt_rand(4, 10), palette($im, mt_rand(0, 1) ? [255, 226, 144] : [207, 130, 67]));
        }
    }
    $ice = 53 + $index % 14;
    imagefilledpolygon($im, [76, 118, 124, 118, 116, 203, 83, 203], palette($im, [97, $ice + 85, 145], 8));
    for ($i = 0; $i < 5; $i++) {
        imagerectangle($im, 81 + $i * 6, 133 + $i * 5, 90 + $i * 6, 145 + $i * 5, palette($im, [210, 235, 228], 52));
    }
    imageline($im, 104, 143, 112 + $index % 8, 83, palette($im, [244, 205, 152]));
    return $im;
}

function main(array $arguments): void
{
    if (!extension_loaded('gd') || !function_exists('imagewebp') || !function_exists('imagettftext')) {
        throw new RuntimeException('PHP GD with WebP and FreeType is required.');
    }
    foreach ([ART . '/combos', SOURCE] as $directory) {
        if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
            throw new RuntimeException('Could not create the Rich Catalog media directory.');
        }
    }
    $names = ['worlds', 'more'];
    if (count($arguments) === 3) {
        foreach ($names as $index => $name) {
            $source = imagecreatefrompng($arguments[$index + 1]);
            if ($source === false || !imagewebp($source, SOURCE . "/$name.webp", 92)) {
                throw new RuntimeException('The source contact sheet is invalid.');
            }
        }
    } elseif (count($arguments) !== 1) {
        throw new RuntimeException('Pass both ImageGen PNG inputs, or reuse the saved source sheets.');
    }
    $sheets = array_map(static fn (string $name): GdImage => imagecreatefromwebp(SOURCE . "/$name.webp"), $names);
    $manifest = ['license' => 'Created for Viet Cinema as original demo artwork. No third-party film stills or stock imagery.',
        'atlas' => ['worlds.webp', 'more.webp'], 'installer_requires_generation' => false, 'movies' => [], 'combos' => []];
    $heroReuse = ['Khu vườn bí mật' => 'hero-night.webp', 'Bờ sông có tiếng hát' => 'hero-canal.webp'];
    foreach (content() as $index => $film) {
        $ref = $film['ref'];
        $prefix = '/assets/images/rich/' . $ref;
        $input = null;
        $source = 'original-illustration';
        $tile = null;
        if (isset($heroReuse[$film['name']])) {
            $source = 'original-premium-imagegen';
            $input = imagecreatefromwebp(ROOT . '/public/assets/images/premium/' . $heroReuse[$film['name']]);
        } elseif (isset(TILES[$ref])) {
            [$atlas, $tile] = TILES[$ref];
            $source = 'original-rich-imagegen';
            $input = atlasTile($sheets[$atlas], $tile);
        }
        $poster = $input === null ? background(320, 480, $index + 1, $film['genre_index']) : cover($input, 320, 480, .61);
        title($poster, $film['name'], $film['genre']);
        $wide = $input === null ? background(640, 360, $index + 1, $film['genre_index']) : cover($input, 640, 360);
        $entry = ['source' => $source, 'poster' => save($poster, "$prefix-poster.webp"),
            'backdrop' => save($wide, "$prefix-backdrop.webp")];
        if ($input !== null) {
            $entry['hero'] = save(cover($input, 1280, 720), "$prefix-hero.webp", 82);
        }
        if ($tile !== null) {
            $entry['source_sheet'] = $names[$atlas] . '.webp';
            $entry['tile'] = $tile + 1;
        }
        $manifest['movies'][$ref] = $entry;
    }
    foreach (COMBOS as $index => [$name]) {
        $url = sprintf('/assets/images/rich/combos/%02d.webp', $index + 1);
        $manifest['combos'][$url] = save(combo($index), $url)['sha256'];
    }
    file_put_contents(__DIR__ . '/rich/artwork.json', json_encode($manifest,
        JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
    echo 'Rendered ' . count($manifest['movies']) . ' original film pairs and ' . count($manifest['combos']) . ' original combo images.\n';
}

main($argv);
