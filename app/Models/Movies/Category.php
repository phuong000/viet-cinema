<?php
declare(strict_types=1);

namespace App\Models\Movies;

use App\Core\Model;

final class Category extends Model
{
    public function all(): array
    {
        return $this->query(
            'SELECT ma_the_loai, ten_the_loai FROM THE_LOAI ORDER BY ten_the_loai, ma_the_loai'
        )->fetchAll();
    }

    public function find(string $id, bool $lock = false): ?array
    {
        $category = $this->query(
            'SELECT ma_the_loai, ten_the_loai FROM THE_LOAI WHERE ma_the_loai = CAST(? AS UNSIGNED)'
            . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        )->fetch();

        return $category === false ? null : $category;
    }

    public function lockSelected(array $ids): bool
    {
        if ($ids === []) {
            return true;
        }

        $parameters = implode(', ', array_fill(0, count($ids), 'CAST(? AS UNSIGNED)'));
        $rows = $this->query(
            "SELECT ma_the_loai FROM THE_LOAI WHERE ma_the_loai IN ($parameters) ORDER BY ma_the_loai FOR UPDATE",
            $ids
        )->fetchAll();

        return count($rows) === count($ids);
    }

    public function add(string $name): void
    {
        $this->query('INSERT INTO THE_LOAI (ten_the_loai) VALUES (?)', [$name]);
    }

    public function update(string $id, string $name): void
    {
        $this->query('UPDATE THE_LOAI SET ten_the_loai = ? WHERE ma_the_loai = CAST(? AS UNSIGNED)', [$name, $id]);
    }

    public function used(string $id): bool
    {
        return $this->query(
            'SELECT 1 FROM PHIM_THE_LOAI WHERE ma_the_loai = CAST(? AS UNSIGNED) LIMIT 1',
            [$id]
        )->fetchColumn() !== false;
    }

    public function delete(string $id): void
    {
        $this->query('DELETE FROM THE_LOAI WHERE ma_the_loai = CAST(? AS UNSIGNED)', [$id]);
    }
}
