<?php
declare(strict_types=1);

require_once __DIR__ . '/rich-catalog.php';

use App\Core\Database;
use function VietCinema\RichCatalog\buildPlan;
use function VietCinema\RichCatalog\clock;
use function VietCinema\RichCatalog\estimate;
use function VietCinema\RichCatalog\totals;

function schemaReport(): array
{
    $database = dirname(__DIR__);
    $manifest = json_decode(file_get_contents($database . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    $entries = array_merge([$manifest['schema']], $manifest['migrations']);
    foreach ($entries as $entry) {
        if (hash_file('sha256', $database . '/' . $entry['path']) !== $entry['sha256']) {
            throw new RuntimeException('Schema checksum differs: ' . $entry['path']);
        }
    }
    return ['version' => $manifest['mysql_version'], 'tables' => $manifest['schema']['statement_count'], 'checksums_verified' => count($entries)];
}

function assetReport(array $films): array
{
    $root = dirname(__DIR__, 2);
    $manifestFile = __DIR__ . '/rich/artwork.json';
    $manifest = is_file($manifestFile) ? json_decode(file_get_contents($manifestFile), true, 512, JSON_THROW_ON_ERROR) : [];
    $missing = $seen = $sources = [];
    $heroImages = 0;
    foreach ($films as $film) {
        $ref = $film['ref'];
        $entry = $manifest['movies'][$ref] ?? [];
        foreach (['poster' => [320, 480], 'backdrop' => [640, 360]] as $variant => $dimension) {
            $relative = '/assets/images/rich/' . $ref . '-' . $variant . '.webp';
            $path = $root . '/public' . $relative;
            $provided = $entry[$variant] ?? [];
            if (($provided['url'] ?? null) !== $relative || !is_file($path) || getimagesize($path) === false
                || array_slice(getimagesize($path), 0, 2) !== $dimension
                || hash_file('sha256', $path) !== ($provided['sha256'] ?? null)) {
                $missing[] = "$ref:$variant";
                continue;
            }
            $sum = $provided['sha256'];
            if (isset($seen[$sum])) {
                throw new RuntimeException('Duplicate film artwork for ' . $relative);
            }
            $seen[$sum] = $ref;
            $source = $entry['source'];
            $sources[$source] = ($sources[$source] ?? 0) + 1;
        }
        if (isset($entry['hero'])) {
            $hero = '/assets/images/rich/' . $ref . '-hero.webp';
            $path = $root . '/public' . $hero;
            if (($entry['hero']['url'] ?? null) !== $hero || !is_file($path)
                || array_slice(getimagesize($path) ?: [], 0, 2) !== [1280, 720]
                || hash_file('sha256', $path) !== ($entry['hero']['sha256'] ?? null)) {
                $missing[] = "$ref:hero";
            } else {
                $heroImages++;
            }
        }
    }
    $combos = 0;
    for ($i = 1; $i <= 20; $i++) {
        $relative = sprintf('/assets/images/rich/combos/%02d.webp', $i);
        $path = $root . '/public' . $relative;
        if (is_file($path) && hash_file('sha256', $path) === ($manifest['combos'][$relative] ?? null)) {
            $combos++;
        }
    }
    return ['film_assets_verified' => count($seen), 'counts_by_source' => $sources, 'missing' => $missing, 'hero_images_verified' => $heroImages, 'combos_verified' => $combos];
}

function currentAudit(array $films): array
{
    require_once dirname(__DIR__, 2) . '/bootstrap.php';
    $db = Database::connection();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'viet_cinema') {
        throw new RuntimeException('AuditCurrent requires the current viet_cinema database.');
    }
    $db->exec('START TRANSACTION READ ONLY');
    try {
        $counts = totals($db);
        $standard = "email REGEXP '^demo([1-9]|1[0-2])@example[.]test$'";
        $otherFixture = "(email = 'premium-admin@example.test' OR email = 'rich-admin@example.test'
             OR email REGEXP '^(premium|rich)-guest-[0-9]+@example[.]test$')";
        $knownUsers = (int) $db->query("SELECT COUNT(*) FROM nguoi_dung WHERE $standard OR $otherFixture")->fetchColumn();
        $knownOrders = (int) $db->query("SELECT COUNT(*) FROM don_dat_ve JOIN nguoi_dung USING(ma_nguoi_dung)
            WHERE $standard AND ma_dat_ve REGEXP '^0{30}(0[1-9A-F]|1[0-4])$'")->fetchColumn();
        $filmsByName = $db->prepare('SELECT COUNT(*) FROM phim WHERE ten_phim = ?');
        $genresByName = $db->prepare('SELECT COUNT(*) FROM the_loai WHERE ten_the_loai = ?');
        $lineage = [];
        foreach (['chi_tiet_ghe', 'chi_tiet_combo', 'thanh_toan', 've_xem_phim'] as $table) {
            $lineage[$table] = (int) $db->query("SELECT COUNT(*) FROM $table JOIN don_dat_ve USING(ma_don) JOIN nguoi_dung USING(ma_nguoi_dung)
                WHERE $standard AND ma_dat_ve REGEXP '^0{30}(0[1-9A-F]|1[0-4])$'")->fetchColumn();
        }
        $proposed = $genres = [];
        foreach ($films as $film) {
            $filmsByName->execute([$film['name']]);
            $matches = (int) $filmsByName->fetchColumn();
            $action = match ($matches) { 0 => 'candidate_insert', 1 => 'review_existing', default => 'ambiguous_skip' };
            $proposed[] = ['ref' => $film['ref'], 'title' => $film['name'], 'genre' => $film['genre'], 'action' => $action];
            if (!isset($genres[$film['genre']])) {
                $genresByName->execute([$film['genre']]);
                $genres[$film['genre']] = (int) $genresByName->fetchColumn();
            }
        }
        return ['counts' => $counts, 'known_fixture_keys' => ['users' => $knownUsers, 'orders' => $knownOrders, 'linked_rows' => $lineage],
            'origin_unverified' => ['users' => $counts['nguoi_dung'] - $knownUsers, 'orders' => $counts['don_dat_ve'] - $knownOrders],
            'genre_title_matches' => $genres, 'film_actions' => array_count_values(array_column($proposed, 'action')),
            'proposed_catalog' => $proposed, 'database_writes' => 0];
    } finally {
        $db->exec('ROLLBACK');
    }
}

try {
    $mode = $argv[1] ?? 'check';
    if ($mode === 'standard') {
        echo json_encode(['profile' => 'Demo', 'runner' => 'tests/Integration/Database/run.ps1 -Dev', 'films' => 15, 'host_writes' => 0], JSON_THROW_ON_ERROR) . "\n";
        return;
    }
    $plan = buildPlan(clock());
    $report = match ($mode) {
        'dryrun' => ['mode' => 'dryrun', 'plan' => estimate($plan), 'database_writes' => 0],
        'check' => ['mode' => 'check', 'schema' => schemaReport(), 'plan' => estimate($plan), 'assets' => assetReport($plan['films']), 'database_writes' => 0],
        'current' => currentAudit($plan['films']),
        default => throw new RuntimeException('Expected check, dryrun or current.'),
    };
    echo json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    if ($mode === 'check' && ($report['assets']['missing'] !== [] || $report['assets']['combos_verified'] !== 20)) {
        exit(1);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof PDOException ? 'MySQL ' . $error->getCode() . "\n" : $error->getMessage() . "\n");
    exit(1);
}
