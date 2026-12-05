<?php
declare(strict_types=1);

function snapshotRows(PDO $db, array $tables, array $addedColumns = []): array
{
    $snapshot = [];
    foreach ($tables as $table) {
        $rows = $db->query("SELECT * FROM $table")->fetchAll();
        if (isset($addedColumns[$table])) {
            foreach ($rows as &$row) {
                foreach ($addedColumns[$table] as $column => $expected) {
                    check(array_key_exists($column, $row) && $row[$column] === $expected,
                        "Unexpected migration default for $table.$column.");
                    unset($row[$column]);
                }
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
    $counts = VietCinema\Demo\seed($db, bin2hex(random_bytes(24)), withCheckoutContact: false);
    $before = snapshotRows($db, $tables);
    applyDdl($db, $migration, $tables);
    check($before === snapshotRows($db, $tables, ['PHONG_CHIEU' => ['trang_thai' => 'ACTIVE']]),
        'Existing data changed during room migration.');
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

function verifyBookingContactUpgrade(PDO $db, array $migration, array $tables): void
{
    $before = snapshotRows($db, $tables);
    applyDdl($db, $migration, $tables);
    $columns = ['nguoi_dat_ho_ten', 'nguoi_dat_email', 'nguoi_dat_so_dien_thoai', 'nguoi_dat_ghi_chu'];
    check($before === snapshotRows($db, $tables, ['DON_DAT_VE' => array_fill_keys($columns, null)]),
        'Migration 008 changed existing data or fabricated a contact snapshot.');

    $db->beginTransaction();
    try {
        try {
            query($db, 'UPDATE DON_DAT_VE SET nguoi_dat_ho_ten = ? WHERE ma_don = 13', ['Thiếu liên hệ']);
            throw new RuntimeException('Partial contact snapshot was accepted.');
        } catch (PDOException $error) {
            check(($error->errorInfo[1] ?? null) === 3819, 'Unexpected partial contact error.');
        }
        $contact = ['Đỗ Ngọc Ánh', 'lien-he@example.test', '+84 912 345 678', 'Ghi chú bằng tiếng Việt'];
        query($db, 'UPDATE DON_DAT_VE SET nguoi_dat_ho_ten = ?, nguoi_dat_email = ?,
            nguoi_dat_so_dien_thoai = ?, nguoi_dat_ghi_chu = ? WHERE ma_don = 13', $contact);
        check(array_values($db->query('SELECT ' . implode(', ', $columns) . ' FROM DON_DAT_VE WHERE ma_don = 13')->fetch())
            === $contact, 'Contact snapshot changed on round trip.');
    } finally {
        $db->rollBack();
    }
    echo "PASS [upgrade 007 -> 008] preserved rows, NULL legacy contacts, partial CHECK and Vietnamese round trip\n";
}

function verifyManualPaymentUpgrade(PDO $db, array $migration, array $tables): void
{
    $before = snapshotRows($db, $tables);
    applyDdl($db, $migration, $tables);
    $columns = ['tao_luc', 'phien_cau_hinh', 'bao_chuyen_khoan_luc', 'ma_giao_dich_ngan_hang', 'nguoi_xac_nhan',
        'doi_soat_luc', 'ghi_chu_doi_soat', 'ly_do_doi_soat', 'khoa_thu_cong'];
    check($before === snapshotRows($db, $tables, ['THANH_TOAN' => array_fill_keys($columns, null)]),
        'Migration 009 changed existing rows or created manual audit values for old payments.');
    echo "PASS [upgrade 008 -> 009] all 15 tables preserved and legacy audit columns NULL\n";
}
