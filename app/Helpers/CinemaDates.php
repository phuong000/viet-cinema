<?php
declare(strict_types=1);

namespace App\Helpers;

final class CinemaDates
{
    public const ZONE = 'Asia/Ho_Chi_Minh';
    public const TODAY_SQL = 'DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)';
    public const SCREENING_SQL = "CASE WHEN p.ngay_ket_thuc < " . self::TODAY_SQL . " THEN 'ended'
        WHEN p.ngay_khoi_chieu > " . self::TODAY_SQL . " THEN 'soon'
        WHEN p.ngay_khoi_chieu <= " . self::TODAY_SQL . " THEN 'now' ELSE 'unknown' END";
    public const SHOW_IN_WINDOW_SQL = '(p.ngay_khoi_chieu IS NULL OR DATE(s.gio_bat_dau + INTERVAL 7 HOUR) >= p.ngay_khoi_chieu)
        AND (p.ngay_ket_thuc IS NULL OR DATE(s.gio_bat_dau + INTERVAL 7 HOUR) <= p.ngay_ket_thuc)';
    public const SCREENING = ['now' => 'Đang chiếu', 'soon' => 'Sắp chiếu', 'ended' => 'Đã kết thúc'];

    public static function local(string $utc): \DateTimeImmutable
    {
        return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone(self::ZONE));
    }

    public static function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', new \DateTimeZone(self::ZONE));
    }

    public static function date(string $value): ?\DateTimeImmutable
    {
        if (preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/D', $value) !== 1) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone(self::ZONE));
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function window(\DateTimeImmutable $day): array
    {
        $utc = new \DateTimeZone('UTC');
        return [$day->setTimezone($utc)->format('Y-m-d H:i:s'),
            $day->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s')];
    }

    public static function withinFilm(string $start, array $movie): bool
    {
        $day = self::local($start)->format('Y-m-d');
        return ($movie['ngay_khoi_chieu'] === null || $day >= $movie['ngay_khoi_chieu'])
            && ($movie['ngay_ket_thuc'] === null || $day <= $movie['ngay_ket_thuc']);
    }

    public static function age(mixed $age): string
    {
        return $age === null ? '' : ((int) $age === 0 ? 'Mọi lứa tuổi' : (int) $age . '+');
    }
}
