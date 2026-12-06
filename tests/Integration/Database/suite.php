<?php
declare(strict_types=1);

use App\Core\Database;
use function VietCinema\Demo\seed;

function scenario(string $kind, string $name, callable $test): void
{
    global $results;
    try {
        $test();
        $results[$kind]['PASS'] = ($results[$kind]['PASS'] ?? 0) + 1;
        echo "PASS [$kind] $name\n";
    } catch (Throwable $error) {
        $results[$kind]['FAIL'] = ($results[$kind]['FAIL'] ?? 0) + 1;
        $detail = $error instanceof PDOException
            ? 'SQLSTATE ' . $error->getCode() . ' MySQL ' . ($error->errorInfo[1] ?? '?')
            : $error->getMessage();
        echo "FAIL [$kind] $name ($detail)\n";
    }
}

function rolledBack(PDO $db, callable $operation): void
{
    $db->beginTransaction();
    try {
        $operation();
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}

function expectMySql(int|array $code, callable $operation): void
{
    $codes = (array) $code;
    $expected = implode('/', $codes);
    try {
        $operation();
    } catch (PDOException $error) {
        check(in_array($error->errorInfo[1] ?? null, $codes, true),
            'Expected MySQL ' . $expected . ', got ' . ($error->errorInfo[1] ?? '?'));
        if (array_intersect($codes, [1062, 1216, 1217, 1451, 1452]) !== []) {
            check(($error->errorInfo[0] ?? null) === '23000', 'Expected integrity-constraint SQLSTATE 23000.');
        }
        return;
    }
    throw new RuntimeException('Expected MySQL ' . $expected . ', statement succeeded.');
}

function appConnection(): PDO
{
    $password = getenv('VC_TEST_APP_PASSWORD');
    check(is_string($password) && $password !== '', 'Missing test account access.');
    return connection('viet_cinema_test', 'vc_app', $password);
}

function runSuite(PDO $root, string $mode): void
{
    $password = $mode === 'dev' ? getenv('VC_DEV_DB_PASSWORD') : bin2hex(random_bytes(24));
    $demoPassword = $mode === 'dev' ? getenv('VC_DEMO_PASSWORD') : bin2hex(random_bytes(24));
    check(is_string($password) && preg_match('/^[A-Za-z0-9_-]{16,64}$/D', $password) === 1
        && is_string($demoPassword) && strlen($demoPassword) >= 12 && strlen($demoPassword) <= 72
        && !str_contains($demoPassword, "\0"), 'Set valid VC_DEV_DB_PASSWORD and VC_DEMO_PASSWORD for -Dev.');
    $root->exec("CREATE USER 'vc_app'@'127.0.0.1' IDENTIFIED BY " . $root->quote($password));
    $root->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON viet_cinema_test.* TO 'vc_app'@'127.0.0.1'");
    putenv('VC_TEST_APP_PASSWORD=' . $password);
    $writer = appConnection();
    $counts = $mode === 'dev' ? seed($writer, $demoPassword, gmdate('Y-m-d H:i:s')) : seed($writer, $demoPassword);
    echo 'PASS [seed] ' . json_encode($counts, JSON_THROW_ON_ERROR) . "\n";
    if ($mode === 'dev') {
        echo "Local dev is ready: viet_cinema_test (vc_app), port " . getenv('VC_TEST_PORT') . "\n";
        return;
    }

    // Load the production class directly so the test never reads the local .env file.
    require dirname(__DIR__, 3) . '/app/Core/Database.php';
    $db = Database::connection();
    verifyInstance($db, 'viet_cinema_test');
    configureSession($db);
    require __DIR__ . '/constraints.php';
    require __DIR__ . '/protocols.php';
    require __DIR__ . '/concurrency.php';

    scenario('seed', 'Reject re-import and preserve existing rows', static function () use ($writer, $counts, $demoPassword): void {
        try {
            seed($writer, $demoPassword);
            throw new LogicException('Repeat seed was accepted.');
        } catch (RuntimeException $error) {
            check(str_starts_with($error->getMessage(), 'Seed requires empty tables.'), 'Unexpected seed error.');
        }
        foreach ($counts as $table => $count) {
            check((int) value($writer, "SELECT COUNT(*) FROM $table") === $count, 'Seed count drift in ' . $table);
        }
    });
    scenario('PDO', 'Core Database connection, utf8mb4, native prepared statement and seed query',
        static function () use ($db): void {
            check($db === Database::connection() && (int) $db->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION
                && !$db->getAttribute(PDO::ATTR_EMULATE_PREPARES), 'Core PDO options mismatch.');
            $session = query($db, 'SELECT @@character_set_client AS client_charset, @@character_set_connection AS connection_charset,
                @@character_set_results AS results_charset, @@collation_connection AS connection_collation,
                @@time_zone AS time_zone, @@transaction_isolation AS isolation')->fetch();
            check($session['client_charset'] === 'utf8mb4' && $session['connection_charset'] === 'utf8mb4'
                && $session['results_charset'] === 'utf8mb4' && $session['time_zone'] === '+00:00'
                && $session['isolation'] === 'READ-COMMITTED', 'PDO session mismatch: ' . json_encode($session));
            check(value($db, 'SELECT ho_ten FROM NGUOI_DUNG WHERE email = ?', ['demo3@example.test']) === 'Tài khoản mẫu 3'
                && value($db, 'SELECT ?', ['🎬']) === '🎬', 'PDO UTF-8 fixture query mismatch.');
            echo 'INFO [PDO] session collation ' . $session['connection_collation'] . "\n";
        });
    scenario('PDO', 'Independent connections, commit visibility, rollback and constraint exception',
        static function () use ($db, $writer): void {
            check(value($db, 'SELECT CONNECTION_ID()') !== value($writer, 'SELECT CONNECTION_ID()'), 'Shared connection.');
            $db->beginTransaction();
            $db->exec("INSERT INTO THE_LOAI (ma_the_loai, ten_the_loai) VALUES (100, 'Kiểm tra PDO')");
            check((int) value($writer, 'SELECT COUNT(*) FROM THE_LOAI WHERE ma_the_loai = 100') === 0, 'Dirty read.');
            $db->commit();
            try {
                check(value($writer, 'SELECT ten_the_loai FROM THE_LOAI WHERE ma_the_loai = 100') === 'Kiểm tra PDO',
                    'Committed row is invisible.');
                rolledBack($db, static function () use ($db): void {
                    expectMySql(1062, static fn () => $db->exec(
                        "INSERT INTO THE_LOAI (ma_the_loai, ten_the_loai) VALUES (100, 'Trùng')"));
                    $db->exec('DELETE FROM THE_LOAI WHERE ma_the_loai = 100');
                });
                check((int) value($db, 'SELECT COUNT(*) FROM THE_LOAI WHERE ma_the_loai = 100') === 1, 'Rollback failed.');
            } finally {
                $writer->exec('DELETE FROM THE_LOAI WHERE ma_the_loai = 100');
            }
        });
    runConstraints($db, $demoPassword);
    runProtocols($db);
    runConcurrency($root, $db);
    global $results;
    echo 'TOTAL [suite] ' . json_encode($results, JSON_THROW_ON_ERROR) . "\n";
    check(array_sum(array_column($results, 'FAIL')) === 0, 'One or more database scenarios failed.');
}
