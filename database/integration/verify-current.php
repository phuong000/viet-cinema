<?php
declare(strict_types=1);

namespace VietCinema\Integration;

use App\Core\Database;

require __DIR__ . '/support.php';
require ROOT . '/bootstrap.php';

try {
    $directory = privateDirectory($argv[1] ?? '');
    $manifest = json_decode(file_get_contents($directory . '/database-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    $db = Database::connection();
    requireCondition($db->query('SELECT DATABASE()')->fetchColumn() === 'viet_cinema' && $manifest['database'] === 'viet_cinema',
        'This verification is for the current application database.');
    requireCondition(readSnapshot($db) === $manifest['tables'], 'The current dataset differs from the captured backup.');
    echo "All 15 current tables match the original backup. No real application row changed.\n";
} catch (\Throwable $error) {
    fwrite(STDERR, ($error instanceof \PDOException ? 'Read-only verification failed.' : $error->getMessage()) . "\n");
    exit(1);
}
