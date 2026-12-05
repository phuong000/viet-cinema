<?php
declare(strict_types=1);

namespace App\Helpers;

final class ComboImage
{
    public const FALLBACK = '/assets/images/combo.webp';

    public static function fallback(): array
    {
        return VisualAssets::campaign('concessions') ?? VisualAssets::image(self::FALLBACK, 800, 800);
    }

    public static function forCombo(array $combo): array
    {
        $original = (string) ($combo['hinh_anh'] ?? $combo['image'] ?? '');
        $name = (string) ($combo['ten_combo'] ?? $combo['name'] ?? '');
        $description = $combo['mo_ta'] ?? $combo['description'] ?? null;
        $replacement = VisualAssets::combo($original, $name, $description);
        if ($replacement !== null) {
            return $replacement;
        }
        if (!self::validUrl($original)) {
            return self::fallback();
        }
        return VisualAssets::responsive([$original]) ?? VisualAssets::image($original, 800, 600);
    }

    public static function validUrl(string $url): bool
    {
        if (preg_match('~\A/assets/images/(?:rich/combos/(?:0[1-9]|1[0-9]|20)|combos/[a-z0-9_-]+)\.webp\z~D', $url) === 1) {
            return VisualAssets::isBundledPath($url);
        }
        if (strlen($url) > 2048 || !str_starts_with($url, 'https://')
            || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);
        return is_array($parts) && isset($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) && !str_contains($url, '\\');
    }
}
