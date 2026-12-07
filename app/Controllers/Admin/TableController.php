<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\UnsignedId;
use App\Models\Admin\DataTable;
use App\Models\Admin\TableCatalog;
use App\Models\Exhibition\Exhibition;
use App\Models\Movies\Movie;
use App\Services\Admin\TableCell;
use App\Services\Auth\SessionAccess;

final class TableController extends AdminController
{
    public function __construct(
        private readonly TableCatalog $catalog = new TableCatalog(),
        private readonly DataTable $tables = new DataTable(),
        private readonly Exhibition $exhibition = new Exhibition(),
    ) {
    }

    public function index(Request $request, string $key): Response
    {
        $definition = $this->catalog->definition($key);
        $base = '/admin/' . $key;
        $room = null;
        $fixed = [];
        if ($key === 'seats') {
            $roomId = $request->parameter('room') ?? $request->input('room');
            if ($roomId !== '') {
                $room = UnsignedId::valid($roomId) ? $this->exhibition->room($roomId) : null;
                if ($room === null) {
                    return Response::error(404);
                }
                if ($request->parameter('room') !== null) {
                    $base = '/admin/rooms/' . $roomId . '/seats';
                    $fixed = ['room' => $roomId];
                }
                if ($request->input('view') === 'map') {
                    return $this->admin('admin/exhibition/seat-map', [
                        'title' => 'Sơ đồ ghế · ' . $room['ten_phong'], 'room' => $room,
                        'seats' => $this->exhibition->seats($roomId), 'base' => $base,
                        'tableState' => $this->tables->read($request, $definition, $fixed)['state'],
                    ]);
                }
            }
        }

        $context = [];
        $window = [];
        if ($key === 'showtimes' && in_array($request->input('view'), ['day', 'week'], true)) {
            $view = $request->input('view');
            $date = $request->input('date', (new \DateTimeImmutable('today', new \DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d'));
            if (!DataTable::validDate($date)) {
                return Response::error(400);
            }
            $first = new \DateTimeImmutable($date);
            if ($view === 'week') {
                $first = $first->modify('monday this week');
            }
            $end = $first->modify($view === 'week' ? '+7 days' : '+1 day');
            $window = [$first->format('Y-m-d'), $end->format('Y-m-d')];
            $context = ['view' => $view, 'date' => $date];
        }

        $data = $this->tables->read($request, $definition, $fixed, $context, $window);
        if ($key === 'movies') {
            $categories = (new Movie())->categoriesForMovies(array_column($data['rows'], 'id'));
            foreach ($data['rows'] as &$row) {
                $names = array_column($categories[$row['id']] ?? [], 'ten_the_loai');
                $row['genres'] = $names === [] ? null : implode(', ', $names);
            }
            unset($row);
        }
        if ($key === 'rooms') {
            $counts = $this->catalog->seatCounts(array_column($data['rows'], 'id'));
            foreach ($data['rows'] as &$row) {
                $row['types'] = $counts[$row['id']] ?? [];
            }
            unset($row);
        }
        if ($data['export'] && !$data['tooLarge']) {
            return $this->csv($key, $definition['columns'], $data['rows']);
        }
        return $this->admin('admin/data-index', $data + [
            'title' => $definition['title'], 'table' => $definition, 'base' => $base, 'room' => $room,
            'actor' => $key === 'users' ? (new SessionAccess())->currentUserId() : null,
            'stats' => $key === 'movies' ? $this->catalog->movieCounts() : [], 'window' => $window,
        ], $data['tooLarge'] ? 422 : 200, $key === 'combos');
    }

    private function csv(string $key, array $columns, array $rows): Response
    {
        $file = fopen('php://temp', 'w+');
        fwrite($file, "\xEF\xBB\xBF");
        $columns = array_filter($columns, static fn (array $column): bool => !in_array($column[2] ?? '', ['poster', 'combo-image'], true));
        fputcsv($file, array_column($columns, 0), ',', '"', '');
        foreach ($rows as $row) {
            $cells = [];
            foreach ($columns as $column => $definition) {
                $value = TableCell::text($column, $definition[2] ?? '', $row);
                $cells[] = preg_match('/\A(?:[\x00-\x1f]|[\s\p{Z}\x{FEFF}]*[=+@\-＝＋＠－])/u', $value) === 1 ? "'" . $value : $value;
            }
            fputcsv($file, $cells, ',', '"', '');
        }
        rewind($file);
        $csv = stream_get_contents($file);
        fclose($file);
        return new Response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="viet-cinema-' . $key . '.csv"', 'Cache-Control' => 'private, no-store']);
    }
}
