<?php
declare(strict_types=1);

namespace App\Models\Movies;

final class PremiumCollections
{
    private const GROUPS = [
        'vietnam' => ['Phim Việt Nam', ['việt nam', 'phim việt nam']],
        'action' => ['Hành động và phiêu lưu', ['hành động', 'phiêu lưu']],
        'thriller' => ['Kinh dị và giật gân', ['kinh dị', 'giật gân']],
        'romance' => ['Tình cảm và lãng mạn', ['tình cảm', 'lãng mạn']],
        'family' => ['Hoạt hình và gia đình', ['hoạt hình', 'gia đình']],
        'comedy' => ['Hài hước', ['hài', 'hài hước']],
        'scifi' => ['Khoa học viễn tưởng', ['khoa học viễn tưởng', 'viễn tưởng']],
        'psychology' => ['Tâm lý', ['tâm lý']],
        'crime' => ['Tội phạm', ['tội phạm']],
        'fantasy' => ['Thần thoại và kỳ ảo', ['thần thoại và kỳ ảo', 'giả tưởng']],
    ];

    public static function primaryShelves(array $genres): array
    {
        $names = ['Hành động', 'Phiêu lưu', 'Kinh dị', 'Tình cảm', 'Hài hước', 'Hoạt hình',
            'Khoa học viễn tưởng', 'Tâm lý', 'Giật gân', 'Gia đình', 'Tội phạm', 'Thần thoại và kỳ ảo'];
        $byName = [];
        foreach ($genres as $genre) {
            $byName[mb_strtolower(trim($genre['ten_the_loai']), 'UTF-8')][] = (string) $genre['ma_the_loai'];
        }
        $shelves = [];
        foreach ($names as $name) {
            $matches = $byName[mb_strtolower($name, 'UTF-8')] ?? [];
            if (count($matches) !== 1) {
                return [];
            }
            $category = $matches[0];
            $shelves['genre-' . $category] = ['label' => $name, 'ids' => $matches, 'category' => $category];
        }
        return $shelves;
    }

    public static function resolve(array $genres): array
    {
        $collections = [];
        foreach (self::GROUPS as $slug => [$label, $names]) {
            $ids = [];
            foreach ($genres as $genre) {
                if (in_array(mb_strtolower(trim($genre['ten_the_loai']), 'UTF-8'), $names, true)) {
                    $ids[] = (string) $genre['ma_the_loai'];
                }
            }
            $collections[$slug] = ['label' => $label, 'ids' => $ids];
        }
        return $collections;
    }

    public static function rows(array $collections, array $movies, array $visible): array
    {
        $usage = array_count_values(array_column($visible, 'ma_phim'));
        $rows = [];
        foreach ($collections as $key => $collection) {
            $row = [];
            foreach ($movies as $movie) {
                $id = $movie['ma_phim'];
                if (($usage[$id] ?? 0) >= 2
                    || !array_intersect(array_column($movie['categories'], 'ma_the_loai'), $collection['ids'])) {
                    continue;
                }
                $row[] = $movie;
                $usage[$id] = ($usage[$id] ?? 0) + 1;
                if (count($row) === 10) {
                    break;
                }
            }
            if ($row !== []) {
                $rows[$key] = $collection + ['movies' => $row];
            }
        }
        return $rows;
    }
}
