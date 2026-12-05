<?php
declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\View;
use App\Helpers\ComboImage;
use App\Models\Admin\TableCatalog;
use App\Helpers\PremiumArtwork;

final class TableCell
{
    public static function text(string $key, string $type, array $row): string
    {
        $value = $row[$key] ?? null;
        return match ($type) {
            'id' => '#' . $value,
            'number' => number_format((int) $value, 0, ',', '.'),
            'minutes' => self::text($key, 'number', $row) . ' phút',
            'age' => $value === null ? '—' : ($value == 0 ? 'Mọi lứa tuổi' : $value . '+'),
            'money' => self::text($key, 'number', $row) . ' ₫',
            'money-null' => $value === null ? '—' : self::text($key, 'money', $row),
            'date' => $value === null ? 'Chưa xác định' : (new \DateTimeImmutable($value))->format('d/m/Y'),
            'datetime' => self::local($value)->format('d/m/Y H:i'),
            'datetime-null' => $value === null ? '—' : self::text($key, 'datetime', $row),
            'time' => self::local($value)->format('H:i'),
            'end-time' => self::local($value)->format('Y-m-d') === $row['day']
                ? self::local($value)->format('H:i') : self::local($value)->format('H:i · d/m/Y'),
            'screening' => TableCatalog::SCREENING_LABELS[$value],
            'seat-type' => TableCatalog::SEAT_TYPES[$value] ?? $value,
            'seat-state' => $value ? 'Có lịch sử đặt' : 'Có thể chỉnh sửa',
            'seat-types' => self::seatTypes($row[$key] ?? []),
            'discount-type' => TableCatalog::DISCOUNT_TYPES[$value],
            'discount-value' => $row['type'] === 'PERCENT' ? rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') . '%'
                : self::text($key, 'money', $row),
            'method' => TableCatalog::METHODS[$value],
            'role' => $value === 'ADMIN' ? 'Quản trị viên' : 'Khách hàng',
            'avatar' => mb_strtoupper(mb_substr(trim($row['name']), 0, 1)),
            'untracked' => 'Không có dữ liệu',
            default => (string) ($value ?? '—'),
        };
    }

    public static function html(string $key, string $type, array $row): string
    {
        $text = View::escape(self::text($key, $type, $row));
        return match ($type) {
            'badge' => View::render('partials/status', ['status' => $row[$key]]),
            'screening' => self::badge($text, ['soon' => 'warning', 'now' => 'good', 'ended' => 'neutral'][$row[$key]] ?? 'neutral'),
            'seat-state' => self::badge($text, $row[$key] ? 'warning' : 'good'),
            'poster' => self::image(PremiumArtwork::portraitSet($row) ?? ['url' => PremiumArtwork::BACKDROP, 'srcset' => null],
                true, PremiumArtwork::BACKDROP),
            'combo-image' => self::image(ComboImage::forCombo($row), fallback: ComboImage::fallback()['url']),
            'avatar' => '<span class="dt-avatar" aria-hidden="true">' . $text . '</span>',
            default => $text,
        };
    }

    public static function local(string $value): \DateTimeImmutable
    {
        return (new \DateTimeImmutable($value, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'));
    }

    private static function image(array $image, bool $poster = false, ?string $fallback = null): string
    {
        $source = $image['url'];
        $fallback = $fallback === null || $source === $fallback ? '' : ' data-dt-fallback="' . View::escape($fallback) . '"';
        $responsive = $image['srcset'] === null ? '' : ' srcset="' . View::escape($image['srcset']) . '" sizes="52px"';
        return '<img class="dt-thumb' . ($poster ? ' dt-poster' : '') . '" src="' . View::escape($source)
            . '" alt="" width="52" height="' . ($poster ? '66' : '42') . '" loading="lazy" referrerpolicy="no-referrer"'
            . $responsive . $fallback . '>';
    }

    private static function badge(string $label, string $intent): string
    {
        return '<span class="status-badge status-' . $intent . '">' . $label . '</span>';
    }

    private static function seatTypes(array $counts): string
    {
        $types = [];
        foreach ($counts as $type => $count) {
            $types[] = (TableCatalog::SEAT_TYPES[$type] ?? $type) . ' ' . $count;
        }
        return $types === [] ? '—' : implode(' · ', $types);
    }
}
