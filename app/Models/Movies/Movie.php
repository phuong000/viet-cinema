<?php
declare(strict_types=1);

namespace App\Models\Movies;

use App\Core\Model;

final class Movie extends Model
{
    private const PAGE_SIZE = 12;

    public const SCREENING_STATUSES = ['now' => 'Đang chiếu', 'soon' => 'Sắp chiếu'];
    private const LOCAL_TODAY = 'DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)';

    public function page(string $search, ?string $category, int $requestedPage, bool $public, string $screening = ''): array
    {
        $conditions = $public ? ["p.trang_thai = 'PUBLISHED'"] : [];
        $values = [];
        if ($public && isset(self::SCREENING_STATUSES[$screening])) {
            $conditions[] = self::screeningCondition($screening);
        }
        if ($search !== '') {
            $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(p.ten_phim LIKE ? ESCAPE '!' OR p.dao_dien LIKE ? ESCAPE '!' OR EXISTS (
                SELECT 1 FROM PHIM_THE_LOAI s JOIN THE_LOAI t USING (ma_the_loai)
                WHERE s.ma_phim = p.ma_phim AND t.ten_the_loai LIKE ? ESCAPE '!'
            ))";
            array_push($values, $like, $like, $like);
        }
        if ($category !== null) {
            $conditions[] = 'EXISTS (SELECT 1 FROM PHIM_THE_LOAI f
                WHERE f.ma_phim = p.ma_phim AND f.ma_the_loai = CAST(? AS UNSIGNED))';
            $values[] = $category;
        }

