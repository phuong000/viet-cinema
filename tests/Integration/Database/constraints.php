<?php
declare(strict_types=1);

function runConstraints(PDO $db, string $demoPassword): void
{
    // MySQL may return the generic FK error to an account with limited schema privileges.
    $missingParent = [1216, 1452];
    $referencedParent = [1217, 1451];
    $tests = [
        'A duplicate normalized email' => [1062, "UPDATE NGUOI_DUNG SET email = 'demo1@example.test' WHERE ma_nguoi_dung = 2"],
        'A uppercase email rejected' => [3819, "UPDATE NGUOI_DUNG SET email = 'Demo3@example.test' WHERE ma_nguoi_dung = 3"],
        'A spaced email rejected' => [3819, "UPDATE NGUOI_DUNG SET email = 'demo3@example.test ' WHERE ma_nguoi_dung = 3"],
        'A invalid role' => [3819, "UPDATE NGUOI_DUNG SET vai_tro = 'EDITOR' WHERE ma_nguoi_dung = 3"],
        'A invalid lock flag' => [3819, 'UPDATE NGUOI_DUNG SET bi_khoa = 2 WHERE ma_nguoi_dung = 3'],
        'A FK preserves customer history' => [$referencedParent, 'DELETE FROM NGUOI_DUNG WHERE ma_nguoi_dung = 3'],
        'B film-genre FK' => [$missingParent, 'INSERT INTO PHIM_THE_LOAI VALUES (1,999)'],
        'B duplicate film-genre' => [1062, 'INSERT INTO PHIM_THE_LOAI VALUES (1,1)'],
        'B invalid film state' => [3819, "UPDATE PHIM SET trang_thai = 'ENDED' WHERE ma_phim = 1"],
        'B invalid release interval' => [3819, "UPDATE PHIM SET ngay_ket_thuc = '2020-01-01' WHERE ma_phim = 1"],
        'C duplicate seat position' => [1062, "INSERT INTO GHE (ma_phong,hang_ghe,so_ghe,loai_ghe) VALUES (1,'A',1,'STANDARD')"],
        'C seat room FK' => [$missingParent, "INSERT INTO GHE (ma_phong,hang_ghe,so_ghe,loai_ghe) VALUES (999,'A',1,'STANDARD')"],
        'C show film FK' => [$missingParent, 'UPDATE SUAT_CHIEU SET ma_phim = 999 WHERE ma_suat = 30'],
        'C show room FK' => [$missingParent, 'UPDATE SUAT_CHIEU SET ma_phong = 999 WHERE ma_suat = 30'],
        'C invalid show times' => [3819, 'UPDATE SUAT_CHIEU SET gio_ket_thuc = gio_bat_dau WHERE ma_suat = 30'],
        'D seat/room composite FK' => [$missingParent, 'UPDATE CHI_TIET_GHE SET ma_ghe = 61 WHERE ma_don = 13'],
        'D show/room composite FK' => [$missingParent, 'UPDATE CHI_TIET_GHE SET ma_phong = 2, ma_ghe = 61 WHERE ma_don = 13'],
        'D order/show composite FK' => [$missingParent, 'UPDATE CHI_TIET_GHE SET ma_suat = 22 WHERE ma_don = 13'],
        'E invalid combo quantity' => [3819, 'UPDATE CHI_TIET_COMBO SET so_luong = 0 WHERE ma_don = 2'],
        'E negative amount' => [3819, 'UPDATE DON_DAT_VE SET tong_tien = -1 WHERE ma_don = 13'],
        'F duplicate attempt identifier' => [1062, "INSERT INTO THANH_TOAN (ma_thanh_toan, ma_don, phuong_thuc, so_tien, trang_thai)
            SELECT ma_thanh_toan, ma_don, phuong_thuc, so_tien, 'FAILED' FROM THANH_TOAN WHERE ma_thanh_toan = 1"],
        'F duplicate pending attempt' => [1062, "INSERT INTO THANH_TOAN (ma_don, phuong_thuc, so_tien) VALUES (13,'MOCK',9001)"],
        'F wrong received amount cannot be SUCCESS' => [3819, "UPDATE THANH_TOAN SET so_tien_nhan = so_tien + 1 WHERE ma_don = 3"],
        'F second acceptance after refund' => [1062, "INSERT INTO THANH_TOAN
            (ma_don, phuong_thuc, so_tien, trang_thai, ngay_thanh_toan, so_tien_nhan, cap_nhat_luc)
            SELECT ma_don, phuong_thuc, so_tien, 'SUCCESS', ngay_thanh_toan, so_tien_nhan, cap_nhat_luc
            FROM THANH_TOAN WHERE ma_don = 20"],
        'G duplicate ticket primary key' => [1062, "UPDATE VE_XEM_PHIM SET ma_ve = LPAD('1',32,'0') WHERE ma_don = 2"],
        'G duplicate QR' => [1062, "UPDATE VE_XEM_PHIM AS t JOIN VE_XEM_PHIM AS original ON original.ma_don = 1
            SET t.ma_qr = original.ma_qr WHERE t.ma_don = 2"],
        'G duplicate ticket per seat line' => [1062, "INSERT INTO VE_XEM_PHIM (ma_ve, ma_don, ma_ghe, ma_qr)
            SELECT LPAD('99',32,'0'), ma_don, ma_ghe, UNHEX(SHA2('unique-test-qr',256))
            FROM VE_XEM_PHIM WHERE ma_don = 2"],
        'G orphan ticket seat' => [$missingParent, 'UPDATE VE_XEM_PHIM SET ma_ghe = 180 WHERE ma_don = 2'],
        'G invalid star rating below range' => [3819, 'UPDATE DANH_GIA SET so_sao = 0 WHERE ma_danh_gia = 1'],
        'G invalid star rating above range' => [3819, 'UPDATE DANH_GIA SET so_sao = 6 WHERE ma_danh_gia = 1'],
        'G duplicate reviewer/film' => [1062, 'INSERT INTO DANH_GIA (ma_nguoi_dung, ma_phim, so_sao)
            SELECT ma_nguoi_dung, ma_phim, 5 FROM DANH_GIA WHERE ma_danh_gia = 1'],
    ];
    foreach ($tests as $name => [$code, $sql]) {
        scenario('constraint', $name, static fn () =>
            rolledBack($db, static fn () => expectMySql($code, static fn () => $db->exec($sql))));
    }
    scenario('PDO', 'A seed hash verification and locked-account fixture', static function () use ($db, $demoPassword): void {
        $users = query($db, 'SELECT mat_khau_ma_hoa, bi_khoa, vai_tro FROM NGUOI_DUNG ORDER BY ma_nguoi_dung')->fetchAll();
        check(count($users) === 12, 'Fixture account count.');
        foreach ($users as $index => $user) {
            $hash = $user['mat_khau_ma_hoa'];
            check($hash !== $demoPassword && password_verify($demoPassword, $hash)
                && (int) $user['bi_khoa'] === (int) ($index === 11)
                && $user['vai_tro'] === ($index < 2 ? 'ADMIN' : 'CUSTOMER'), 'Fixture password, role or lock flag mismatch.');
        }
    });
    scenario('constraint', 'D generated marker rejects HELD and SOLD duplicates, allows RELEASED history',
        static function () use ($db): void {
            rolledBack($db, static function () use ($db): void {
                createOrder($db, 90, 13);
                $insert = static fn () => insertSeat($db, 90, 1, 13);
                expectMySql(1062, $insert);
                $db->exec("UPDATE CHI_TIET_GHE SET trang_thai = 'SOLD' WHERE ma_don = 13");
                expectMySql(1062, $insert);
                releaseOrder($db, 13, 'EXPIRED');
                $insert();
                check((int) value($db, 'SELECT COUNT(*) FROM CHI_TIET_GHE WHERE ma_suat = 13 AND ma_ghe = 1') === 2
                    && (int) value($db, 'SELECT SUM(khoa_ghe) FROM CHI_TIET_GHE WHERE ma_suat = 13 AND ma_ghe = 1') === 1,
                    'Seat occupancy history mismatch.');
            });
        });
}
