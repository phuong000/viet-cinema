<?php
declare(strict_types=1);

namespace App\Helpers;

final class UnsignedId
{
    public static function valid(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/\A[1-9][0-9]{0,19}\z/', $value) === 1
            && (strlen($value) < 20 || strcmp($value, '18446744073709551615') <= 0);
    }
}
