<?php
declare(strict_types=1);

namespace VietCinema\Integration;

use App\Helpers\CinemaDates;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOStatement;
use Throwable;

require_once __DIR__ . '/support.php';

final class AppendCatalog
{
    public const LIVE_LOCK = 'vc_rich_catalog_apply';

    private const ORDER = ['the_loai', 'phim', 'phim_the_loai', 'phong_chieu', 'ghe', 'suat_chieu', 'combo', 'ma_giam_gia'];
    private const REFERENCES = [
        'phim_the_loai' => ['ma_phim' => 'phim', 'ma_the_loai' => 'the_loai'],
        'ghe' => ['ma_phong' => 'phong_chieu'], 'suat_chieu' => ['ma_phim' => 'phim', 'ma_phong' => 'phong_chieu'],
    ];
    private const MATCH_FIELDS = [
        'the_loai' => 'ten_the_loai', 'phim' => 'ten_phim', 'phong_chieu' => 'ten_phong', 'combo' => 'ten_combo',
    ];
    private const IDENTITIES = [
        'nguoi_dung' => ['email'], 'don_dat_ve' => ['ma_dat_ve'], 've_xem_phim' => ['ma_ve', 'ma_qr'],
    ];
    private const PROTECTED = ['nguoi_dung', 'don_dat_ve', 'chi_tiet_ghe', 'chi_tiet_combo', 'thanh_toan', 've_xem_phim', 'danh_gia'];

    private PDOStatement $weight;
    private array $weightCache = [];
    private array $decision = [];
    private array $keys = [];
    private array $conflicts = [];
    private array $warnings = [];

    public function __construct(private PDO $target, private array $source, private array $existing, private string $cutoff)
    {
        $this->weight = $target->prepare('SELECT HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_0900_ai_ci))');
        foreach (self::MATCH_FIELDS as $table => $field) {
            foreach ($existing[$table] as $row) {
                $this->keys[$table][$this->fold($row[$field])][] = $row;
            }
        }
        foreach (array_replace(self::IDENTITIES, ['phim' => ['poster'], 'ma_giam_gia' => ['ma_code']]) as $table => $fields) {
            foreach ($existing[$table] as $row) {
                foreach ($fields as $field) {
                    if ($row[$field] !== null) {
                        $this->keys[$table . '.' . $field][$row[$field]][] = $row;
                    }
                }
            }
        }
    }

    public function plan(): array
    {
        $this->genres();
        $this->movies();
        $this->movieGenres();
        $this->roomsAndSeats();
        $this->showtimes();
        $this->salesCatalog();
        $matchedProtected = $this->excludeTransactions();
        $summary = [];
        foreach (KEYS as $table => $primary) {
            $actions = array_count_values(array_column($this->decision[$table], 'action'));
            $sourceCount = count($this->source[$table]);
            requireCondition(array_sum($actions) === $sourceCount, "Unclassified source row in $table.");
            $summary[$table] = ['source' => $sourceCount, 'before' => count($this->existing[$table])] +
                array_replace(['insert' => 0, 'reuse' => 0, 'conflict' => 0, 'skip' => 0], $actions);
            $summary[$table]['forecast'] = $summary[$table]['before'] + $summary[$table]['insert'];
        }
        return ['cutoff_utc' => $this->cutoff, 'tables' => $summary, 'conflicts' => $this->conflicts,
            'warnings' => $this->warnings, 'excluded_identity_matches' => $matchedProtected,
            'excluded_reason' => 'Schema 008 has no demo provenance across orders, reviews, tickets and revenue.'];
    }

