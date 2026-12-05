<?php
declare(strict_types=1);

namespace App\Models\Admin;

use App\Core\HttpException;
use App\Core\Model;
use App\Core\Request;
use App\Services\Admin\ListLocation;

final class DataTable extends Model
{
    public const PAGE_SIZES = [10, 20, 50, 100];
    public const EXPORT_LIMIT = 10000;

    public function read(Request $request, array $table, array $fixed = [], array $context = [], array $window = []): array
    {
        $search = trim($request->input('q'));
        if (preg_match('/\A.{0,100}\z/us', $search) !== 1) {
            throw new HttpException(400);
        }
        $size = (int) $request->input('size', '20');
        $size = in_array($size, self::PAGE_SIZES, true) ? $size : 20;
        $defaultSort = $window === [] ? $table['default'] : 'start';
        $defaultDir = $window === [] ? ($table['direction'] ?? 'asc') : 'asc';
        $sort = $request->input('sort', $defaultSort);
        if (!isset($table['columns'][$sort][1])) {
            $sort = $defaultSort;
        }
        $dir = strtolower($request->input('dir', $defaultDir)) === 'desc' ? 'desc' : 'asc';
        $filters = [];
        $conditions = [];
        $binds = [];
        foreach ($table['filters'] ?? [] as $key => [$label, $options, $expression]) {
            $value = (string) ($fixed[$key] ?? $request->input($key));
            if ($value === '') {
                continue;
            }
            if (is_array($options) ? !array_key_exists($value, $options) : !self::validDate($value)) {
                throw new HttpException(400);
            }
            $filters[$key] = $value;
            if (is_array($expression)) {
                $conditions[] = $expression[$value];
                continue;
            }
            $conditions[] = $expression;
            $binds[] = in_array($options, ['utc-start', 'utc-end'], true)
                ? self::utcBoundary($value, $options === 'utc-end') : $value;
        }
        if ($window !== []) {
            $conditions[] = 's.gio_bat_dau >= ? AND s.gio_bat_dau < ?';
            array_push($binds, self::utcBoundary($window[0]), self::utcBoundary($window[1]));
        }

        $qr = $table['key'] === 'tickets' ? self::qrToken($search) : null;
        if ($qr !== null) {
            $conditions[] = 'v.ma_qr = ?';
            $binds[] = $qr;
            $search = '';
        } elseif ($search !== '') {
            $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_', 'đ' => 'd', 'Đ' => 'D']) . '%';
            $parts = [];
            foreach ($table['search'] as $expression) {
                $parts[] = "REPLACE(LOWER(CONVERT($expression USING utf8mb4)), 'đ', 'd') COLLATE utf8mb4_0900_ai_ci LIKE ? ESCAPE '!'";
                $binds[] = $like;
            }
            $conditions[] = '(' . implode(' OR ', $parts) . ')';
        }

        $from = ' FROM ' . $table['from'];
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $total = (int) $this->query('SELECT COUNT(*) FROM ' . $table['total'])->fetchColumn();
        $matched = $where === '' ? $total : (int) $this->query('SELECT COUNT(*)' . $from . $where, $binds)->fetchColumn();
        $pages = max(1, (int) ceil($matched / $size));
        $page = min($pages, max(1, (int) $request->input('page', '1')));
        $export = $request->input('export') === 'csv' && !empty($table['export']) && $window === [];
        $tooLarge = $export && $matched > self::EXPORT_LIMIT;
        $fields = [];
        foreach ($table['columns'] + ($table['extra'] ?? []) as $key => $column) {
            if (isset($column[1])) {
                $fields[] = $column[1] . ' AS `' . $key . '`';
            }
        }
        $offset = ($page - 1) * $size;
        $limit = $export && !$tooLarge ? self::EXPORT_LIMIT + 1 : $size;
        $offset = $export && !$tooLarge ? 0 : $offset;
        $order = "`$sort` $dir" . ($sort === 'id' ? '' : ', `id` ASC');
        $rows = $this->query('SELECT ' . implode(', ', $fields) . $from . $where
            . " ORDER BY $order LIMIT $limit OFFSET $offset", $binds)->fetchAll();
        if ($export && count($rows) > self::EXPORT_LIMIT) {
            $tooLarge = true;
            $rows = array_slice($rows, ($page - 1) * $size, $size);
        }

        $state = $context + array_diff_key($filters, $fixed);
        foreach (['q' => $search, 'size' => $size, 'sort' => $sort, 'dir' => $dir, 'page' => $page] as $key => $value) {
            $defaults = ['q' => '', 'size' => 20, 'sort' => $defaultSort, 'dir' => $defaultDir, 'page' => 1];
            if ($value !== $defaults[$key]) {
                $state[$key] = $value;
            }
        }
        return compact('rows', 'search', 'size', 'sort', 'dir', 'filters', 'fixed', 'context', 'state', 'total',
            'matched', 'page', 'pages', 'export', 'tooLarge') + ['qrLookup' => $qr !== null];
    }

    public static function validDate(string $value): bool
    {
        if (preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts) !== 1) {
            return false;
        }
        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    public static function qrToken(string $value): ?string
    {
        return preg_match('/\AVC:([A-Za-z0-9_-]{43})\z/D', $value, $parts) === 1
            ? base64_decode(strtr($parts[1], '-_', '+/'), true) ?: null : null;
    }

    public static function link(string $target, string $base, array $state): string
    {
        return $state === [] ? $target : ListLocation::url($target, ['return' => ListLocation::url($base, $state)]);
    }

    private static function utcBoundary(string $value, bool $next = false): string
    {
        $time = new \DateTimeImmutable($value, new \DateTimeZone('Asia/Ho_Chi_Minh'));
        return ($next ? $time->modify('+1 day') : $time)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
