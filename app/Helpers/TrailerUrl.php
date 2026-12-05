<?php
declare(strict_types=1);

namespace App\Helpers;

final class TrailerUrl
{
    public static function publicLink(?string $url): ?string
    {
        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false
            || preg_match('~\Ahttps://(?:(?:www\.|m\.)?youtube\.com/(?:watch\?v=|embed/|shorts/)'
                . '|youtu\.be/)[A-Za-z0-9_-]{11}(?:[?&#].*)?\z~D', $url) !== 1) {
            return null;
        }
        return $url;
    }
}
