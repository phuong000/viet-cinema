<?php
declare(strict_types=1);

require __DIR__ . '/run.php';
require dirname(__DIR__, 3) . '/database/seeds/demo.php';
require __DIR__ . '/suite.php';
require __DIR__ . '/protocols.php';
require __DIR__ . '/concurrency.php';

[$script, $prefix, $action] = $argv;
$arguments = array_slice($argv, 3);
check(dirname($prefix) === dirname((string) getenv('VC_TEST_DATADIR'))
    && preg_match('/^race-[0-9a-f]{16}$/D', basename($prefix)), 'Invalid worker destination.');
$report = [];
$retries = [];
try {
    $db = appConnection();
    $db->exec('SET SESSION innodb_lock_wait_timeout = ' . ($action === 'timeout' ? '1' : '10'));
    $connectionId = (int) value($db, 'SELECT CONNECTION_ID()');
    $report['value'] = retryTransaction($db, static function () use ($db, $prefix, $action, $arguments, $connectionId): mixed {
        if ($action === 'deadlock' || $action === 'timeout') {
            $db->exec('UPDATE NGUOI_DUNG SET bi_khoa = 1 - bi_khoa WHERE ma_nguoi_dung = 12');
        }
        check(file_put_contents($prefix . '.ready', json_encode(['connection' => $connectionId], JSON_THROW_ON_ERROR)) !== false,
            'Cannot publish worker readiness.');
        return match ($action) {
            'schedule' => schedule($db, 1, $arguments[0], $arguments[1]),
            'seat' => hold($db, 101, 13, [11, 12]),
            'quota' => hold($db, 103, 14, [70], 5),
            'payment' => paymentResult($db, (int) $arguments[0], 10001),
            'scan' => scanTicket($db, (int) ($arguments[0] ?? 11), (int) ($arguments[0] ?? 11), 'ADMIN'),
            'review' => review($db, 1, 3, 1),
            'deadlock', 'timeout' => lockUser($db, 1) ?? true,
            default => throw new RuntimeException('Invalid worker action.'),
        };
    }, $retries);
} catch (Throwable $error) {
    $mysqlCode = $error instanceof PDOException ? ($error->errorInfo[1] ?? null) : null;
    if ($action === 'timeout' && $mysqlCode === 1205) {
        $report['value'] = false;
    } else {
        $report['error'] = $mysqlCode === null ? 'Worker failed' : 'MySQL ' . $mysqlCode;
    }
}
$report['retries'] = $retries;
check(file_put_contents($prefix . '.result', json_encode($report, JSON_THROW_ON_ERROR)) !== false, 'Cannot publish result.');
