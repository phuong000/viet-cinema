<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Services\Movies\PosterStorage;

final class PremiumArtwork
{
    private const DIRECTORY = '/assets/images/premium/';
    public const BACKDROP = '/assets/images/cinema-backdrop.webp';
    public const LOGO = '/assets/images/brand/viet-cinema-logo-dark.svg';
    public const ICON = '/assets/images/brand/viet-cinema-icon.svg';
    private const TITLE_ART = [
        'Rạp chiếu ven sông' => [9, 'hero-canal'],
        'Khu vườn bí mật' => [1, 'hero-night'],
        'Bờ sông có tiếng hát' => [9, 'hero-canal'],
        'Bức thư sau mưa' => [1, 'hero-night'],
        'Chìa khóa mùa hạ' => [8, null],
        'Nhịp cầu tre' => [6, null],
        'Bên dưới mặt hồ' => [7, null],
        'Dấu chân cát' => [5, null],
        'Bản đồ mây' => [3, null],
        'Người trồng sao' => [4, null],
        'Tiếng chuông xa' => [2, null],
        'Gió qua hiên' => [3, null],
    ];

    public static function hero(array $movie): array
    {
        $small = self::rich($movie, 'backdrop');
        $large = self::rich($movie, 'hero');
        if ($small === null && $large === null) {
            [, $feature] = self::art($movie);
            $large = $feature === null ? null : self::asset("$feature.webp");
            $small = $feature === null ? null : self::asset("$feature-768.webp");
        }
        $image = VisualAssets::movie($movie, 'hero')
            ?? VisualAssets::responsive(array_filter([$small, $large]))
            ?? self::wideSet($movie);
        return $image + ['priority' => $large === null ? 1 : 0];
    }

    public static function wide(array $movie): string
    {
        return self::wideSet($movie)['url'];
    }

    public static function portrait(array $movie): ?string
    {
        return self::portraitSet($movie)['url'] ?? null;
    }

    public static function wideSet(array $movie): array
    {
        [$index] = self::art($movie);
        $original = self::rich($movie, 'backdrop') ?? ($index === null ? null : self::asset("still-$index.webp"));
        return VisualAssets::movie($movie, 'backdrop')
            ?? VisualAssets::responsive([$original ?? self::BACKDROP])
            ?? VisualAssets::image(self::BACKDROP, 1280, 720);
    }

    public static function portraitSet(array $movie): ?array
    {
        [$index] = self::art($movie);
        $upload = PosterStorage::url($movie['poster'] ?? null);
        if ($upload !== null) {
            return VisualAssets::image($upload, 600, 900);
        }
        $original = self::rich($movie, 'poster') ?? ($index === null ? null : self::asset("poster-$index.webp"));
        return VisualAssets::movie($movie, 'poster') ?? VisualAssets::responsive($original === null ? [] : [$original]);
    }

    private static function art(array $movie): array
    {
        $named = self::TITLE_ART[$movie['ten_phim'] ?? $movie['name'] ?? ''] ?? null;
        if ($named !== null) {
            return $named;
        }
        $poster = $movie['poster'] ?? '';
        if (preg_match('/\Apremium-demo-([1-9])\z/D', $poster, $match)) {
            return [(int) $match[1], null];
        }
        return [null, null];
    }

    private static function rich(array $movie, string $variant): ?string
    {
        $ref = $movie['poster'] ?? '';
        if (preg_match('/\Arich-(?:00[1-9]|0[1-9][0-9]|1[0-9]{2}|2[0-3][0-9]|240)\z/D', $ref) !== 1) {
            return null;
        }
        return self::asset("$ref-$variant.webp", '/assets/images/rich/');
    }

    private static function asset(string $name, string $directory = self::DIRECTORY): ?string
    {
        static $available = [];
        $url = $directory . $name;
        $available[$url] ??= is_file(dirname(__DIR__, 2) . '/public' . $url);
        return $available[$url] ? $url : null;
    }
}
