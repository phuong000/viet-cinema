<?php
declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;

final class ShowtimeSchedule
{
    private const DAYS = 14;
    private const LOW_SEATS = 5;
    public const TIME_BANDS = [
        'morning' => ['Sáng (trước 11:00)', 0, 11],
        'noon' => ['Trưa (11:00–13:59)', 11, 14],
        'afternoon' => ['Chiều (14:00–17:59)', 14, 18],
        'evening' => ['Tối (từ 18:00)', 18, 24],
    ];

    public static function days(DateTimeImmutable $today): array
    {
        $days = [];
        for ($index = 0; $index < self::DAYS; $index++) {
            $date = $today->modify("+$index days");
            $days[$date->format('Y-m-d')] = $date;
        }
        return $days;
    }

    public static function onSale(array $show): bool
    {
        return (bool) $show['on_sale'] && (int) $show['available_seats'] > 0;
    }

    public static function status(array $show): array
    {
        return match (true) {
            !(bool) $show['on_sale'] => ['closed', 'Hết giờ mở bán'],
            (int) $show['available_seats'] === 0 => ['full', 'Hết vé'],
            (int) $show['available_seats'] <= self::LOW_SEATS => ['low', 'Sắp hết ghế'],
            default => ['open', 'Còn mở bán'],
        };
    }

    public static function select(array $shows, array $days, string $day, string $today, array $filters): array
    {
        $showtimes = [];
        $nearest = null;
        $distance = PHP_INT_MAX;
        $formats = [];
        $hasBookable = false;
        $chosenDate = $days[$day] ?? CinemaDates::date($day);
        $band = self::TIME_BANDS[$filters['time'] ?? ''] ?? null;
        $format = $filters['format'] ?? '';
        $openOnly = ($filters['open'] ?? '') === '1';
        foreach ($shows as $show) {
            $localStart = CinemaDates::local($show['gio_bat_dau']);
            $showDay = $localStart->format('Y-m-d');
            $isBookable = self::onSale($show);
            $hour = (int) $localStart->format('G');
            $formats[$show['dinh_dang']] = $show['dinh_dang'];
            if (($band !== null && ($hour < $band[1] || $hour >= $band[2]))
                || ($format !== '' && $show['dinh_dang'] !== $format)
                || ($openOnly && !$isBookable)) {
                continue;
            }
            if ($showDay === $day && $day >= $today) {
                $showtimes[] = $show;
            }
            $hasBookable = $hasBookable || $isBookable;
            if (isset($days[$showDay]) && $showDay !== $day && $isBookable) {
                $difference = (int) $chosenDate->diff($days[$showDay])->days;
                if ($difference < $distance) {
                    $nearest = $showDay;
                    $distance = $difference;
                }
            }
        }
        natcasesort($formats);
        return compact('showtimes', 'nearest', 'formats', 'hasBookable');
    }

    public static function url(string $path, array $filters, string $fragment = ''): string
    {
        $query = http_build_query(array_filter($filters, static fn ($value) => $value !== ''), '', '&', PHP_QUERY_RFC3986);
        return $path . ($query === '' ? '' : '?' . $query) . $fragment;
    }

    public static function returnUrl(string $value, string $movie, bool $allowDetail = false): ?string
    {
        $path = explode('?', explode('#', $value, 2)[0], 2)[0];
        if ($path !== '/showtimes' && (!$allowDetail || $path !== '/movies/' . $movie)) {
            return null;
        }
        return preg_match('~\A/[a-z0-9/]+(?:\?[a-zA-Z0-9_%=&.+!\~-]*)?(?:\#lich-chieu)?\z~D', $value) === 1 ? $value : null;
    }
}
