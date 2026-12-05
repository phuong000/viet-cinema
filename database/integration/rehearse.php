<?php
declare(strict_types=1);

namespace VietCinema\Integration;

use PDO;
use PDOException;

require_once __DIR__ . '/AppendCatalog.php';

function rehearse(PDO $root): void
{
    $private = privateDirectory((string) getenv('VC_INTEGRATION_BACKUP'));
    $manifest = json_decode(file_get_contents($private . '/database-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    $local = json_decode(file_get_contents($private . '/local-backup-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    $dump = $private . '/viet_cinema.sql';
    requireCondition($manifest['database'] === 'viet_cinema' && is_file($dump) && $manifest['dump_sha256'] === hash_file('sha256', $dump),
        'The captured SQL dump did not match its manifest.');
    requireCondition(($local['configuration']['verified'] ?? false) === true, 'The protected local config has not been verified.');
    $isolated = 'viet_cinema_restore_check';
    $root->exec("CREATE DATABASE $isolated CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    $target = \connection($isolated);
    \verifyInstance($target, $isolated);
    $client = clientFile($private, 'vc_runner', (string) getenv('VC_TEST_ROOT_PASSWORD'), (int) getenv('VC_TEST_PORT'));
    try {
        $mysql = realpath((string) getenv('VC_INTEGRATION_MYSQL'));
        requireCondition($mysql !== false && basename($mysql) === 'mysql.exe', 'The isolated MySQL client is missing.');
        runClient([$mysql, '--defaults-file=' . $client, '--binary-mode', '--default-character-set=utf8mb4', $isolated],
            $dump, $private . '/restore-diagnostics.log');
    } finally {
        unlink($client);
    }

    requireCondition(readSnapshot($target) === $manifest['tables'], 'Restored rows did not match the saved 15-table fingerprints.');
    $sourcePdo = \connection('viet_cinema_rich_demo');
    $tableNames = array_keys(KEYS);
    $canonical = \readMetadata($sourcePdo, $tableNames);
    $restoredMetadata = \readMetadata($target, $tableNames);
    // An earlier Windows migration declared these ASCII room states with CP850.
    // The column's binary utf8mb4 collation has priority in the comparison.
    $normalizeRoomCheck = static function (string $sql): string {
        $equivalent = [];
        foreach (["'", "\\'"] as $quote) {
            foreach (['ACTIVE', 'INACTIVE', 'MAINTENANCE'] as $state) {
                $literal = $quote . $state . $quote;
                $equivalent['_cp850' . $literal] = '_utf8mb4' . $literal;
            }
        }
        return strtr($sql, $equivalent);
    };
    foreach ($restoredMetadata['checks'] as &$check) {
        if ($check['CONSTRAINT_NAME'] === 'ck_phong_chieu_trang_thai') {
            $check['CHECK_CLAUSE'] = $normalizeRoomCheck($check['CHECK_CLAUSE']);
        }
    }
    unset($check);
    $restoredMetadata['show_create']['phong_chieu'] = $normalizeRoomCheck($restoredMetadata['show_create']['phong_chieu']);
    foreach ($canonical as $section => $values) {
        if ($values !== $restoredMetadata[$section]) {
            $difference = array_filter($values, static fn ($value, $key): bool => $value !== ($restoredMetadata[$section][$key] ?? null), ARRAY_FILTER_USE_BOTH);
            $key = array_key_first($difference);
            requireCondition(false, 'Schema mismatch in ' . $section . ': ' . json_encode([
                'expected' => $difference[$key] ?? null, 'restored' => $restoredMetadata[$section][$key] ?? null,
                'expected_count' => count($values), 'restored_count' => count($restoredMetadata[$section]),
            ], JSON_THROW_ON_ERROR));
        }
    }
    $source = inventory($sourcePdo);
    $restored = inventory($target);
    $cutoff = (string) $target->query('SELECT UTC_TIMESTAMP(6)')->fetchColumn();
    $planner = new AppendCatalog($target, $source, $restored, $cutoff);
    $plan = $planner->plan();
    requireCondition(fingerprints(inventory($target)) === $manifest['tables'], 'Planning changed restored data.');

    $target->exec("CREATE TRIGGER catalog_rollback_probe BEFORE INSERT ON suat_chieu FOR EACH ROW
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Catalog rollback probe'");
    $rollbackVerified = false;
    try {
        $planner->appendOnVerifiedRestore();
    } catch (PDOException $error) {
        requireCondition($error->getCode() === '45000' && str_contains($error->getMessage(), 'Catalog rollback probe'),
            'Unexpected rehearsal failure before the rollback probe.');
        $rollbackVerified = fingerprints(inventory($target)) === $manifest['tables'];
    } finally {
        $target->exec('DROP TRIGGER catalog_rollback_probe');
    }
    requireCondition($rollbackVerified, 'The injected failure did not prove transaction rollback.');

    $applied = $planner->appendOnVerifiedRestore();
    $after = $applied['after'];
    $afterHash = fingerprints($after);
    foreach ($plan['tables'] as $table => &$summary) {
        $summary['rehearsed_after'] = $afterHash[$table]['count'];
        requireCondition($summary['rehearsed_after'] === $summary['forecast'], "Execution differs from the forecast for $table.");
    }
    unset($summary);
    $replay = new AppendCatalog($target, $source, $after, $cutoff);
    $replayPlan = $replay->plan();
    requireCondition(array_sum(array_column($replayPlan['tables'], 'insert')) === 0, 'The rehearsal proposes duplicates on rerun.');
    requireCondition(fingerprints($replay->appendOnVerifiedRestore()['after']) === $afterHash, 'Rerunning the append changed rows.');

    $plan['basis'] = ['database' => $manifest['database'], 'backup_utc' => $manifest['created_utc'], 'backup_sha256' => $manifest['dump_sha256']];
    $plan['verification'] = ['restored_tables' => count(KEYS), 'all_rows_hash_verified' => true, 'schema_metadata_match' => true,
        'room_check_identical_for_ascii_states' => true, 'original_rows_preserved' => true, 'forced_rollback_verified' => true, 'rerun_new_rows' => 0, 'live_writes' => 0];
    $plan['local_backup'] = $local['image_backups'];
    $plan['configuration_backup_verified'] = (bool) $local['configuration']['verified'];
    $destination = getenv('VC_INTEGRATION_EVIDENCE');
    requireCondition(is_string($destination) && is_dir($destination), 'An existing evidence directory is required.');
    jsonFile($destination . '/integration-dry-run.json', $plan);
    jsonFile($private . '/rehearsal-id-map.json', ['backup_sha256' => $manifest['dump_sha256'],
        'maps' => $applied['maps'], 'inserted' => $applied['inserted'], 'after' => $afterHash]);
    echo 'PASS [catalog-rehearsal] ' . json_encode(['tables' => $plan['tables'], 'verification' => $plan['verification']], JSON_THROW_ON_ERROR) . "\n";

    $password = (string) getenv('VC_DEMO_PASSWORD');
    foreach (['admin' => 'ADMIN', 'guest' => 'CUSTOMER'] as $suffix => $role) {
        insertRow($target, 'nguoi_dung', ['email' => "integration-$suffix@example.test", 'ho_ten' => 'Tài khoản kiểm thử bản khôi phục',
            'so_dien_thoai' => '0900000000', 'mat_khau_ma_hoa' => password_hash($password, PASSWORD_DEFAULT), 'vai_tro' => $role]);
    }
    $root->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON $isolated.* TO 'vc_app'@'127.0.0.1'");
    echo "Catalog rehearsal is ready: $isolated\n";
}
