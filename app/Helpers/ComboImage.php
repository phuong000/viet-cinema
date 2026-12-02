<?php
declare(strict_types=1);

namespace App\Helpers;

final class ComboImage
{
    public const FALLBACK = '/assets/images/combo.webp';

    public static function validUrl(string $url): bool
    {
        if (strlen($url) > 2048 || !str_starts_with($url, 'https://')
            || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);
        return is_array($parts) && isset($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) && !str_contains($url, '\\');
    }
}
