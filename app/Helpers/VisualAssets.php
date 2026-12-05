<?php
declare(strict_types=1);

namespace App\Helpers;

final class VisualAssets
{
    public static function movie(array $movie, string $role): ?array
    {
        $catalog = self::catalog();
        $marker = $movie['poster'] ?? '';
        $id = $movie['ma_phim'] ?? $movie['id'] ?? '';
        $item = $catalog['movies'][$marker] ?? $catalog['movies']['legacy-' . $id] ?? null;
        if ($item === null || $item['title'] !== ($movie['ten_phim'] ?? $movie['name'] ?? null)) {
            return null;
        }
        return self::responsive($item[$role] ?? []);
    }

    public static function combo(string $source, string $name, ?string $description): ?array
    {
        $item = self::catalog()['combos'][$source] ?? null;
        if ($item === null || $item['title'] !== $name || $item['description'] !== $description) {
            return null;
        }
        return self::responsive($item['image']);
    }

    public static function campaign(string $name): ?array
    {
        return self::responsive(self::catalog()['campaigns'][$name] ?? []);
    }

    public static function image(string $url, int $width, int $height): array
    {
        return ['url' => $url, 'width' => $width, 'height' => $height, 'srcset' => null];
    }

    public static function responsive(array $images): ?array
    {
        static $dimensions = [];
        $candidates = [];
        foreach ($images as $url) {
            if (!array_key_exists($url, $dimensions)) {
                $dimensions[$url] = self::isBundledPath($url) ? @getimagesize(dirname(__DIR__, 2) . '/public' . $url) : false;
            }
            if ($dimensions[$url]) {
                [$width, $height] = $dimensions[$url];
                $candidates[$width] = self::image($url, $width, $height);
            }
        }
        if ($candidates === []) {
            return null;
        }
        ksort($candidates);
        $image = end($candidates);
        if (count($candidates) > 1) {
            $image['srcset'] = implode(', ', array_map(static fn (array $candidate): string =>
                $candidate['url'] . ' ' . $candidate['width'] . 'w', $candidates));
        }
        return $image;
    }

    public static function isBundledPath(string $url): bool
    {
        return preg_match('~\A/assets/images/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.webp\z~D', $url) === 1
            && is_file(dirname(__DIR__, 2) . '/public' . $url);
    }

    private static function catalog(): array
    {
        static $catalog;
        $file = dirname(__DIR__, 2) . '/config/premium-visual-assets.json';
        return $catalog ??= is_file($file) ? json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) : [];
    }
}
