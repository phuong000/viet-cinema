<?php
declare(strict_types=1);

function waitFor(callable $ready, string $failure, float $seconds = 8): mixed
{
    $deadline = microtime(true) + $seconds;
    do {
        $result = $ready();
        if ($result) {
            return $result;
        }
        usleep(25000);
    } while (microtime(true) < $deadline);
    throw new RuntimeException($failure);
}

function withContender(string $action, array $arguments, callable $exercise): void
{
    $runDir = dirname(getenv('VC_TEST_DATADIR'));
    $prefix = $runDir . '/race-' . bin2hex(random_bytes(8));
    $process = proc_open(
        [PHP_BINARY, __DIR__ . '/worker.php', $prefix, $action, ...array_map('strval', $arguments)],
        [0 => ['pipe', 'r'], 1 => ['file', $prefix . '.stdout', 'w'], 2 => ['file', $prefix . '.stderr', 'w']],
        $pipes
    );
    check(is_resource($process), 'Cannot start the second PDO process.');
    fclose($pipes[0]);
    try {
        $exercise($prefix);
    } finally {
        if (proc_get_status($process)['running']) {
            proc_terminate($process);
        }
        proc_close($process);
    }
}

function contenderRecord(string $file): ?array
{
    if (!is_file($file)) {
        return null;
    }
    // A Windows process may see the file just before the writer closes it.
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : null;
}

function waitForContention(PDO $observer, PDO $first, string $prefix): void
{
    $contender = waitFor(static fn () => contenderRecord($prefix . '.ready'), 'Second PDO did not become ready.');
    $firstId = (int) value($first, 'SELECT CONNECTION_ID()');
    check($firstId !== $contender['connection'], 'Expected independent sessions.');
    waitFor(static fn () => (int) value($observer, 'SELECT COUNT(*)
        FROM performance_schema.data_lock_waits w
        JOIN performance_schema.threads r ON r.THREAD_ID = w.REQUESTING_THREAD_ID
        JOIN performance_schema.threads b ON b.THREAD_ID = w.BLOCKING_THREAD_ID
        WHERE r.PROCESSLIST_ID = ? AND b.PROCESSLIST_ID = ?',
        [$contender['connection'], $firstId]) > 0, 'MySQL did not report the expected row-lock wait.');
}

function contenderResult(string $prefix): array
{
    $result = waitFor(static fn () => contenderRecord($prefix . '.result'), 'Second PDO did not finish.');
    check(!isset($result['error']), 'Second PDO error: ' . ($result['error'] ?? ''));
    return $result;
}

function compete(PDO $observer, PDO $db, string $action, array $arguments, callable $first): mixed
{
    $db->beginTransaction();
    try {
        $firstResult = $first();
        $result = null;
        withContender($action, $arguments, static function (string $prefix) use ($observer, $db, &$result): void {
            waitForContention($observer, $db, $prefix);
            $db->commit();
            $result = contenderResult($prefix)['value'];
        });
        return [$firstResult, $result];
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}

function retryTransaction(PDO $db, callable $operation, array &$errors): mixed
{
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $db->beginTransaction();
        try {
            $result = $operation();
            $db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $mysqlCode = $error instanceof PDOException ? ($error->errorInfo[1] ?? null) : null;
            if (!in_array($mysqlCode, [1213, 1205], true)) {
                throw $error;
            }
            $errors[] = $mysqlCode;
            if ($attempt === 3) {
                throw $error;
            }
            usleep(25000 * $attempt + random_int(0, 15000));
        }
    }
    throw new LogicException('Unreachable retry loop.');
}

function lockUser(PDO $db, int $id): void
{
    value($db, 'SELECT ma_nguoi_dung FROM NGUOI_DUNG WHERE ma_nguoi_dung = ? FOR UPDATE', [$id]);
}

