<?php
declare(strict_types=1);

namespace VietCinema\Integration;

use App\Core\Database;
use PDO;
use Throwable;

require __DIR__ . '/support.php';
require ROOT . '/bootstrap.php';

try {
    $directory = privateDirectory($argv[1] ?? '');
    $dumpClient = realpath(($argv[2] ?? '') . '/mysqldump.exe');
    requireCondition($dumpClient !== false && is_file($dumpClient), 'mysqldump.exe was not found.');
    $dsn = (string) getenv('DB_DSN');
    requireCondition(preg_match('/\Amysql:host=127\.0\.0\.1;port=([0-9]+);dbname=viet_cinema;charset=utf8mb4\z/D', $dsn, $matches) === 1,
        'The backup requires the configured loopback viet_cinema database.');
    $db = Database::connection();
    $identity = $db->query("SELECT DATABASE() AS name, VERSION() AS version, @@port AS port")->fetch();
    requireCondition($identity['name'] === 'viet_cinema' && (int) $identity['port'] === (int) $matches[1], 'Backup database identity mismatch.');
    $schemaRows = $db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $tables = array_change_key_case($schemaRows, CASE_LOWER);
    requireCondition(count($tables) === count(KEYS) && array_diff_key(KEYS, $tables) === [] &&
        count(array_filter($tables, static fn ($engine): bool => $engine === 'InnoDB')) === count(KEYS),
        'The current database must contain exactly the 15 transactional schema 008 tables.');
    $before = readSnapshot($db);
    $dump = $directory . DIRECTORY_SEPARATOR . 'viet_cinema.sql';
    requireCondition(!file_exists($dump), 'The protected destination already has a SQL dump.');
    $client = clientFile($directory, (string) getenv('DB_USERNAME'), (string) getenv('DB_PASSWORD'), (int) $matches[1]);
    try {
        runClient([$dumpClient, '--defaults-file=' . $client, '--single-transaction', '--quick', '--skip-lock-tables',
            '--no-tablespaces', '--set-gtid-purged=OFF', '--hex-blob', '--skip-add-drop-table', '--no-create-db',
            '--skip-routines', '--skip-events', '--triggers', '--default-character-set=utf8mb4', '--result-file=' . $dump, 'viet_cinema'],
            null, $directory . '/backup-diagnostics.log');
    } finally {
        unlink($client);
    }
    requireCondition(is_file($dump) && filesize($dump) > 0, 'The logical dump is empty.');
    requireCondition($before === readSnapshot($db), 'Source rows changed during the backup. Use a fresh backup for approval.');
    $manifest = ['database' => 'viet_cinema', 'version' => $identity['version'], 'created_utc' => gmdate(DATE_ATOM),
        'dump_sha256' => hash_file('sha256', $dump), 'scope' => '15 application tables and their data; server routines and events excluded', 'tables' => $before];
    jsonFile($directory . '/database-manifest.json', $manifest);
    echo "Backup captured 15 tables. Live rows matched before and after the dump.\n";
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof \PDOException ? 'MySQL backup verification failed.' : $error->getMessage()) . "\n");
    exit(1);
}
