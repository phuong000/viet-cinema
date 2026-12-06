<?php
declare(strict_types=1);

namespace App\Helpers;

final class VietnameseSearch
{
    public static function like(string $field): string
    {
        return "REPLACE(LOWER($field), 'đ', 'd') COLLATE utf8mb4_0900_ai_ci LIKE ? ESCAPE '!'";
    }

    public static function contains(string $value): string
    {
        return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_', 'đ' => 'd', 'Đ' => 'D']) . '%';
    }
}
