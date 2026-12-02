<?php
declare(strict_types=1);

function snapshotBeforeRoomStatus(PDO $db, array $tables, bool $hasRoomStatus): array
{
    $snapshot = [];
    foreach ($tables as $table) {
        $rows = $db->query("SELECT * FROM $table")->fetchAll();
        if ($hasRoomStatus && $table === 'PHONG_CHIEU') {
            foreach ($rows as &$row) {
                check($row['trang_thai'] === 'ACTIVE', 'Existing room did not inherit ACTIVE.');
                unset($row['trang_thai']);
            }
            unset($row);
        }
        $snapshot[$table] = array_map('serialize', $rows);
        sort($snapshot[$table], SORT_STRING);
    }
    return $snapshot;
}

function verifyRoomUpgrade(PDO $db, array $migration, array $tables): void
{
    $counts = VietCinema\Demo\seed($db, bin2hex(random_bytes(24)));
    $before = snapshotBeforeRoomStatus($db, $tables, false);
    applyDdl($db, $migration, $tables);
    check($before === snapshotBeforeRoomStatus($db, $tables, true), 'Existing data changed during migration.');
    echo 'PASS [upgrade] ACTIVE backfill; ' . array_sum($counts) . ' existing rows match across 15 tables' . "\n";

    $db->beginTransaction();
    try {
        $db->exec("INSERT INTO PHONG_CHIEU (ten_phong, so_hang, so_ghe_moi_hang) VALUES ('Upgrade fixture', 2, 3)");
        $room = $db->lastInsertId();
        check(value($db, 'SELECT trang_thai FROM PHONG_CHIEU WHERE ma_phong = ?', [$room]) === 'ACTIVE',
            'Legacy insert did not acquire ACTIVE.');
        foreach (['INACTIVE', 'MAINTENANCE', 'ACTIVE'] as $status) {
            query($db, 'UPDATE PHONG_CHIEU SET trang_thai = ? WHERE ma_phong = ?', [$status, $room]);
            check(value($db, 'SELECT trang_thai FROM PHONG_CHIEU WHERE ma_phong = ?', [$room]) === $status,
                'Valid room status did not round-trip.');
        }
        foreach (['active', 'INVALID', null] as $invalid) {
            try {
                query($db, 'UPDATE PHONG_CHIEU SET trang_thai = ? WHERE ma_phong = ?', [$invalid, $room]);
                throw new RuntimeException('Invalid room status was accepted.');
            } catch (PDOException $error) {
                check(in_array($error->errorInfo[1] ?? null, [1048, 3819], true), 'Unexpected room status error.');
            }
        }
        echo "PASS [upgrade] legacy insert, all three states, and CHECK/NOT NULL enforcement\n";
    } finally {
        $db->rollBack();
    }
}
