<?php
declare(strict_types=1);

namespace VietCinema\PaymentRelease;

use App\Core\Database;
use App\Services\Booking\PaymentMode;
use App\Services\Booking\PaymentSettings;
use PDO;
use PDOException;
use const VietCinema\Integration\{KEYS, ROOT};
use function VietCinema\Integration\{clientFile, fingerprints, inventory, jsonFile, privateDirectory, readSnapshot, requireCondition, runClient};

require_once __DIR__ . '/support.php';
require_once ROOT . '/tests/Integration/Database/run.php';

const ADDED = ['tao_luc', 'phien_cau_hinh', 'bao_chuyen_khoan_luc', 'ma_giao_dich_ngan_hang', 'nguoi_xac_nhan',
    'doi_soat_luc', 'ghi_chu_doi_soat', 'ly_do_doi_soat', 'khoa_thu_cong'];
const REQUIRED = ['ck_thanh_toan_thu_cong' => 'CHECK', 'fk_thanh_toan_nguoi_xac_nhan' => 'FOREIGN KEY',
    'uq_thanh_toan_gd_ngan_hang' => 'UNIQUE', 'uq_thanh_toan_thu_cong' => 'UNIQUE'];
const SETTINGS = ROOT . '/storage/uploads/payment-settings/live';

function evidence(string $path): array
{
    return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
}

function live(): PDO
{
    $db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=viet_cinema;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false, PDO::ATTR_TIMEOUT => 3,
    ]);
    $identity = $db->query('SELECT DATABASE(), CURRENT_USER(), @@port, @@bind_address,
        VERSION(), @@foreign_key_checks, @@performance_schema')->fetch(PDO::FETCH_NUM);
    requireCondition($identity === ['viet_cinema', 'root@localhost', 3306, '127.0.0.1', '8.0.30', 1, 1],
        'Unexpected target or missing checks.');
    \configureSession($db);
    return $db;
}

