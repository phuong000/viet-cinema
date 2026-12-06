<?php
declare(strict_types=1);

namespace App\Services\Admin;

final class ListLocation
{
    public static function url(string $path, array $query): string
    {
        return $path . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    public static function back(string $fallback): string
    {
        $value = $_GET['return'] ?? null;
        if (!is_string($value) || strlen($value) > 2048 || preg_match('/[\x00-\x20\x7f\\\\#]/', $value)) {
            return $fallback;
        }
        $path = explode('?', $value, 2)[0];
        if ($path === $fallback || ($path === '/admin/seats'
            && preg_match('~\A/admin/rooms/[0-9]+/seats\z~D', $fallback))) {
            return $value;
        }
        return $fallback;
    }

    public static function carry(string $target, string $fallback): string
    {
        $back = self::back($fallback);
        return $back === $fallback ? $target : self::url($target, ['return' => $back]);
    }
}
