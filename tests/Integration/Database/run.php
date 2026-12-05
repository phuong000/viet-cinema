<?php
declare(strict_types=1);

use App\Core\Database;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function value(PDO $db, string $sql, array $values = []): mixed
{
    return query($db, $sql, $values)->fetchColumn();
}

function connection(string $schema = '', string $user = 'vc_runner', ?string $password = null): PDO
{
    $port = getenv('VC_TEST_PORT');
    check(is_string($port) && ctype_digit($port) && (int) $port !== 3306
        && (int) $port >= 1024 && (int) $port <= 65535,
        'Missing isolated port. Run run.ps1.');
    $dsn = 'mysql:host=127.0.0.1;port=' . $port . ';charset=utf8mb4';
    if ($schema !== '') {
        check(in_array($schema, ['viet_cinema_test', 'viet_cinema_schema_test', 'viet_cinema_premium_demo', 'viet_cinema_rich_demo', 'viet_cinema_restore_check'], true), 'Unknown test database.');
        $dsn .= ';dbname=' . $schema;
    }
    putenv('DB_DSN=' . $dsn);
    putenv('DB_USERNAME=' . $user);
    putenv('DB_PASSWORD=' . ($password ?? getenv('VC_TEST_ROOT_PASSWORD')));
    $db = new PDO($dsn, $user, (string) getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    verifyInstance($db, $schema);
    configureSession($db);
    return $db;
}

function normalizedPath(string $path): string
{
    return strtolower(rtrim(str_replace('\\', '/', $path), '/'));
}

function verifyInstance(PDO $db, string $schema): array
{
    $expectedDirectory = getenv('VC_TEST_DATADIR');
    $expectedPid = getenv('VC_TEST_PID');
    $pidFile = getenv('VC_TEST_PID_FILE');
    check(is_string($expectedDirectory) && preg_match('~/mysql-test-[a-f0-9]{32}/data$~', normalizedPath($expectedDirectory)),
        'Missing launcher data-directory proof.');
    check(is_string($expectedPid) && ctype_digit($expectedPid), 'Missing launcher process identifier.');
    check(is_string($pidFile) && is_file($pidFile), 'Missing MySQL PID file.');
    check((int) file_get_contents($pidFile) === (int) $expectedPid, 'Launcher and MySQL PID file disagree.');
    $identity = $db->query(
        "SELECT DATABASE() AS selected_db, VERSION() AS version, @@version_comment AS edition,
            @@port AS port, @@datadir AS datadir, @@pid_file AS pid_file, @@bind_address AS bind_address,
            @@lower_case_table_names AS lower_case_names, @@default_storage_engine AS engine,
            @@character_set_server AS server_charset, @@collation_server AS server_collation,
            @@foreign_key_checks AS foreign_key_checks,
            @@GLOBAL.time_zone AS server_time_zone, @@GLOBAL.sql_mode AS sql_mode,
            CURRENT_USER() AS authenticated_account"
    )->fetch();
    check(normalizedPath($identity['datadir']) === normalizedPath($expectedDirectory)
        && normalizedPath($identity['pid_file']) === normalizedPath($pidFile)
        && (string) $identity['port'] === getenv('VC_TEST_PORT')
        && ($identity['selected_db'] ?? '') === $schema && $identity['bind_address'] === '127.0.0.1',
        'Isolated MySQL identity mismatch.');
    check($identity['version'] === '8.0.30' && str_contains($identity['edition'], 'MySQL Community')
        && $identity['engine'] === 'InnoDB' && $identity['server_time_zone'] === '+00:00'
        && (int) $identity['foreign_key_checks'] === 1
        && str_contains($identity['sql_mode'], 'STRICT_TRANS_TABLES'), 'MySQL runtime does not match baseline.');
    return $identity;
}

function configureSession(PDO $db): void
{
    $db->exec("SET time_zone = '+00:00'");
    $db->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
}

function loadManifest(): array
{
    $directory = dirname(__DIR__, 3) . '/database/';
    $manifest = json_decode(file_get_contents($directory . 'manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    check(array_column($manifest['migrations'], 'id') === ['001', '002', '003', '004', '005', '006', '007', '008', '009'], 'Migration sequence.');
    $entries = [$manifest['schema'], ...$manifest['migrations']];
    foreach ($entries as $entry) {
        $path = $directory . $entry['path'];
        check(hash_file('sha256', $path) === $entry['sha256'], 'Checksum mismatch for ' . $entry['path']);
    }
    echo 'PASS [manifest] SHA-256 ' . count($entries) . '/' . count($entries) . "\n";
    return $manifest;
}

function tableNames(PDO $db): array
{
    return array_map('strtoupper', $db->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"
    )->fetchAll(PDO::FETCH_COLUMN));
}

function applyDdl(PDO $db, array $entry, array $expectedTables): void
{
    $sql = file_get_contents(dirname(__DIR__, 3) . '/database/' . $entry['path']);
    check(is_string($sql) && hash('sha256', $sql) === $entry['sha256'], 'DDL content changed after checksum verification.');
    $operation = $entry['operation'] ?? 'CREATE TABLE';
    check(in_array($operation, ['CREATE TABLE', 'ALTER TABLE'], true), 'Unsupported DDL operation.');
    $statements = preg_split('/;[ \t]*(?:\r?\n|$)/', trim($sql), -1, PREG_SPLIT_NO_EMPTY);
    check(count($statements) === $entry['statement_count'], 'DDL statement count for ' . $entry['path']);
    foreach ($statements as $index => $statement) {
        check(preg_match('/\A(?:\s*--[^\n]*\n)*\s*' . $operation . '\b/i', $statement) === 1, 'Unexpected DDL statement.');
        try {
            $db->exec($statement);
        } catch (PDOException $error) {
            throw new RuntimeException(
                sprintf('%s statement %d SQLSTATE %s MySQL %s', $entry['path'], $index + 1,
                    $error->getCode(), $error->errorInfo[1] ?? '?'),
                0,
                $error
            );
        }
    }
    sort($expectedTables);
    check(tableNames($db) === $expectedTables, 'Unexpected tables after ' . $entry['path']);
    echo 'PASS [DDL] ' . gmdate('Y-m-d\TH:i:s\Z') . ' ' . value($db, 'SELECT DATABASE()') . ' '
        . $entry['path'] . ' ' . $entry['sha256'] . ' (' . count($statements) . " $operation)\n";
}

function readMetadata(PDO $db, array $tables): array
{
    $queries = [
        'tables' => ["TABLE_NAME, ENGINE, TABLE_COLLATION, ROW_FORMAT", 'TABLES', 'TABLE_SCHEMA', 'TABLE_NAME'],
        'columns' => ["TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT,
            CHARACTER_SET_NAME, COLLATION_NAME, EXTRA, GENERATION_EXPRESSION", 'COLUMNS', 'TABLE_SCHEMA',
            'TABLE_NAME, ORDINAL_POSITION'],
        'constraints' => ["TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE, ENFORCED", 'TABLE_CONSTRAINTS',
            'CONSTRAINT_SCHEMA', 'TABLE_NAME, CONSTRAINT_TYPE, CONSTRAINT_NAME'],
        'keys' => ["TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, ORDINAL_POSITION, POSITION_IN_UNIQUE_CONSTRAINT,
            REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME", 'KEY_COLUMN_USAGE', 'CONSTRAINT_SCHEMA',
            'TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION'],
        'checks' => ['CONSTRAINT_NAME, CHECK_CLAUSE', 'CHECK_CONSTRAINTS', 'CONSTRAINT_SCHEMA', 'CONSTRAINT_NAME'],
        'foreign_actions' => ['TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, UNIQUE_CONSTRAINT_NAME,
            MATCH_OPTION, DELETE_RULE, UPDATE_RULE', 'REFERENTIAL_CONSTRAINTS', 'CONSTRAINT_SCHEMA',
            'TABLE_NAME, CONSTRAINT_NAME'],
        'indexes' => ['TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION, SUB_PART,
            INDEX_TYPE, IS_VISIBLE, EXPRESSION', 'STATISTICS', 'TABLE_SCHEMA', 'TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX'],
    ];
    foreach ($queries as $section => [$columns, $source, $schemaColumn, $order]) {
        $metadata[$section] = $db->query("SELECT $columns FROM information_schema.$source
            WHERE $schemaColumn = DATABASE() ORDER BY $order")->fetchAll();
    }
    foreach ($tables as $table) {
        $definition = $db->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM)[1];
        $metadata['show_create'][$table] = preg_replace('/ AUTO_INCREMENT=[0-9]+\b/', '', $definition);
    }
    return $metadata;
}

function verifyMetadata(array $metadata, array $manifest): void
{
    $expected = ['PRIMARY KEY' => 15, 'FOREIGN KEY' => 20, 'UNIQUE' => 15, 'CHECK' => 37];
    $counts = array_count_values(array_column($metadata['constraints'], 'CONSTRAINT_TYPE'));
    ksort($counts);
    ksort($expected);
    check($counts === $expected, 'Unexpected PK/FK/UK/CHECK totals: ' . json_encode($counts));
    $ordinaryIndexes = array_filter($metadata['indexes'], static fn (array $row): bool =>
        (int) $row['NON_UNIQUE'] === 1 && (int) $row['SEQ_IN_INDEX'] === 1);
    $generated = array_values(array_map(static fn (array $row): string => $row['COLUMN_NAME'],
        array_filter($metadata['columns'], static fn (array $row): bool => $row['EXTRA'] === 'STORED GENERATED')));
    $autoIncrement = array_filter($metadata['columns'], static fn (array $row): bool => $row['EXTRA'] === 'auto_increment');
    check(count($metadata['tables']) === 15 && count($metadata['columns']) === 113
        && count($ordinaryIndexes) === 17 && count($autoIncrement) === 11
        && $generated === ['khoa_ghe', 'khoa_dang_xu_ly', 'khoa_thanh_cong', 'khoa_thu_cong'],
        'Unexpected table/column/index/auto-increment/generated totals.');
    foreach ($metadata['tables'] as $row) {
        check($row['ENGINE'] === $manifest['engine'] && $row['TABLE_COLLATION'] === $manifest['collation'],
            'Unexpected engine or collation: ' . $row['TABLE_NAME']);
    }
    foreach ($metadata['constraints'] as $row) {
        check($row['ENFORCED'] === 'YES', 'Disabled constraint: ' . $row['CONSTRAINT_NAME']);
    }
    foreach ($metadata['foreign_actions'] as $row) {
        $delete = strtoupper($row['TABLE_NAME']) === 'PHIM_THE_LOAI' ? 'CASCADE' : 'RESTRICT';
        check($row['DELETE_RULE'] === $delete && $row['UPDATE_RULE'] === 'RESTRICT',
            'Unexpected FK actions: ' . $row['CONSTRAINT_NAME']);
    }
    echo "PASS [metadata] 15 tables, 113 columns, 15 PK, 20 FK, 15 UK, 37 CHECK, 17 ordinary indexes,"
        . " 11 AUTO_INCREMENT, 4 STORED GENERATED, InnoDB utf8mb4_0900_ai_ci\n";
}

function provision(PDO $root, bool $upgrade = false): void
{
    $manifest = loadManifest();
    $schemas = ['viet_cinema_schema_test', 'viet_cinema_test'];
    $tables = array_values(array_unique(array_merge(...array_column($manifest['migrations'], 'tables'))));
    foreach ($schemas as $schema) {
        check((int) value($root, 'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$schema]) === 0,
            'Target database already exists: ' . $schema);
    }
    foreach ($schemas as $schema) {
        $root->exec("CREATE DATABASE $schema CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    }
    $direct = connection($schemas[0]);
    applyDdl($direct, $manifest['schema'], $tables);
    $migrated = connection($schemas[1]);
    $applied = [];
    foreach ($manifest['migrations'] as $migration) {
        $applied = array_values(array_unique(array_merge($applied, $migration['tables'])));
        if ($upgrade && $migration['id'] === '007') {
            require __DIR__ . '/upgrade.php';
            verifyRoomUpgrade($migrated, $migration, $applied);
            continue;
        }
        if ($upgrade && $migration['id'] === '008') {
            verifyBookingContactUpgrade($migrated, $migration, $applied);
            continue;
        }
        if ($upgrade && $migration['id'] === '009') {
            verifyManualPaymentUpgrade($migrated, $migration, $applied);
            continue;
        }
        applyDdl($migrated, $migration, $applied);
    }
    $snapshot = readMetadata($direct, $tables);
    $migration = readMetadata($migrated, $tables);
    foreach ($snapshot as $section => $rows) {
        check($rows === $migration[$section], 'Schema discrepancy in ' . $section);
    }
    verifyMetadata($snapshot, $manifest);
    $runDir = dirname(getenv('VC_TEST_DATADIR'));
    foreach ([$schemas[0] => $snapshot, $schemas[1] => $migration] as $schema => $metadata) {
        check(file_put_contents($runDir . '/' . $schema . '.json',
            json_encode($metadata, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n") !== false, 'Cannot save metadata.');
    }
    echo "PASS [metadata] INFORMATION_SCHEMA and SHOW CREATE TABLE match (excluding sequence counters)\n";
}

function main(string $mode): void
{
    if ($mode === 'ready') {
        $deadline = microtime(true) + 20;
        do {
            try {
                $db = connection();
                $identity = verifyInstance($db, '');
                $identity['pid'] = (int) getenv('VC_TEST_PID');
                echo 'PASS [runtime] ' . json_encode($identity, JSON_THROW_ON_ERROR) . "\n";
                return;
            } catch (PDOException $error) {
                usleep(150000);
            }
        } while (microtime(true) < $deadline);
        throw $error;
    }
    $root = connection();
    if ($mode === 'shutdown') {
        $root->exec('SHUTDOWN');
        return;
    }
    if ($mode === 'catalog-rehearsal') {
        main('rich');
        require dirname(__DIR__, 3) . '/database/integration/rehearse.php';
        \VietCinema\Integration\rehearse($root);
        return;
    }
    if ($mode === 'payment-rehearsal') {
        require dirname(__DIR__, 3) . '/database/integration/payment-009.php';
        \VietCinema\PaymentRelease\rehearse($root);
        return;
    }
    if ($mode === 'rich') {
        $schema = 'viet_cinema_rich_demo';
        $manifest = loadManifest();
        $tables = array_values(array_unique(array_merge(...array_column($manifest['migrations'], 'tables'))));
        check((int) value($root, 'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$schema]) === 0,
            'The launcher requires a fresh isolated MySQL instance.');
        $root->exec("CREATE DATABASE $schema CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
        $db = connection($schema);
        applyDdl($db, $manifest['schema'], $tables);
        require dirname(__DIR__, 3) . '/bootstrap.php';
        require dirname(__DIR__, 3) . '/database/seeds/rich-catalog.php';
        $appPassword = getenv('VC_DEV_DB_PASSWORD');
        $demoPassword = getenv('VC_DEMO_PASSWORD');
        check(is_string($appPassword) && preg_match('/\A[A-Za-z0-9_-]{16,64}\z/D', $appPassword) === 1
            && is_string($demoPassword), 'Missing isolated database or customer credentials.');
        $started = hrtime(true);
        $stats = \VietCinema\RichCatalog\seed($db, $demoPassword, (int) getenv('VC_TEST_PORT'));
        $stats['seed_ms'] = (int) ((hrtime(true) - $started) / 1_000_000);
        $second = \VietCinema\RichCatalog\seed($db, $demoPassword, (int) getenv('VC_TEST_PORT'));
        check($second['result'] === 'already_installed' && $second['counts'] === $stats['counts'], 'Rich Catalog re-run changed record counts.');
        $stats['rerun'] = $second['result'];
        $root->exec("CREATE USER 'vc_app'@'127.0.0.1' IDENTIFIED BY " . $root->quote($appPassword));
        $root->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON $schema.* TO 'vc_app'@'127.0.0.1'");
        echo 'PASS [rich-catalog] ' . json_encode($stats, JSON_THROW_ON_ERROR) . "\n";
        echo "Local dev is ready: $schema\n";
        return;
    }
    if ($mode === 'premium') {
        $schema = 'viet_cinema_premium_demo';
        $manifest = loadManifest();
        $tables = array_values(array_unique(array_merge(...array_column($manifest['migrations'], 'tables'))));
        check((int) value($root, 'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$schema]) === 0,
            'The dedicated demo schema must not already exist.');
        $root->exec("CREATE DATABASE $schema CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
        $db = connection($schema);
        applyDdl($db, $manifest['schema'], $tables);
        require dirname(__DIR__, 3) . '/database/seeds/premium-demo.php';
        $appPassword = getenv('VC_DEV_DB_PASSWORD');
        check(is_string($appPassword) && preg_match('/\A[0-9a-f]{48}\z/D', $appPassword) === 1, 'Missing isolated demo app credential.');
        $demoPassword = getenv('VC_DEMO_PASSWORD');
        check(is_string($demoPassword) && preg_match('/\A[0-9a-f]{48}\z/D', $demoPassword) === 1, 'Missing isolated demo account credential.');
        $stats = \VietCinema\PremiumDemo\seed($db, $demoPassword, (int) getenv('VC_TEST_PORT'));
        $root->exec("CREATE USER 'vc_app'@'127.0.0.1' IDENTIFIED BY " . $root->quote($appPassword));
        $root->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON $schema.* TO 'vc_app'@'127.0.0.1'");
        echo 'PASS [premium-demo] ' . json_encode($stats, JSON_THROW_ON_ERROR) . "\n";
        echo "Local dev is ready: $schema\n";
        return;
    }
    check(in_array($mode, ['schema', 'test', 'dev', 'upgrade', 'manual-payment-test'], true), 'Run through run.ps1.');
    require dirname(__DIR__, 3) . '/database/seeds/demo.php';
    provision($root, $mode === 'upgrade');
    if (in_array($mode, ['test', 'dev', 'manual-payment-test'], true)) {
        require __DIR__ . '/suite.php';
        runSuite($root, $mode === 'manual-payment-test' ? 'dev' : $mode);
    }
    if ($mode === 'manual-payment-test') {
        echo "Manual payment fixture is ready: viet_cinema_test\n";
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $mode = $argv[1] ?? '';
    try {
        main($mode);
    } catch (Throwable $error) {
        $status = $mode === 'ready' ? 'BLOCKED' : 'FAIL';
        $detail = $error instanceof PDOException
            ? 'SQLSTATE ' . $error->getCode() . ' MySQL ' . ($error->errorInfo[1] ?? '?')
            : $error->getMessage();
        fwrite(STDERR, "$status [$mode] $detail\n");
        exit(1);
    }
}