function sideEffects(PDO $db): array
{
    $static = (int) $db->query("SELECT COUNT(*) FROM information_schema.USER_PRIVILEGES
        WHERE GRANTEE = CONCAT(QUOTE('root'),'@',QUOTE('localhost'))
          AND PRIVILEGE_TYPE IN ('TRIGGER','EVENT','PROCESS','LOCK TABLES')")->fetchColumn();
    $routine = (int) $db->query("SELECT COUNT(*) FROM mysql.global_grants
        WHERE USER='root' AND HOST='localhost' AND PRIV='SHOW_ROUTINE'")->fetchColumn();
    requireCondition($static === 4 && $routine === 1, 'Root cannot fully verify metadata.');
    $counts = $db->query('SELECT
        (SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()) AS triggers,
        (SELECT COUNT(*) FROM information_schema.EVENTS) AS events,
        (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()) AS routines')->fetch();
    requireCondition(array_sum($counts) === 0, 'Unexpected trigger, event, or routine.');
    return $counts;
}

function locks(PDO $db, int $owner = 0): array
{
    $enabled = $db->query("SELECT ENABLED FROM performance_schema.setup_instruments
        WHERE NAME='wait/lock/metadata/sql/mdl'")->fetchColumn();
    requireCondition($enabled === 'YES', 'Metadata lock instrumentation is unavailable.');
    $schema = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    $names = implode(', ', array_map($db->quote(...), array_keys(KEYS)));
    $statement = $db->prepare("SELECT
        COUNT(DISTINCT CASE WHEN t.PROCESSLIST_ID = ? AND m.LOCK_STATUS = 'GRANTED' AND m.OBJECT_TYPE = 'TABLE'
            AND LOWER(m.OBJECT_NAME) IN ($names)
            THEN m.OBJECT_NAME END) AS protected_tables,
        COALESCE(SUM(t.PROCESSLIST_ID IS NULL OR t.PROCESSLIST_ID NOT IN (?, CONNECTION_ID())),0) AS other_locks
        FROM performance_schema.metadata_locks m LEFT JOIN performance_schema.threads t ON t.THREAD_ID = m.OWNER_THREAD_ID
        WHERE m.OBJECT_SCHEMA = ?");
    $statement->execute([$owner, $owner, $schema]);
    return $statement->fetch();
}

function assertNoWriters(PDO $db, int $guard = 0): void
{
    $sessions = (int) \value($db, "SELECT COUNT(*) FROM information_schema.PROCESSLIST
        WHERE ID NOT IN (CONNECTION_ID(), ?) AND (DB = DATABASE() OR USER IN ('root', 'vc_local_app'))", [$guard]);
    requireCondition($sessions === 0 && (int) locks($db, $guard)['other_locks'] === 0, 'Competing sessions or metadata locks found.');
}

function tableShape(PDO $db): string
{
    return preg_replace('/ AUTO_INCREMENT=\d+\b/', '', $db->query('SHOW CREATE TABLE THANH_TOAN')->fetch(PDO::FETCH_NUM)[1]);
}

function requiredConstraints(PDO $db): array
{
    $rows = $db->query("SELECT CONSTRAINT_NAME, CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME='THANH_TOAN' AND ENFORCED='YES'
          AND CONSTRAINT_NAME IN ('ck_thanh_toan_thu_cong','fk_thanh_toan_nguoi_xac_nhan',
          'uq_thanh_toan_gd_ngan_hang','uq_thanh_toan_thu_cong') ORDER BY CONSTRAINT_NAME")->fetchAll(PDO::FETCH_KEY_PAIR);
    requireCondition($rows === REQUIRED, 'Post-ALTER 009 constraint validation failed.');
    return $rows;
}

function oldPaymentFields(PDO $db): array
{
    $data = inventory($db);
    foreach ($data['thanh_toan'] as &$row) {
        foreach (ADDED as $column) {
            requireCondition(array_key_exists($column, $row) && $row[$column] === null, 'Historical payment audit field is not NULL.');
            unset($row[$column]);
        }
    }
    unset($row);
    return fingerprints($data);
}

function settingsHashes(string $path): array
{
    $hashes = [];
    if (is_dir($path)) {
        requireCondition(!is_link($path), 'Unexpected settings directory link.');
        foreach (new \FilesystemIterator($path) as $file) {
            requireCondition($file->isFile() && !$file->isLink(), 'Unexpected settings item.');
            $hash = hash_file('sha256', $file->getPathname());
            requireCondition(is_string($hash), 'Could not read a settings file.');
            $hashes[$file->getFilename()] = $hash;
        }
    }
    ksort($hashes);
    return $hashes;
}

function backup(string $directory, string $mysqlBin, int $guard = 0): void
{
    $db = live();
    $meta = sideEffects($db);
    assertNoWriters($db, $guard);
    $schema = \readMetadata($db, array_keys(KEYS));
    requireCondition(count($schema['tables']) === 15 && count($schema['columns']) === 104
        && count($schema['checks']) === 36
        && array_unique(array_column($schema['tables'], 'ENGINE')) === ['InnoDB'], 'Expected the 15 InnoDB tables of schema 008.');
    $source = settingsHashes(SETTINGS);
    $settingsCopy = $directory . '/payment-settings';
    requireCondition(mkdir($settingsCopy), 'Could not create the private settings backup.');
    foreach ($source as $name => $hash) {
        requireCondition(copy(SETTINGS . '/' . $name, $settingsCopy . '/' . $name), 'Could not back up payment settings.');
    }
    requireCondition($source === settingsHashes($settingsCopy) && $source === settingsHashes(SETTINGS),
        'Payment settings changed during backup.');
    $before = readSnapshot($db);
    $dump = $directory . '/viet_cinema.sql';
    $tool = realpath($mysqlBin . '/mysqldump.exe');
    requireCondition($tool !== false && !file_exists($dump), 'Invalid mysqldump or backup target.');
    runClient([$tool, '--no-defaults', '-h127.0.0.1', '-P3306', '-uroot', '--single-transaction', '--quick',
        '--skip-lock-tables', '--no-tablespaces', '--set-gtid-purged=OFF', '--hex-blob', '--skip-add-drop-table',
        '--routines', '--events', '--triggers', '--default-character-set=utf8mb4', '--result-file=' . $dump, 'viet_cinema'],
        null, $directory . '/backup-diagnostics.log');
    requireCondition(filesize($dump) > 0 && $before === readSnapshot($db) && $source === settingsHashes(SETTINGS),
        'Live data or settings changed during backup.');
    jsonFile($directory . '/database-manifest.json', ['created_utc' => gmdate(DATE_ATOM), 'tables' => $before,
        'settings' => $source, 'dump_sha256' => hash_file('sha256', $dump), 'payment_shape' => tableShape($db), 'metadata' => $meta]);
    echo 'PASS [backup] ' . json_encode(['tables' => count($before), 'films' => $before['phim']['count'],
        'showtimes' => $before['suat_chieu']['count'], 'payments' => $before['thanh_toan']['count'],
        'settings_files' => count($source), 'metadata' => $meta], JSON_THROW_ON_ERROR) . "\n";
}

function backupEvidence(string $directory): array
{
    $manifest = evidence($directory . '/database-manifest.json');
    requireCondition(hash_file('sha256', $directory . '/viet_cinema.sql') === $manifest['dump_sha256']
        && settingsHashes($directory . '/payment-settings') === $manifest['settings'], 'Fresh backup verification failed.');
    return $manifest;
}

function upgradeLocked(PDO $db, PDO $observer, array $manifest, array $migration, callable $record): array
{
    $connectionId = (int) $db->query('SELECT CONNECTION_ID()')->fetchColumn();
    $db->exec('SET SESSION lock_wait_timeout = 4');
    $db->exec('SET SESSION innodb_lock_wait_timeout = 4');
    $db->exec('LOCK TABLES ' . implode(' WRITE, ', array_keys(KEYS)) . ' WRITE');
    try {
        $state = locks($observer, $connectionId);
        requireCondition((int) $state['protected_tables'] === 15 && (int) $state['other_locks'] === 0,
            'Could not obtain exclusive protection for all 15 tables.');
        requireCondition(fingerprints(inventory($db)) === $manifest['tables'] && tableShape($db) === $manifest['payment_shape'],
            'Source data or THANH_TOAN schema differs from the freshly restored backup.');
        $sql = file_get_contents(ROOT . '/database/' . $migration['path']);
        requireCondition(hash('sha256', $sql) === $migration['sha256'], 'Migration checksum changed.');
        $record('ALTER_SENT');
        $start = hrtime(true);
        $db->exec($sql);
        $duration = (int) ((hrtime(true) - $start) / 1_000_000);
        $record('ALTER_ACKNOWLEDGED');
        $state = locks($observer, $connectionId);
        requireCondition((int) $state['protected_tables'] === 15 && (int) $state['other_locks'] === 0,
            'Table lock protection changed after ALTER.');
        requireCondition(oldPaymentFields($db) === $manifest['tables'], 'Data changed after ALTER.');
        return ['duration_ms' => $duration, 'shape' => tableShape($db), 'lock_count' => (int) $state['protected_tables']];
    } finally {
        $db->exec('UNLOCK TABLES');
    }
}

function rehearse(PDO $root): void
{
    $directory = privateDirectory((string) getenv('VC_INTEGRATION_BACKUP'));
    $manifest = backupEvidence($directory);
    $schema = 'viet_cinema_restore_check';
    $root->exec("CREATE DATABASE $schema CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    $db = \connection($schema);
    $tool = realpath((string) getenv('VC_INTEGRATION_MYSQL'));
    requireCondition($tool !== false && basename($tool) === 'mysql.exe', 'Invalid isolated restore client.');
    $client = clientFile($directory, 'vc_runner', (string) getenv('VC_TEST_ROOT_PASSWORD'), (int) getenv('VC_TEST_PORT'));
    try {
        runClient([$tool, '--defaults-file=' . $client, '--binary-mode', '--default-character-set=utf8mb4', $schema],
            $directory . '/viet_cinema.sql', $directory . '/restore-diagnostics.log');
    } finally {
        unlink($client);
    }
    requireCondition(readSnapshot($db) === $manifest['tables'], 'Restored rows do not match the 15-table backup.');
    $catalog = \loadManifest();
    $migrations = $catalog['migrations'];
    $migration = array_pop($migrations);
    $referenceSchema = 'viet_cinema_schema_test';
    $root->exec("CREATE DATABASE $referenceSchema CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    $reference = \connection($referenceSchema);
    $tables = [];
    foreach ($migrations as $earlier) {
        $tables = array_values(array_unique(array_merge($tables, $earlier['tables'])));
        \applyDdl($reference, $earlier, $tables);
    }
    requireCondition(tableShape($reference) === tableShape($db), 'Restored THANH_TOAN does not match canonical 008.');
    $result = upgradeLocked($db, \connection($schema), $manifest, $migration, static function (string $stage): void {});
    \applyDdl($reference, $migration, $tables);
    requireCondition(tableShape($reference) === $result['shape'], 'Restored upgrade does not match canonical 009.');
    $result['constraints'] = requiredConstraints($db);
    $result['migration_sha256'] = $migration['sha256'];
    $result['dump_sha256'] = $manifest['dump_sha256'];
    jsonFile($directory . '/verified-rehearsal.json', $result);
    echo 'PASS [payment-rehearsal] 15 tables restored and preserved; ALTER ' . $result['duration_ms'] . " ms; four constraints verified.\n";
}

function applyLive(string $directory, int $guard): void
{
    requireCondition(getenv('VC_PAYMENT_MODE') === 'disabled', 'Payment mode must be disabled.');
    $manifest = backupEvidence($directory);
    $proof = evidence($directory . '/verified-rehearsal.json');
    $entries = \loadManifest()['migrations'];
    $migration = end($entries);
    requireCondition($proof['dump_sha256'] === $manifest['dump_sha256'] && $proof['migration_sha256'] === $migration['sha256']
        && $proof['constraints'] === REQUIRED && $proof['lock_count'] === 15
        && $manifest['settings'] === settingsHashes(SETTINGS), 'Verified rehearsal or live settings have changed.');
    $journal = $directory . '/live-stage.json';
    requireCondition(!file_exists($journal), 'An ALTER attempt has been recorded; review the current schema.');
    $db = live();
    sideEffects($db);
    requireCondition($guard > 0, 'A maintenance guard is required.');
    assertAppLocked($db);
    assertNoWriters($db, $guard);
    $record = static fn (string $stage) => jsonFile($journal, ['stage' => $stage, 'utc' => gmdate(DATE_ATOM)]);
    $result = upgradeLocked($db, live(), $manifest, $migration, $record);
    requireCondition($result['shape'] === $proof['shape'] && $manifest['settings'] === settingsHashes(SETTINGS),
        'Production table definition or settings differ after ALTER.');
    $result['constraints'] = requiredConstraints($db);
    $result += maintenanceAppState();
    requireCondition($result['schema_ready'] && !$result['manual_enabled'] && !$result['mock_enabled'],
        'Application capability or payment mode failed verification.');
    $record('VERIFIED');
    $result['matched_tables'] = count($manifest['tables']);
    $result['preserved_rows'] = array_sum(array_column($manifest['tables'], 'count'));
    $result['films'] = $manifest['tables']['phim']['count'];
    $result['showtimes'] = $manifest['tables']['suat_chieu']['count'];
    $result['historical_payments'] = $manifest['tables']['thanh_toan']['count'];
    unset($result['shape']);
    jsonFile($directory . '/live-verified.json', $result);
    echo 'PASS [payment-apply] ' . json_encode($result, JSON_THROW_ON_ERROR) . "\n";
}

function maintenanceAppState(): array
{
    $appUser = getenv('DB_USERNAME');
    $appPassword = getenv('DB_PASSWORD');
    putenv('DB_USERNAME=root');
    putenv('DB_PASSWORD=');
    try {
        return appState();
    } finally {
        putenv($appUser === false ? 'DB_USERNAME' : 'DB_USERNAME=' . $appUser);
        putenv($appPassword === false ? 'DB_PASSWORD' : 'DB_PASSWORD=' . $appPassword);
    }
}

function assertAppLocked(PDO $db): void
{
    $locked = $db->query("SELECT account_locked FROM mysql.user WHERE User='vc_local_app' AND Host='127.0.0.1'")->fetchColumn();
    requireCondition($locked === 'Y', 'The live service account is no longer locked.');
}

function restoreAppAccess(PDO $db): void
{
    $db->exec("ALTER USER 'vc_local_app'@'127.0.0.1' ACCOUNT UNLOCK");
    requireCondition($db->query("SELECT account_locked FROM mysql.user WHERE User='vc_local_app' AND Host='127.0.0.1'")
        ->fetchColumn() === 'N', 'Could not restore the service account availability.');
}

function deploy(string $directory, string $mysqlBin, string $powerShell, int $restorePort): void
{
    requireCondition(getenv('VC_PAYMENT_MODE') === 'disabled' && getenv('DB_USERNAME') === 'vc_local_app'
        && getenv('DB_DSN') === 'mysql:host=127.0.0.1;port=3306;dbname=viet_cinema;charset=utf8mb4',
        'The application target, credentials or disabled mode do not match.');
    requireCondition($restorePort >= 1024 && $restorePort <= 65535 && $restorePort !== 3306, 'Invalid restore port.');
    $guard = live();
    sideEffects($guard);
    $possibleAccounts = $guard->query("SELECT CONCAT(User,'@',Host) FROM mysql.user
        WHERE account_locked='N' ORDER BY User, Host")->fetchAll(PDO::FETCH_COLUMN);
    requireCondition($possibleAccounts === ['root@localhost', 'vc_local_app@127.0.0.1']
        && (int) $guard->query('SELECT COUNT(*) FROM performance_schema.replication_connection_configuration')->fetchColumn() === 0,
        'Unexpected eligible MySQL account or replication configuration.');
    requireCondition((int) $guard->query("SELECT GET_LOCK('viet_cinema.payment_009', 0)")->fetchColumn() === 1,
        'Another deployment is already running.');
    assertNoWriters($guard);
    $guardId = (int) $guard->query('SELECT CONNECTION_ID()')->fetchColumn();
    $journal = $directory . '/live-stage.json';
    requireCondition(!is_file($journal) && !is_file($directory . '/database-manifest.json'), 'Use a fresh private deployment directory.');
    $appLocked = false;
    $verified = false;
    try {
        $guard->exec("ALTER USER 'vc_local_app'@'127.0.0.1' ACCOUNT LOCK");
        $appLocked = true;
        assertAppLocked($guard);
        assertNoWriters($guard);
        try {
            new PDO((string) getenv('DB_DSN'), (string) getenv('DB_USERNAME'), (string) getenv('DB_PASSWORD'),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
            throw new \RuntimeException('The app account can still connect.');
        } catch (PDOException $error) {
            requireCondition((int) ($error->errorInfo[1] ?? 0) === 3118, 'The app account lock did not reject clients as expected.');
        }
        $guard->exec('SET SESSION lock_wait_timeout = 4');
        $guard->exec('LOCK TABLES ' . implode(' READ, ', array_keys(KEYS)) . ' READ');
        try {
            backup($directory, $mysqlBin, $guardId);
            requireCondition(is_file($powerShell), 'The isolated launcher shell is missing.');
            $rehearsalLog = $directory . '/rehearsal-launcher.log';
            runClient([$powerShell, '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File',
                ROOT . '/tests/Integration/Database/run.ps1', '-PaymentRestore', '-BackupDirectory', $directory,
                '-MySqlBin', $mysqlBin, '-Php', PHP_BINARY, '-Port', (string) $restorePort], null, $rehearsalLog);
            $proof = evidence($directory . '/verified-rehearsal.json');
            $observer = live();
            $evidence = locks($observer, $guardId);
            requireCondition((int) $evidence['protected_tables'] === 15 && (int) $evidence['other_locks'] === 0,
                'The backup and rehearsal table locks did not remain held.');
            assertAppLocked($observer);
            $observer = null;
            echo 'PASS [payment-rehearsal] 15 tables restored and preserved; ALTER ' . (int) $proof['duration_ms'] . " ms.\n";
        } finally {
            $guard->exec('UNLOCK TABLES');
        }
        applyLive($directory, $guardId);
        $verified = true;
    } finally {
        if ($appLocked && ($verified || !is_file($journal))) {
            restoreAppAccess($guard);
        }
    }
}

function verifyAcknowledged(string $directory): void
{
    requireCondition(getenv('VC_PAYMENT_MODE') === 'disabled', 'Payment mode must be disabled.');
    $attempt = evidence($directory . '/live-stage.json');
    requireCondition($attempt['stage'] === 'ALTER_ACKNOWLEDGED' && !is_file($directory . '/live-verified.json'),
        'There is no acknowledged migration awaiting verification.');
    $manifest = backupEvidence($directory);
    $rehearsal = evidence($directory . '/verified-rehearsal.json');
    $entries = \loadManifest()['migrations'];
    requireCondition($rehearsal['dump_sha256'] === $manifest['dump_sha256']
        && $rehearsal['migration_sha256'] === end($entries)['sha256'], 'The rehearsal evidence no longer matches.');
    $db = live();
    assertAppLocked($db);
    sideEffects($db);
    assertNoWriters($db);
    $owner = (int) $db->query('SELECT CONNECTION_ID()')->fetchColumn();
    $db->exec('SET SESSION lock_wait_timeout = 4');
    $db->exec('LOCK TABLES ' . implode(' READ, ', array_keys(KEYS)) . ' READ');
    try {
        $observer = live();
        $lockState = locks($observer, $owner);
        requireCondition((int) $lockState['protected_tables'] === 15 && (int) $lockState['other_locks'] === 0,
            'Post-ALTER READ protection failed.');
        requireCondition(tableShape($db) === $rehearsal['shape'] && oldPaymentFields($db) === $manifest['tables']
            && settingsHashes(SETTINGS) === $manifest['settings'], 'Schema, historical data or payment settings changed.');
        $result = maintenanceAppState();
        requireCondition($result['schema_ready'] && !$result['manual_enabled'] && !$result['mock_enabled'],
            'Application capability or payment mode failed verification.');
        $result += ['constraints' => requiredConstraints($observer), 'alter_utc' => $attempt['utc'],
            'verified_utc' => gmdate(DATE_ATOM), 'read_lock_count' => (int) $lockState['protected_tables'],
            'tables' => array_map(static fn (array $row): int => $row['count'], $manifest['tables']),
            'preserved_rows' => array_sum(array_column($manifest['tables'], 'count'))];
        jsonFile($directory . '/live-verified.json', $result);
    } finally {
        $db->exec('UNLOCK TABLES');
    }
    restoreAppAccess($db);
    echo 'PASS [payment-postcheck] ' . json_encode($result, JSON_THROW_ON_ERROR) . "\n";
}

function appState(): array
{
    $db = Database::connection();
    requireCondition($db->query("SELECT CONCAT(DATABASE(), ':', @@port)")->fetchColumn() === 'viet_cinema:3306', 'Unexpected app database.');
    $settings = new PaymentSettings();
    $profile = $settings->current();
    return ['schema_ready' => PaymentMode::schemaReady(), 'manual_enabled' => PaymentMode::manualEnabled(),
        'mock_enabled' => PaymentMode::mockEnabled(), 'active_profile_valid' => $profile['version'] !== '',
        'bank_enabled' => $profile['bank_enabled'], 'cash_enabled' => $profile['cash_enabled'],
        'qr_image_ok' => $settings->qr($profile)->status === 200];
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    require ROOT . '/bootstrap.php';
    try {
        $mode = $argv[1] ?? '';
        if ($mode === 'status') {
            echo json_encode(appState(), JSON_THROW_ON_ERROR) . "\n";
        } elseif ($mode === 'backup') {
            backup(privateDirectory($argv[2] ?? ''), $argv[3] ?? '');
        } elseif ($mode === 'deploy-approved') {
            deploy(privateDirectory($argv[2] ?? ''), $argv[3] ?? '', $argv[4] ?? '', (int) ($argv[5] ?? 0));
        } elseif ($mode === 'verify-acknowledged') {
            verifyAcknowledged(privateDirectory($argv[2] ?? ''));
        } else {
            throw new \RuntimeException('Unknown payment release command.');
        }
    } catch (\Throwable $error) {
        $message = $error instanceof PDOException ? 'MySQL SQLSTATE ' . $error->getCode() . ' errno ' . ($error->errorInfo[1] ?? '?')
            : $error->getMessage();
        fwrite(STDERR, "STOP [payment-009] $message\n");
        exit(1);
    }
}
