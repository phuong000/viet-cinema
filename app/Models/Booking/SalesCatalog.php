<?php
declare(strict_types=1);

namespace App\Models\Booking;

use App\Core\Model;

final class SalesCatalog extends Model
{
    private const RESOURCES = [
        'combos' => ['COMBO', 'ma_combo', 'ten_combo', ['ten_combo', 'mo_ta', 'gia', 'hinh_anh', 'hoat_dong']],
        'discounts' => ['MA_GIAM_GIA', 'ma_giam_gia', 'ma_code',
            ['ma_code', 'loai_giam', 'gia_tri_giam', 'han_su_dung', 'so_lan_toi_da', 'hoat_dong']],
    ];

    public function listing(string $resource, string $search, int $page): array
    {
        [$table, $id, $field] = self::RESOURCES[$resource];
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $offset = ($page - 1) * 25;
        return $this->query(
            "SELECT * FROM $table WHERE $field LIKE ? ESCAPE '!' ORDER BY $field, $id LIMIT 26 OFFSET $offset",
            [$term]
        )->fetchAll();
    }

    public function find(string $resource, string $id): ?array
    {
        [$table, $key] = self::RESOURCES[$resource];
        return $this->query("SELECT * FROM $table WHERE $key = CAST(? AS UNSIGNED)", [$id])->fetch() ?: null;
    }

    public function save(string $resource, ?string $id, array $values): void
    {
        [$table, $key, , $fields] = self::RESOURCES[$resource];
        $parameters = array_map(static fn (string $field) => $values[$field], $fields);
        $columns = implode(', ', $fields);
        $markers = implode(', ', array_fill(0, count($fields), '?'));
        if ($id === null) {
            $this->query("INSERT INTO $table ($columns) VALUES ($markers)", $parameters);
            return;
        }
        $assignments = implode(', ', array_map(static fn (string $field): string => "$field = ?", $fields));
        $this->query("UPDATE $table SET $assignments WHERE $key = CAST(? AS UNSIGNED)", [...$parameters, $id]);
    }

    public function delete(string $resource, string $id): void
    {
        [$table, $key] = self::RESOURCES[$resource];
        $this->query("DELETE FROM $table WHERE $key = CAST(? AS UNSIGNED)", [$id]);
    }
}