        $from = ' FROM PHIM p' . ($conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions));
        $total = (int) $this->query('SELECT COUNT(*)' . $from, $values)->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $limit = self::PAGE_SIZE;
        $movies = $this->query(
            'SELECT p.ma_phim, p.ten_phim, p.thoi_luong, p.ngay_khoi_chieu, p.gioi_han_tuoi, p.poster, p.trang_thai'
            . $from . " ORDER BY p.ngay_khoi_chieu DESC, p.ma_phim DESC LIMIT $limit OFFSET $offset",
            $values
        )->fetchAll();

        return ['movies' => $this->withCategories($movies), 'page' => $page, 'pages' => $pages, 'total' => $total];
    }

    public function featured(string $screening): array
    {
        $condition = self::screeningCondition($screening);
        $order = $screening === 'soon' ? 'ASC' : 'DESC';
        return $this->withCategories($this->query(
            "SELECT p.ma_phim, p.ten_phim, p.thoi_luong, p.ngay_khoi_chieu, p.gioi_han_tuoi, p.mo_ta, p.poster
            FROM PHIM p WHERE p.trang_thai = 'PUBLISHED' AND $condition
            ORDER BY p.ngay_khoi_chieu $order, p.ma_phim DESC LIMIT 12"
        )->fetchAll());
    }

    private static function screeningCondition(string $screening): string
    {
        $today = self::LOCAL_TODAY;
        return $screening === 'soon' ? "p.ngay_khoi_chieu > $today"
            : "p.ngay_khoi_chieu <= $today AND (p.ngay_ket_thuc IS NULL OR p.ngay_ket_thuc >= $today)";
    }

    public function related(string $id): array
    {
        return $this->withCategories($this->query(
            "SELECT p.ma_phim, p.ten_phim, p.thoi_luong, p.ngay_khoi_chieu, p.gioi_han_tuoi, p.poster
             FROM PHIM p
             JOIN PHIM_THE_LOAI l ON l.ma_phim = p.ma_phim
             JOIN PHIM_THE_LOAI source ON source.ma_the_loai = l.ma_the_loai
             WHERE source.ma_phim = CAST(? AS UNSIGNED) AND p.ma_phim <> source.ma_phim
                AND p.trang_thai = 'PUBLISHED'
             GROUP BY p.ma_phim ORDER BY COUNT(*) DESC, p.ngay_khoi_chieu DESC, p.ma_phim DESC LIMIT 6",
            [$id]
        )->fetchAll());
    }

    public function find(string $id, bool $public = false, bool $lock = false): ?array
    {
        $movie = $this->query(
            'SELECT ma_phim, ten_phim, thoi_luong, ngay_khoi_chieu, gioi_han_tuoi, dao_dien,
                dien_vien, mo_ta, poster, trang_thai, ngay_ket_thuc
             FROM PHIM WHERE ma_phim = CAST(? AS UNSIGNED)'
            . ($public ? " AND trang_thai = 'PUBLISHED'" : '') . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        )->fetch();

        return $movie === false ? null : $movie;
    }

    public function categories(string $id): array
    {
        return $this->query(
            'SELECT t.ma_the_loai, t.ten_the_loai FROM PHIM_THE_LOAI l JOIN THE_LOAI t USING (ma_the_loai)
             WHERE l.ma_phim = CAST(? AS UNSIGNED) ORDER BY t.ten_the_loai, t.ma_the_loai',
            [$id]
        )->fetchAll();
    }

    private function withCategories(array $movies): array
    {
        if ($movies === []) {
            return [];
        }

        $markers = implode(', ', array_fill(0, count($movies), 'CAST(? AS UNSIGNED)'));
        $rows = $this->query(
            "SELECT l.ma_phim, t.ma_the_loai, t.ten_the_loai
            FROM PHIM_THE_LOAI l JOIN THE_LOAI t USING (ma_the_loai)
            WHERE l.ma_phim IN ($markers) ORDER BY t.ten_the_loai, t.ma_the_loai",
            array_column($movies, 'ma_phim')
        )->fetchAll();
        $byMovie = [];
        foreach ($rows as $row) {
            $byMovie[(string) $row['ma_phim']][] = $row;
        }
        foreach ($movies as &$movie) {
            $movie['categories'] = $byMovie[(string) $movie['ma_phim']] ?? [];
        }

        return $movies;
    }

    public function insert(array $fields, ?string $poster): void
    {
        $this->query(
            'INSERT INTO PHIM (ten_phim, thoi_luong, ngay_khoi_chieu, gioi_han_tuoi, dao_dien, dien_vien,
                mo_ta, trang_thai, ngay_ket_thuc, poster) VALUES (:ten_phim, :thoi_luong, :ngay_khoi_chieu,
                :gioi_han_tuoi, :dao_dien, :dien_vien, :mo_ta, :trang_thai, :ngay_ket_thuc, :poster)',
            $fields + ['poster' => $poster]
        );
    }

    public function update(string $id, array $fields, ?string $poster): void
    {
        $this->query(
            'UPDATE PHIM SET ten_phim = :ten_phim, thoi_luong = :thoi_luong, ngay_khoi_chieu = :ngay_khoi_chieu,
                gioi_han_tuoi = :gioi_han_tuoi, dao_dien = :dao_dien, dien_vien = :dien_vien,
                mo_ta = :mo_ta, trang_thai = :trang_thai, ngay_ket_thuc = :ngay_ket_thuc, poster = :poster
             WHERE ma_phim = CAST(:id AS UNSIGNED)',
            $fields + ['poster' => $poster, 'id' => $id]
        );
    }

    public function replaceCategories(string $id, array $categories): void
    {
        $this->query('DELETE FROM PHIM_THE_LOAI WHERE ma_phim = CAST(? AS UNSIGNED)', [$id]);
        foreach ($categories as $category) {
            $this->query(
                'INSERT INTO PHIM_THE_LOAI (ma_phim, ma_the_loai) VALUES (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED))',
                [$id, $category]
            );
        }
    }

    public function hasHistory(string $id): bool
    {
        return (int) $this->query(
            'SELECT EXISTS (SELECT 1 FROM SUAT_CHIEU WHERE ma_phim = CAST(? AS UNSIGNED))
                OR EXISTS (SELECT 1 FROM DANH_GIA WHERE ma_phim = CAST(? AS UNSIGNED))',
            [$id, $id]
        )->fetchColumn() === 1;
    }

    public function delete(string $id): void
    {
        $this->query('DELETE FROM PHIM WHERE ma_phim = CAST(? AS UNSIGNED)', [$id]);
    }

    public function referencesPoster(string $name, bool $public = false): bool
    {
        return $this->query(
            'SELECT 1 FROM PHIM WHERE poster = ?' . ($public ? " AND trang_thai = 'PUBLISHED'" : '') . ' LIMIT 1',
            [$name]
        )->fetchColumn() !== false;
    }
}