function runConcurrency(PDO $observer, PDO $db): void
{
    scenario('concurrency', 'C room serialization admits one conflicting show', static function () use ($observer, $db): void {
        $start = '2026-12-30 10:00:00.000000';
        $end = '2026-12-30 11:40:00.000000';
        check(compete($observer, $db, 'schedule', [$start, $end],
            static fn () => schedule($db, 1, $start, $end)) === [true, false]
            && (int) value($db, 'SELECT COUNT(*) FROM SUAT_CHIEU WHERE ma_phong = 1 AND gio_bat_dau = ?', [$start]) === 1,
            'Conflicting shows were committed.');
    });
    scenario('concurrency', 'D overlapping multi-seat holds commit only one complete order',
        static function () use ($observer, $db): void {
            check(compete($observer, $db, 'seat', [], static fn () => hold($db, 100, 13, [10, 11])) === [true, false]
                && (int) value($db, 'SELECT COUNT(*) FROM CHI_TIET_GHE WHERE ma_don = 100 AND khoa_ghe = 1') === 2
                && (int) value($db, 'SELECT COUNT(*) FROM DON_DAT_VE WHERE ma_don = 101') === 0,
                'Unexpected committed seat or order.');
        });
    scenario('concurrency', 'E independent rooms contend for the last discount use',
        static function () use ($observer, $db): void {
            check(compete($observer, $db, 'quota', [], static fn () => hold($db, 102, 13, [13], 5)) === [true, false]
                && activeDiscountUses($db, 5, VietCinema\Demo\CLOCK) === 1
                && (int) value($db, 'SELECT COUNT(*) FROM DON_DAT_VE WHERE ma_don = 103') === 0,
                'Discount quota drift.');
        });
    scenario('concurrency', 'F duplicate payment callback issues one ticket across two connections',
        static function () use ($observer, $db): void {
            $attempt = attemptId($db, 15);
            check(compete($observer, $db, 'payment', [$attempt], static fn () =>
                    paymentResult($db, $attempt, 10001)) === ['SUCCESS', 'SUCCESS']
                && (int) value($db, 'SELECT COUNT(*) FROM VE_XEM_PHIM WHERE ma_don = 15') === 1
                && (int) value($db, 'SELECT COUNT(*) FROM THANH_TOAN WHERE ma_don = 15 AND khoa_thanh_cong = 1') === 1,
                'Duplicate payment or ticket persisted.');
        });
    scenario('concurrency', 'G two scans of one ticket commit exactly once', static function () use ($observer, $db): void {
        check(compete($observer, $db, 'scan', [], static fn () => scanTicket($db, 11, 11, 'ADMIN')) === [true, false]
            && value($db, 'SELECT trang_thai FROM VE_XEM_PHIM WHERE ma_don = 11') === 'USED', 'Duplicate scan accepted.');
    });
    scenario('concurrency', 'F refund wins against a simultaneous scan and voids the ticket',
        static function () use ($observer, $db): void {
            check(compete($observer, $db, 'scan', [12], static fn () => refund($db, 12, 'ADMIN')) === [true, false]
                && value($db, 'SELECT trang_thai FROM VE_XEM_PHIM WHERE ma_don = 12') === 'VOID', 'Refund/scan race.');
        });
    scenario('concurrency', 'G concurrent qualified review keeps one link and one review',
        static function () use ($observer, $db): void {
            $db->beginTransaction();
            try {
                $db->exec('UPDATE DON_DAT_VE SET ma_danh_gia = NULL WHERE ma_don = 1');
                $db->exec('DELETE FROM DANH_GIA WHERE ma_danh_gia = 1');
                $db->commit();
            } finally {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
            }
            check(compete($observer, $db, 'review', [], static fn () => review($db, 1, 3, 1)) === [true, false]
                && (int) value($db, 'SELECT COUNT(*) FROM DANH_GIA WHERE ma_nguoi_dung = 3 AND ma_phim = 1') === 1
                && (int) value($db, 'SELECT COUNT(*) FROM DON_DAT_VE d JOIN DANH_GIA dg USING (ma_danh_gia)
                    WHERE d.ma_don = 1 AND dg.ma_nguoi_dung = 3 AND dg.ma_phim = 1') === 1, 'Review race.');
        });
    scenario('concurrency', 'D real InnoDB deadlock rolls back and retries within the limit',
        static function () use ($observer, $db): void {
            $db->beginTransaction();
            try {
                // Lock more written rows to make the contender the usual deadlock victim.
                $db->exec('UPDATE NGUOI_DUNG SET bi_khoa = 1 - bi_khoa WHERE ma_nguoi_dung BETWEEN 1 AND 10');
                withContender('deadlock', [], static function (string $prefix) use ($observer, $db): void {
                    waitForContention($observer, $db, $prefix);
                    lockUser($db, 12);
                    $db->rollBack();
                    $result = contenderResult($prefix);
                    check($result['value'] && $result['retries'] === [1213], 'Expected exactly one deadlock retry.');
                });
                check((int) value($db, 'SELECT bi_khoa FROM NGUOI_DUNG WHERE ma_nguoi_dung = 12') === 0,
                    'Victim write was not rolled back before retry.');
                $db->exec('UPDATE NGUOI_DUNG SET bi_khoa = 1 WHERE ma_nguoi_dung = 12');
            } finally {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
            }
        });
    scenario('concurrency', 'D lock timeout stops after three attempts and rolls back each write',
        static function () use ($observer, $db): void {
            $db->beginTransaction();
            try {
                lockUser($db, 1);
                withContender('timeout', [], static function (string $prefix) use ($observer, $db): void {
                    waitForContention($observer, $db, $prefix);
                    $result = contenderResult($prefix);
                    check($result['value'] === false && $result['retries'] === [1205, 1205, 1205]
                        && (int) value($db, 'SELECT bi_khoa FROM NGUOI_DUNG WHERE ma_nguoi_dung = 12') === 1,
                        'Timeout retry or rollback mismatch.');
                });
            } finally {
                $db->rollBack();
            }
        });
}