    public function appendOnVerifiedRestore(): array
    {
        $identity = $this->target->query('SELECT DATABASE() AS name, @@port AS port, @@bind_address AS host, @@foreign_key_checks AS fk')->fetch();
        requireCondition($identity['name'] === 'viet_cinema_restore_check' && (int) $identity['port'] !== 3306
            && (int) $identity['port'] === (int) getenv('VC_TEST_PORT') && $identity['host'] === '127.0.0.1'
            && (int) $identity['fk'] === 1 && preg_match('~/mysql-test-[a-f0-9]{32}/data$~',
                str_replace('\\', '/', rtrim((string) getenv('VC_TEST_DATADIR'), '/\\'))) === 1, 'Append execution is limited to the isolated restore rehearsal.');
        requireCondition((int) $this->target->query("SELECT GET_LOCK('vc_rich_catalog_rehearsal', 0)")->fetchColumn() === 1, 'Another rehearsal holds the import lock.');
        try {
            $this->target->beginTransaction();
            $result = $this->appendPlannedRows();
            $this->target->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->target->inTransaction()) {
                $this->target->rollBack();
            }
            throw $error;
        } finally {
            $this->target->query("SELECT RELEASE_LOCK('vc_rich_catalog_rehearsal')");
        }
    }

    public function decisions(): array
    {
        requireCondition(count($this->decision) === count(KEYS), 'Build the catalog plan first.');
        return $this->decision;
    }

    public function appendInLockedLiveTransaction(): array
    {
        $identity = $this->target->query("SELECT DATABASE() AS name, @@port AS port, @@bind_address AS host,
            CURRENT_USER() AS account, @@foreign_key_checks AS fk, IS_USED_LOCK('" . self::LIVE_LOCK . "') = CONNECTION_ID() AS owner")->fetch();
        requireCondition($this->target->inTransaction() && $identity['name'] === 'viet_cinema' && (int) $identity['port'] === 3306
            && $identity['host'] === '127.0.0.1' && $identity['account'] === 'root@localhost'
            && (int) $identity['fk'] === 1 && (int) $identity['owner'] === 1,
            'The live append requires the verified transaction and the import lock.');
        $locked = $this->target->query("SELECT DISTINCT OBJECT_NAME FROM performance_schema.data_locks
            WHERE THREAD_ID = PS_CURRENT_THREAD_ID() AND OBJECT_SCHEMA = DATABASE() AND INDEX_NAME = 'PRIMARY'
            AND LOCK_TYPE = 'RECORD' AND LOCK_MODE = 'X' AND LOCK_STATUS = 'GRANTED' AND LOCK_DATA = 'supremum pseudo-record'")
            ->fetchAll(PDO::FETCH_COLUMN);
        requireCondition(count($locked) === count(KEYS) && array_diff(array_keys(KEYS), $locked) === [],
            'The live append requires exclusive primary-key range locks on all 15 tables.');
        return $this->appendPlannedRows();
    }

    public function verifyMappedInserts(array $inventory, array $maps, array $inserted): void
    {
        foreach (self::ORDER as $table) {
            $planned = array_filter($this->decisions()[$table], static fn (array $entry): bool => $entry['action'] === 'insert');
            $destination = $this->index($table, $inventory[$table]);
            requireCondition(array_keys($planned) === array_keys($inserted[$table] ?? []), "Inserted source identities differ in $table.");
            foreach ($planned as $key => $entry) {
                $target = $inserted[$table][$key];
                $row = $this->mappedRow($table, $entry['row'], $maps);
                requireCondition($target === ($maps[$table][$key] ?? null) && isset($destination[$target])
                    && (count(KEYS[$table]) === 1 || keyFor($table, $row) === $target)
                    && $this->equal($table, $destination[$target], $row), "Mapped data differs in $table.");
            }
        }
    }

    private function appendPlannedRows(): array
    {
        requireCondition(fingerprints(inventory($this->target)) === fingerprints($this->existing), 'Target data changed after planning.');
        $maps = $inserted = [];
        foreach (self::ORDER as $table) {
            foreach ($this->decisions()[$table] as $key => $entry) {
                if ($entry['action'] === 'reuse') {
                    $maps[$table][$key] = $entry['target'];
                }
                if ($entry['action'] === 'insert') {
                    $row = $this->mappedRow($table, $entry['row'], $maps);
                    $id = insertRow($this->target, $table, $row);
                    $maps[$table][$key] = $inserted[$table][$key] = count(KEYS[$table]) === 1 ? $id : keyFor($table, $row);
                }
            }
        }
        $after = inventory($this->target);
        foreach (KEYS as $table => $columns) {
            $byKey = $this->index($table, $after[$table]);
            foreach ($this->existing[$table] as $row) {
                requireCondition(($byKey[keyFor($table, $row)] ?? null) === $row, "A pre-existing row changed in $table.");
            }
            requireCondition(count($after[$table]) - count($this->existing[$table]) === count($inserted[$table] ?? []),
                "Unexpected target rows in $table.");
        }
        $this->verifyMappedInserts($after, $maps, $inserted);
        return ['after' => $after, 'maps' => $maps, 'inserted' => $inserted];
    }

    private function mappedRow(string $table, array $row, array $maps): array
    {
        foreach (self::REFERENCES[$table] ?? [] as $column => $parent) {
            requireCondition(isset($maps[$parent][$row[$column]]), "Missing target key for $table.$column.");
            $row[$column] = $maps[$parent][$row[$column]];
        }
        return $row;
    }

    private function genres(): void
    {
        $aliases = ['hài hước' => 'Hài', 'thần thoại và kỳ ảo' => 'Giả tưởng'];
        foreach ($this->source['the_loai'] as $row) {
            $name = $row['ten_the_loai'];
            $matches = $this->keys['the_loai'][$this->fold($name)] ?? [];
            $alias = $aliases[mb_strtolower($name, 'UTF-8')] ?? null;
            if ($matches === [] && $alias !== null && isset($this->keys['the_loai'][$this->fold($alias)])) {
                $this->warnings['genre_aliases'][] = ['source' => $name, 'similar_target' => $alias, 'policy' => 'Keep exact-name categories separate.'];
            }
            $this->natural('the_loai', $row, $row, $matches, $name);
        }
    }

    private function movies(): void
    {
        foreach ($this->source['phim'] as $row) {
            $title = $row['ten_phim'];
            $matches = $this->keys['phim'][$this->fold($title)] ?? [];
            $marker = (string) $row['poster'];
            $markers = $this->keys['phim.poster'][$marker] ?? [];
            if (preg_match('/\Arich-[0-9]{3}\z/D', $marker) !== 1
                || !is_file(ROOT . "/public/assets/images/rich/$marker-poster.webp")
                || !is_file(ROOT . "/public/assets/images/rich/$marker-backdrop.webp")) {
                $this->record('phim', $row, 'conflict');
                $this->conflicts['phim'][] = ['title' => $title, 'reason' => 'Rich artwork missing or invalid.'];
                continue;
            }
            if ($matches === [] && $markers === []) {
                $this->record('phim', $row, 'insert', data: $row);
                continue;
            }
            if (count($matches) === 1 && count($markers) === 1 && $matches[0]['ma_phim'] === $markers[0]['ma_phim']
                && $this->payload('phim', $matches[0]) === $this->payload('phim', $row)) {
                $this->record('phim', $row, 'reuse', (string) $matches[0]['ma_phim']);
                continue;
            }
            $this->record('phim', $row, 'conflict');
            $this->conflicts['phim'][] = [
                'reason' => 'Title or Rich marker matched a row that requires editorial review.',
                'source' => $this->filmFacts($row, $this->source),
                'existing' => array_map(fn (array $film): array => $this->filmFacts($film, $this->existing), $matches ?: $markers),
            ];
        }
    }

    private function filmFacts(array $film, array $inventory): array
    {
        $showtimes = array_filter($inventory['suat_chieu'], static fn ($show): bool => $show['ma_phim'] === $film['ma_phim']);
        $ids = array_fill_keys(array_column($showtimes, 'ma_suat'), true);
        return ['title' => $film['ten_phim'], 'director' => $film['dao_dien'], 'release' => $film['ngay_khoi_chieu'],
            'duration' => $film['thoi_luong'], 'poster' => $film['poster'], 'publication' => $film['trang_thai'],
            'synopsis_present' => trim((string) $film['mo_ta']) !== '', 'synopsis_sha256' => hash('sha256', (string) $film['mo_ta']),
            'showtimes' => count($showtimes),
            'orders' => count(array_filter($inventory['don_dat_ve'], static fn ($order): bool => isset($ids[$order['ma_suat']])))];
    }

    private function movieGenres(): void
    {
        $destination = $this->index('phim_the_loai', $this->existing['phim_the_loai']);
        foreach ($this->source['phim_the_loai'] as $row) {
            $film = $this->mapped('phim', $row['ma_phim']);
            $genre = $this->mapped('the_loai', $row['ma_the_loai']);
            if ($film === null || $genre === null) {
                $this->record('phim_the_loai', $row, 'skip');
                continue;
            }
            $key = "$film:$genre";
            $this->record('phim_the_loai', $row, isset($destination[$key]) ? 'reuse' : 'insert', $key, $row);
        }
    }

    private function roomsAndSeats(): void
    {
        foreach ($this->source['phong_chieu'] as $row) {
            $name = 'Rich Demo · ' . $row['ten_phong'];
            $matches = $this->keys['phong_chieu'][$this->fold($name)] ?? [];
            if (isset($this->keys['phong_chieu'][$this->fold($row['ten_phong'])])) {
                $this->warnings['separate_rooms'][] = $row['ten_phong'];
            }
            $data = array_replace($row, ['ten_phong' => $name]);
            $this->natural('phong_chieu', $row, $data, $matches, $name);
        }
        $positions = [];
        foreach ($this->existing['ghe'] as $row) {
            $positions[$row['ma_phong'] . ':' . $row['hang_ghe'] . ':' . $row['so_ghe']] = $row;
        }
        foreach ($this->source['ghe'] as $row) {
            $room = $this->mapped('phong_chieu', $row['ma_phong']);
            if ($room === null) {
                $this->record('ghe', $row, 'skip');
                continue;
            }
            $key = $room . ':' . $row['hang_ghe'] . ':' . $row['so_ghe'];
            $matches = isset($positions[$key]) ? [$positions[$key]] : [];
            $this->natural('ghe', $row, array_replace($row, ['ma_phong' => $room]), $matches, $key, $row);
        }
    }

    private function showtimes(): void
    {
        $slots = [];
        $films = $this->index('phim', $this->source['phim']);
        $zone = new DateTimeZone('UTC');
        foreach ($this->existing['suat_chieu'] as $current) {
            if ($current['trang_thai'] !== 'CANCELLED') {
                $slots[$current['ma_phong']][] = $current;
            }
        }
        foreach ($this->source['suat_chieu'] as $row) {
            if ($row['trang_thai'] !== 'OPEN' || $row['gio_bat_dau'] <= $this->cutoff) {
                $key = $row['trang_thai'] !== 'OPEN' ? 'non_open' : 'elapsed';
                $this->warnings['excluded_showtimes'][$key] = 1 + ($this->warnings['excluded_showtimes'][$key] ?? 0);
                $this->record('suat_chieu', $row, 'skip');
                continue;
            }
            $film = $this->mapped('phim', $row['ma_phim']);
            $room = $this->mapped('phong_chieu', $row['ma_phong']);
            if ($film === null || $room === null) {
                $this->warnings['excluded_showtimes']['parent'] = 1 + ($this->warnings['excluded_showtimes']['parent'] ?? 0);
                $this->record('suat_chieu', $row, 'skip');
                continue;
            }
            $start = new DateTimeImmutable($row['gio_bat_dau'], $zone);
            $end = new DateTimeImmutable($row['gio_ket_thuc'], $zone);
            $movie = $films[$row['ma_phim']];
            if ($movie['trang_thai'] !== 'PUBLISHED' || !CinemaDates::withinFilm($row['gio_bat_dau'], $movie)
                || $end->getTimestamp() - $start->getTimestamp() !== 60 * (int) $movie['thoi_luong']) {
                $this->record('suat_chieu', $row, 'conflict');
                $this->conflicts['suat_chieu'][] = ['movie' => $movie['ten_phim'], 'start_utc' => $row['gio_bat_dau'],
                    'reason' => 'Publication, screening dates or duration are invalid for this show.'];
                continue;
            }
            $data = array_replace($row, ['ma_phim' => $film, 'ma_phong' => $room]);
            foreach ($slots[$room] ?? [] as $existing) {
                if (isset($existing['ma_suat']) && $this->equal('suat_chieu', $existing, $data)) {
                    $this->record('suat_chieu', $row, 'reuse', (string) $existing['ma_suat']);
                    continue 2;
                }
                $previousEnd = new DateTimeImmutable($existing['gio_ket_thuc'], $zone);
                $previousStart = new DateTimeImmutable($existing['gio_bat_dau'], $zone);
                if ($start < $previousEnd->modify('+20 minutes') && $previousStart < $end->modify('+20 minutes')) {
                    $this->record('suat_chieu', $row, 'conflict');
                    $this->conflicts['suat_chieu'][] = ['movie' => $movie['ten_phim'], 'start_utc' => $row['gio_bat_dau'], 'reason' => 'Room time or preparation buffer collides.'];
                    continue 2;
                }
            }
            unset($data['ma_suat']);
            $slots[$room][] = $data;
            $this->record('suat_chieu', $row, 'insert', data: $row);
        }
    }

    private function salesCatalog(): void
    {
        foreach ($this->source['combo'] as $row) {
            $name = 'Rich Demo · ' . $row['ten_combo'];
            $data = array_replace($row, ['ten_combo' => $name, 'hoat_dong' => 0]);
            if (isset($this->keys['combo'][$this->fold($row['ten_combo'])])) {
                $this->warnings['separate_combos'][] = $row['ten_combo'];
            }
            $this->natural('combo', $row, $data, $this->keys['combo'][$this->fold($name)] ?? [], $name);
        }
        foreach ($this->source['ma_giam_gia'] as $row) {
            $code = $row['ma_code'];
            $this->natural('ma_giam_gia', $row, array_replace($row, ['hoat_dong' => 0]),
                $this->keys['ma_giam_gia.ma_code'][$code] ?? [], $code);
        }
    }

    private function excludeTransactions(): array
    {
        $matches = array_fill_keys(self::PROTECTED, 0);
        $knownAccounts = $knownOrders = [];
        foreach ($this->source['nguoi_dung'] as $row) {
            $target = $this->keys['nguoi_dung.email'][$row['email']][0] ?? null;
            if ($target !== null) {
                $knownAccounts[$row['ma_nguoi_dung']] = $target['ma_nguoi_dung'];
            }
        }
        foreach ($this->source['don_dat_ve'] as $row) {
            $target = $this->keys['don_dat_ve.ma_dat_ve'][$row['ma_dat_ve']][0] ?? null;
            if ($target !== null) {
                $knownOrders[$row['ma_don']] = $target['ma_don'];
            }
        }
        $matches['nguoi_dung'] = count($knownAccounts);
        $matches['don_dat_ve'] = count($knownOrders);
        $payments = array_fill_keys(array_column($this->existing['thanh_toan'], 'ma_don'), true);
        $reviews = [];
        foreach ($this->existing['danh_gia'] as $row) {
            $reviews[$row['ma_nguoi_dung'] . ':' . $row['ma_phim']] = true;
        }
        $seatDetails = $this->index('chi_tiet_ghe', $this->existing['chi_tiet_ghe']);
        $comboDetails = $this->index('chi_tiet_combo', $this->existing['chi_tiet_combo']);
        foreach (self::PROTECTED as $table) {
            foreach ($this->source[$table] as $row) {
                $order = isset($row['ma_don']) ? ($knownOrders[$row['ma_don']] ?? null) : null;
                $hit = match ($table) {
                    've_xem_phim' => isset($this->keys['ve_xem_phim.ma_ve'][$row['ma_ve']]) || isset($this->keys['ve_xem_phim.ma_qr'][$row['ma_qr']]),
                    'thanh_toan' => isset($payments[$order ?? '']),
                    'chi_tiet_ghe' => isset($seatDetails[$order . ':' . $this->mapped('ghe', $row['ma_ghe'])]),
                    'chi_tiet_combo' => isset($comboDetails[$order . ':' . $this->mapped('combo', $row['ma_combo'])]),
                    'danh_gia' => isset($reviews[($knownAccounts[$row['ma_nguoi_dung']] ?? '') . ':' . $this->mapped('phim', $row['ma_phim'])]),
                    default => false,
                };
                $matches[$table] += (int) $hit;
                $this->record($table, $row, 'skip');
            }
        }
        return $matches;
    }

    private function natural(string $table, array $source, array $data, array $matches, string $label, ?array $original = null): void
    {
        if ($matches === []) {
            $this->record($table, $source, 'insert', data: $original ?? $data);
        } elseif (count($matches) === 1 && $this->equal($table, $matches[0], $data)) {
            $this->record($table, $source, 'reuse', keyFor($table, $matches[0]));
        } else {
            $this->record($table, $source, 'conflict');
            $this->conflicts[$table][] = ['key' => $label, 'reason' => 'Identity is ambiguous or existing record differs.'];
        }
    }

    private function fold(string $value): string
    {
        $trimmed = trim($value);
        if (!isset($this->weightCache[$trimmed])) {
            $this->weight->execute([$trimmed]);
            $this->weightCache[$trimmed] = (string) $this->weight->fetchColumn();
        }
        return $this->weightCache[$trimmed];
    }

    private function index(string $table, array $rows): array
    {
        $index = [];
        foreach ($rows as $row) {
            $index[keyFor($table, $row)] = $row;
        }
        return $index;
    }

    private function equal(string $table, array $left, array $right): bool
    {
        $normalize = static fn (array $row): array => array_map(static fn ($value) => $value === null ? null : (string) $value, $row);
        return $normalize($this->payload($table, $left)) === $normalize($this->payload($table, $right));
    }

    private function payload(string $table, array $data): array
    {
        return array_diff_key($data, array_fill_keys(KEYS[$table], true));
    }

    private function mapped(string $table, int|string $source): ?string
    {
        $entry = $this->decision[$table][$source] ?? [];
        return match ($entry['action'] ?? '') {
            'insert' => $table . ':' . $source,
            'reuse' => $entry['target'],
            default => null,
        };
    }

    private function record(string $table, array $source, string $action, ?string $target = null, array $data = []): void
    {
        $insert = count(KEYS[$table]) === 1 ? $this->payload($table, $data) : $data;
        $this->decision[$table][keyFor($table, $source)] = ['action' => $action, 'target' => $target, 'row' => $insert];
    }
}
