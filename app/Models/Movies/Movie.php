<?php
declare(strict_types=1);

namespace App\Models\Movies;

use App\Core\Model;
use App\Helpers\CinemaDates;
use App\Helpers\VietnameseSearch;

final class Movie extends Model
{
    private const PAGE_SIZE = 12;

    public const SCREENING_STATUSES = CinemaDates::SCREENING;
    public const SORTS = ['release' => 'Ngày công chiếu mới nhất', 'name' => 'Tên phim A–Z',
        'rating' => 'Điểm đánh giá cao nhất', 'popular' => 'Nhiều vé hợp lệ trong 30 ngày'];
    private const LIST_FIELDS = 'p.ma_phim, p.ten_phim, p.thoi_luong, p.ngay_khoi_chieu, p.ngay_ket_thuc,
        p.gioi_han_tuoi, p.poster, p.trang_thai, p.trailer, p.mo_ta, ' . CinemaDates::SCREENING_SQL . ' AS screening';
    private const TICKETS = "(SELECT COUNT(*) FROM SUAT_CHIEU s JOIN DON_DAT_VE o USING (ma_suat)
        JOIN VE_XEM_PHIM v USING (ma_don) WHERE s.ma_phim = p.ma_phim AND o.trang_thai = 'CONFIRMED'
        AND v.trang_thai IN ('ISSUED', 'USED') AND v.ngay_phat_hanh BETWEEN UTC_TIMESTAMP(6) - INTERVAL 30 DAY AND UTC_TIMESTAMP(6))";

    public function page(string $search, ?string $category, int $requestedPage, bool $public, string $screening = '',
        array $filters = []): array
    {
        $conditions = $public ? ["p.trang_thai = 'PUBLISHED'"] : [];
        $values = [];
        if ($public && isset(self::SCREENING_STATUSES[$screening])) {
            $conditions[] = '(' . CinemaDates::SCREENING_SQL . ') = ?';
            $values[] = $screening;
        }
        if ($search !== '') {
            $like = VietnameseSearch::contains($search);
            $title = VietnameseSearch::like('p.ten_phim');
            $director = VietnameseSearch::like('p.dao_dien');
            $genre = VietnameseSearch::like('t.ten_the_loai');
            $conditions[] = "($title OR $director OR EXISTS (
                SELECT 1 FROM PHIM_THE_LOAI s JOIN THE_LOAI t USING (ma_the_loai)
                WHERE s.ma_phim = p.ma_phim AND $genre
            ))";
            array_push($values, $like, $like, $like);
        }
        if ($category !== null) {
            $conditions[] = 'EXISTS (SELECT 1 FROM PHIM_THE_LOAI f
                WHERE f.ma_phim = p.ma_phim AND f.ma_the_loai = CAST(? AS UNSIGNED))';
            $values[] = $category;
        }
        foreach (['age' => 'p.gioi_han_tuoi = ?', 'release_from' => 'p.ngay_khoi_chieu >= ?',
            'release_to' => 'p.ngay_khoi_chieu <= ?', 'rating' => 'rr.average >= ?'] as $key => $predicate) {
            if (($filters[$key] ?? '') !== '') {
                $conditions[] = $predicate;
                $values[] = $filters[$key];
            }
        }

        if (isset($filters['collection_ids'])) {
            $ids = $filters['collection_ids'];
            $markers = implode(', ', array_fill(0, count($ids), 'CAST(? AS UNSIGNED)'));
            $conditions[] = $ids === [] ? '1 = 0' : "EXISTS (
                SELECT 1 FROM PHIM_THE_LOAI f WHERE f.ma_phim = p.ma_phim AND f.ma_the_loai IN ($markers))";
            array_push($values, ...$ids);
        }
        $sort = $filters['sort'] ?? 'release';
        if (($filters['top'] ?? '') === '1') {
            $conditions[] = self::TICKETS . ' > 0';
            $sort = 'popular';
        }
        $needsRatings = $sort === 'rating' || ($filters['rating'] ?? '') !== '';
        $from = ' FROM PHIM p';
        if ($needsRatings) {
            $from .= ' LEFT JOIN (SELECT ma_phim, AVG(so_sao) AS average, COUNT(*) AS total FROM DANH_GIA GROUP BY ma_phim) rr USING (ma_phim)';
        }
        $from .= $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $total = (int) $this->query('SELECT COUNT(*)' . $from, $values)->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $limit = self::PAGE_SIZE;
        $order = match ($sort) {
            'name' => 'p.ten_phim ASC, p.ma_phim ASC',
            'rating' => 'rr.average DESC, rr.total DESC, p.ma_phim DESC',
            'popular' => self::TICKETS . ' DESC, p.ngay_khoi_chieu DESC, p.ma_phim DESC',
            default => 'p.ngay_khoi_chieu DESC, p.ma_phim DESC',
        };
        $movies = $this->query(
            'SELECT ' . self::LIST_FIELDS . $from . " ORDER BY $order LIMIT $limit OFFSET $offset",
            $values
        )->fetchAll();

        return ['movies' => $this->withCategories($movies), 'page' => $page, 'pages' => $pages, 'total' => $total];
    }

    public function hasPublicRatings(): bool
    {
        return (bool) $this->query("SELECT EXISTS (SELECT 1 FROM DANH_GIA d JOIN PHIM p USING (ma_phim)
            WHERE p.trang_thai = 'PUBLISHED')")->fetchColumn();
    }

    public function publicAges(): array
    {
        return $this->query("SELECT DISTINCT gioi_han_tuoi FROM PHIM
            WHERE trang_thai = 'PUBLISHED' AND gioi_han_tuoi IS NOT NULL ORDER BY gioi_han_tuoi")->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function featured(string $screening): array
    {
        $order = match ($screening) {
            'soon' => 'p.ngay_khoi_chieu ASC',
            'ended' => 'p.ngay_ket_thuc DESC',
            default => 'p.ngay_khoi_chieu DESC',
        };
        return $this->withCategories($this->query(
            'SELECT ' . self::LIST_FIELDS . " FROM PHIM p
             WHERE p.trang_thai = 'PUBLISHED' AND (" . CinemaDates::SCREENING_SQL . ") = ?
             ORDER BY $order, p.ma_phim DESC LIMIT 12", [$screening]
        )->fetchAll());
    }

    public function top(): array
    {
        return $this->withCategories($this->query(
            'SELECT ' . self::LIST_FIELDS . ', ' . self::TICKETS . " AS tickets
             FROM PHIM p WHERE p.trang_thai = 'PUBLISHED'
             HAVING tickets > 0 ORDER BY tickets DESC, p.ma_phim DESC LIMIT 10"
        )->fetchAll());
    }

    public function discovery(array $genreIds = []): array
    {
        if ($genreIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($genreIds), 'CAST(? AS UNSIGNED)'));
            return $this->withCategories($this->query(
                "WITH ranked AS (
                    SELECT l.ma_phim, ROW_NUMBER() OVER (
                        PARTITION BY l.ma_the_loai ORDER BY m.ngay_khoi_chieu DESC, m.ma_phim DESC
                    ) AS shelf_position
                    FROM PHIM_THE_LOAI l JOIN PHIM m USING (ma_phim)
                    WHERE m.trang_thai = 'PUBLISHED' AND l.ma_the_loai IN ($placeholders)
                ) SELECT " . self::LIST_FIELDS . "
                    FROM PHIM p WHERE p.ma_phim IN (SELECT ma_phim FROM ranked WHERE shelf_position <= 12)
                    ORDER BY p.ngay_khoi_chieu DESC, p.ma_phim DESC", $genreIds
            )->fetchAll());
        }
        return $this->withCategories($this->query(
            'SELECT ' . self::LIST_FIELDS . " FROM PHIM p
              WHERE p.trang_thai = 'PUBLISHED'
              ORDER BY p.ngay_khoi_chieu DESC, p.ma_phim DESC LIMIT 96"
        )->fetchAll());
    }

    public function suggestions(string $search): array
    {
        $text = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_', 'đ' => 'd', 'Đ' => 'D']);
        $term = '%' . $text . '%';
        $title = VietnameseSearch::like('p.ten_phim');
        $genre = VietnameseSearch::like('t.ten_the_loai');
        $movies = $this->query(
            "SELECT p.ma_phim, p.ten_phim, p.poster FROM PHIM p WHERE p.trang_thai = 'PUBLISHED'
                AND ($title OR EXISTS (SELECT 1 FROM PHIM_THE_LOAI f JOIN THE_LOAI t USING (ma_the_loai)
                    WHERE f.ma_phim = p.ma_phim AND $genre))
             ORDER BY ($title) DESC, p.ten_phim, p.ma_phim LIMIT 6",
            [$term, $term, $text . '%']
        )->fetchAll();
        $genres = $this->query("SELECT t.ma_the_loai, t.ten_the_loai FROM THE_LOAI t
            WHERE $genre AND EXISTS (SELECT 1 FROM PHIM_THE_LOAI f JOIN PHIM p USING (ma_phim)
                WHERE f.ma_the_loai = t.ma_the_loai AND p.trang_thai = 'PUBLISHED')
            ORDER BY t.ten_the_loai, t.ma_the_loai LIMIT 3", [$term])->fetchAll();
        return compact('movies', 'genres');
    }

    public function related(string $id): array
    {
        return $this->withCategories($this->query(
            'SELECT ' . self::LIST_FIELDS . "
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
                dien_vien, mo_ta, poster, trang_thai, ngay_ket_thuc, trailer
             FROM PHIM WHERE ma_phim = CAST(? AS UNSIGNED)'
            . ($public ? " AND trang_thai = 'PUBLISHED'" : '') . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        )->fetch();

        if ($movie !== false && $public) {
            $day = CinemaDates::today()->format('Y-m-d');
            $movie['screening'] = match (true) {
                $movie['ngay_ket_thuc'] !== null && $movie['ngay_ket_thuc'] < $day => 'ended',
                $movie['ngay_khoi_chieu'] === null => 'unknown',
                $movie['ngay_khoi_chieu'] > $day => 'soon',
                default => 'now',
            };
        }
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

    public function withCategories(array $movies): array
    {
        if ($movies === []) {
            return [];
        }
        $ids = array_column($movies, 'ma_phim');
        $byMovie = $this->categoriesForMovies($ids);
        $markers = implode(', ', array_fill(0, count($ids), 'CAST(? AS UNSIGNED)'));
        $ratings = array_column($this->query("SELECT ma_phim, AVG(so_sao) AS average, COUNT(*) AS total
            FROM DANH_GIA WHERE ma_phim IN ($markers) GROUP BY ma_phim", $ids)->fetchAll(), null, 'ma_phim');
        foreach ($movies as &$movie) {
            $id = (string) $movie['ma_phim'];
            $movie['categories'] = $byMovie[$id] ?? [];
            $movie['rating'] = $ratings[$id] ?? null;
        }
        return $movies;
    }

    public function categoriesForMovies(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $markers = implode(', ', array_fill(0, count($ids), 'CAST(? AS UNSIGNED)'));
        $rows = $this->query(
            "SELECT l.ma_phim, t.ma_the_loai, t.ten_the_loai
            FROM PHIM_THE_LOAI l JOIN THE_LOAI t USING (ma_the_loai)
            WHERE l.ma_phim IN ($markers) ORDER BY t.ten_the_loai, t.ma_the_loai",
            $ids
        )->fetchAll();
        $byMovie = [];
        foreach ($rows as $row) {
            $byMovie[(string) $row['ma_phim']][] = $row;
        }
        return $byMovie;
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

    public function scheduleOutside(string $id, ?string $release, ?string $end): bool
    {
        return (bool) $this->query("SELECT EXISTS (SELECT 1 FROM SUAT_CHIEU s
            WHERE s.ma_phim = CAST(? AS UNSIGNED)
                AND (s.trang_thai <> 'CANCELLED' OR EXISTS (SELECT 1 FROM DON_DAT_VE o WHERE o.ma_suat = s.ma_suat))
                AND (DATE(s.gio_bat_dau + INTERVAL 7 HOUR) < ? OR DATE(s.gio_bat_dau + INTERVAL 7 HOUR) > ?))",
            [$id, $release, $end])->fetchColumn();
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
