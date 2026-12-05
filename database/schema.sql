-- Viet Cinema | MySQL 8.0.30 | 3.1C approved baseline
-- Apply to a selected empty schema with a UTC session. See database/README.md.

-- 001_auth.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE NGUOI_DUNG (
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ho_ten VARCHAR(150) NOT NULL,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    so_dien_thoai VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    ngay_sinh DATE NULL DEFAULT NULL,
    mat_khau_ma_hoa VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    vai_tro VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'CUSTOMER',
    bi_khoa TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (ma_nguoi_dung),
    UNIQUE KEY uq_nguoi_dung_email (email),
    CONSTRAINT ck_nguoi_dung_email CHECK (OCTET_LENGTH(email) > 0 AND CAST(email AS BINARY) = CAST(LOWER(TRIM(email)) AS BINARY)),
    CONSTRAINT ck_nguoi_dung_vai_tro CHECK (vai_tro IN ('ADMIN', 'CUSTOMER')),
    CONSTRAINT ck_nguoi_dung_bi_khoa CHECK (bi_khoa IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 002_catalog.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE PHIM (
    ma_phim BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_phim VARCHAR(200) NOT NULL,
    thoi_luong SMALLINT UNSIGNED NOT NULL,
    ngay_khoi_chieu DATE NULL DEFAULT NULL,
    gioi_han_tuoi TINYINT UNSIGNED NULL DEFAULT NULL,
    dao_dien VARCHAR(255) NULL DEFAULT NULL,
    dien_vien TEXT NULL,
    mo_ta TEXT NULL,
    poster VARCHAR(2048) NULL DEFAULT NULL,
    trailer VARCHAR(2048) NULL DEFAULT NULL,
    trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'DRAFT',
    ngay_ket_thuc DATE NULL DEFAULT NULL,
    PRIMARY KEY (ma_phim),
    KEY ix_phim_hien_thi (trang_thai, ngay_khoi_chieu, ma_phim),
    CONSTRAINT ck_phim_thoi_luong CHECK (thoi_luong > 0),
    CONSTRAINT ck_phim_ngay CHECK (ngay_khoi_chieu IS NULL OR ngay_ket_thuc IS NULL OR ngay_ket_thuc >= ngay_khoi_chieu),
    CONSTRAINT ck_phim_trang_thai CHECK (trang_thai IN ('DRAFT', 'PUBLISHED', 'ARCHIVED'))
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE THE_LOAI (
    ma_the_loai BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_the_loai VARCHAR(100) NOT NULL,
    PRIMARY KEY (ma_the_loai)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE PHIM_THE_LOAI (
    ma_phim BIGINT UNSIGNED NOT NULL,
    ma_the_loai BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (ma_phim, ma_the_loai),
    KEY ix_phim_the_loai_the_loai (ma_the_loai, ma_phim),
    CONSTRAINT fk_phim_the_loai_phim FOREIGN KEY (ma_phim)
        REFERENCES PHIM (ma_phim) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_phim_the_loai_the_loai FOREIGN KEY (ma_the_loai)
        REFERENCES THE_LOAI (ma_the_loai) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE DANH_GIA (
    ma_danh_gia BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ma_phim BIGINT UNSIGNED NOT NULL,
    so_sao TINYINT UNSIGNED NOT NULL,
    binh_luan VARCHAR(2000) NULL DEFAULT NULL,
    ngay_tao DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (ma_danh_gia),
    UNIQUE KEY uq_danh_gia_nguoi_phim (ma_nguoi_dung, ma_phim),
    KEY ix_danh_gia_phim (ma_phim, ngay_tao, ma_danh_gia),
    CONSTRAINT ck_danh_gia_so_sao CHECK (so_sao BETWEEN 1 AND 5),
    CONSTRAINT fk_danh_gia_nguoi_dung FOREIGN KEY (ma_nguoi_dung)
        REFERENCES NGUOI_DUNG (ma_nguoi_dung) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_danh_gia_phim FOREIGN KEY (ma_phim)
        REFERENCES PHIM (ma_phim) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 003_exhibition.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE PHONG_CHIEU (
    ma_phong BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_phong VARCHAR(100) NOT NULL,
    so_hang SMALLINT UNSIGNED NOT NULL,
    so_ghe_moi_hang SMALLINT UNSIGNED NOT NULL,
    trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'ACTIVE',
    PRIMARY KEY (ma_phong),
    CONSTRAINT ck_phong_chieu_kich_thuoc CHECK (so_hang > 0 AND so_ghe_moi_hang > 0),
    CONSTRAINT ck_phong_chieu_trang_thai CHECK (trang_thai IN ('ACTIVE', 'INACTIVE', 'MAINTENANCE'))
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE GHE (
    ma_ghe BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_phong BIGINT UNSIGNED NOT NULL,
    hang_ghe VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    so_ghe SMALLINT UNSIGNED NOT NULL,
    loai_ghe VARCHAR(40) NOT NULL,
    PRIMARY KEY (ma_ghe),
    UNIQUE KEY uq_ghe_vi_tri (ma_phong, hang_ghe, so_ghe),
    UNIQUE KEY uq_ghe_phong (ma_ghe, ma_phong),
    CONSTRAINT ck_ghe_so_ghe CHECK (so_ghe > 0),
    CONSTRAINT ck_ghe_hang CHECK (OCTET_LENGTH(hang_ghe) > 0 AND CAST(hang_ghe AS BINARY) = CAST(UPPER(TRIM(hang_ghe)) AS BINARY)),
    CONSTRAINT fk_ghe_phong FOREIGN KEY (ma_phong)
        REFERENCES PHONG_CHIEU (ma_phong) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE SUAT_CHIEU (
    ma_suat BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_phim BIGINT UNSIGNED NOT NULL,
    ma_phong BIGINT UNSIGNED NOT NULL,
    gio_bat_dau DATETIME(6) NOT NULL,
    gio_ket_thuc DATETIME(6) NOT NULL,
    dinh_dang VARCHAR(40) NOT NULL,
    gia_ve DECIMAL(14,0) NOT NULL,
    trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'DRAFT',
    PRIMARY KEY (ma_suat),
    UNIQUE KEY uq_suat_chieu_phong (ma_suat, ma_phong),
    KEY ix_suat_chieu_lich_phong (ma_phong, gio_bat_dau, gio_ket_thuc),
    KEY ix_suat_chieu_phim (ma_phim, trang_thai, gio_bat_dau),
    CONSTRAINT ck_suat_chieu_gio CHECK (gio_ket_thuc > gio_bat_dau),
    CONSTRAINT ck_suat_chieu_gia CHECK (gia_ve >= 0),
    CONSTRAINT ck_suat_chieu_trang_thai CHECK (trang_thai IN ('DRAFT', 'OPEN', 'CLOSED', 'CANCELLED')),
    CONSTRAINT fk_suat_chieu_phim FOREIGN KEY (ma_phim)
        REFERENCES PHIM (ma_phim) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_suat_chieu_phong FOREIGN KEY (ma_phong)
        REFERENCES PHONG_CHIEU (ma_phong) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 004_booking_catalog.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE COMBO (
    ma_combo BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_combo VARCHAR(150) NOT NULL,
    mo_ta VARCHAR(1000) NULL DEFAULT NULL,
    gia DECIMAL(14,0) NOT NULL,
    hinh_anh VARCHAR(2048) NULL DEFAULT NULL,
    hoat_dong TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (ma_combo),
    CONSTRAINT ck_combo_gia CHECK (gia >= 0),
    CONSTRAINT ck_combo_hoat_dong CHECK (hoat_dong IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE MA_GIAM_GIA (
    ma_giam_gia BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_code VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    loai_giam VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL,
    gia_tri_giam DECIMAL(16,2) NOT NULL,
    han_su_dung DATETIME(6) NOT NULL,
    so_lan_toi_da INT UNSIGNED NOT NULL,
    hoat_dong TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (ma_giam_gia),
    UNIQUE KEY uq_ma_giam_gia_code (ma_code),
    CONSTRAINT ck_ma_giam_gia_tri CHECK (
        (loai_giam = 'FIXED' AND gia_tri_giam > 0 AND gia_tri_giam = TRUNCATE(gia_tri_giam, 0))
        OR (loai_giam = 'PERCENT' AND gia_tri_giam > 0 AND gia_tri_giam <= 100)
    ),
    CONSTRAINT ck_ma_giam_gia_quota CHECK (so_lan_toi_da > 0),
    CONSTRAINT ck_ma_giam_gia_hoat_dong CHECK (hoat_dong IN (0, 1)),
    CONSTRAINT ck_ma_giam_gia_code CHECK (OCTET_LENGTH(ma_code) > 0 AND CAST(ma_code AS BINARY) = CAST(UPPER(TRIM(ma_code)) AS BINARY))
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 005_booking.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE DON_DAT_VE (
    ma_don BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ma_suat BIGINT UNSIGNED NOT NULL,
    ma_giam_gia BIGINT UNSIGNED NULL DEFAULT NULL,
    ma_danh_gia BIGINT UNSIGNED NULL DEFAULT NULL,
    ma_dat_ve VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    tong_tien DECIMAL(14,0) NOT NULL,
    trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'HELD',
    ngay_tao DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    giu_den DATETIME(6) NOT NULL,
    tien_giam DECIMAL(14,0) NOT NULL DEFAULT 0,
    nguoi_dat_ho_ten VARCHAR(150) NULL DEFAULT NULL,
    nguoi_dat_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL,
    nguoi_dat_so_dien_thoai VARCHAR(24) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL,
    nguoi_dat_ghi_chu VARCHAR(1000) NULL DEFAULT NULL,
    PRIMARY KEY (ma_don),
    UNIQUE KEY uq_don_dat_ve_ma_dat_ve (ma_dat_ve),
    UNIQUE KEY uq_don_dat_ve_suat (ma_don, ma_suat),
    KEY ix_don_dat_ve_chu (ma_nguoi_dung, trang_thai, ngay_tao),
    KEY ix_don_dat_ve_suat (ma_suat, trang_thai),
    KEY ix_don_dat_ve_ma_giam (ma_giam_gia, trang_thai, giu_den),
    KEY ix_don_dat_ve_danh_gia (ma_danh_gia),
    KEY ix_don_dat_ve_het_han (trang_thai, giu_den, ma_don),
    CONSTRAINT ck_don_dat_ve_tien CHECK (tong_tien >= 0 AND tien_giam >= 0),
    CONSTRAINT ck_don_dat_ve_giu_den CHECK (giu_den > ngay_tao),
    CONSTRAINT ck_don_dat_ve_trang_thai CHECK (trang_thai IN ('HELD', 'CONFIRMED', 'EXPIRED', 'CANCELLED', 'REFUNDED')),
    CONSTRAINT ck_don_dat_ve_ma_dat_ve CHECK (OCTET_LENGTH(ma_dat_ve) = 32),
    CONSTRAINT ck_don_dat_ve_nguoi_dat CHECK (
        (nguoi_dat_ho_ten IS NULL AND nguoi_dat_email IS NULL
            AND nguoi_dat_so_dien_thoai IS NULL AND nguoi_dat_ghi_chu IS NULL)
        OR (nguoi_dat_ho_ten IS NOT NULL AND CHAR_LENGTH(TRIM(nguoi_dat_ho_ten)) > 0
            AND nguoi_dat_email IS NOT NULL AND CHAR_LENGTH(TRIM(nguoi_dat_email)) > 0
            AND nguoi_dat_so_dien_thoai IS NOT NULL AND CHAR_LENGTH(TRIM(nguoi_dat_so_dien_thoai)) > 0)
    ),
    CONSTRAINT fk_don_dat_ve_nguoi_dung FOREIGN KEY (ma_nguoi_dung)
        REFERENCES NGUOI_DUNG (ma_nguoi_dung) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_don_dat_ve_suat FOREIGN KEY (ma_suat)
        REFERENCES SUAT_CHIEU (ma_suat) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_don_dat_ve_ma_giam FOREIGN KEY (ma_giam_gia)
        REFERENCES MA_GIAM_GIA (ma_giam_gia) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_don_dat_ve_danh_gia FOREIGN KEY (ma_danh_gia)
        REFERENCES DANH_GIA (ma_danh_gia) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE CHI_TIET_GHE (
    ma_don BIGINT UNSIGNED NOT NULL,
    ma_ghe BIGINT UNSIGNED NOT NULL,
    ma_suat BIGINT UNSIGNED NOT NULL,
    gia DECIMAL(14,0) NOT NULL,
    ma_phong BIGINT UNSIGNED NOT NULL,
    trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'HELD',
    khoa_ghe TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN trang_thai IN ('HELD', 'SOLD') THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (ma_don, ma_ghe),
    UNIQUE KEY uq_chi_tiet_ghe_dang_chiem (ma_suat, ma_ghe, khoa_ghe),
    KEY ix_chi_tiet_ghe_don_suat (ma_don, ma_suat),
    KEY ix_chi_tiet_ghe_suat_phong (ma_suat, ma_phong),
    KEY ix_chi_tiet_ghe_ghe_phong (ma_ghe, ma_phong),
    CONSTRAINT ck_chi_tiet_ghe_gia CHECK (gia >= 0),
    CONSTRAINT ck_chi_tiet_ghe_trang_thai CHECK (trang_thai IN ('HELD', 'SOLD', 'RELEASED')),
    CONSTRAINT fk_chi_tiet_ghe_don_suat FOREIGN KEY (ma_don, ma_suat)
        REFERENCES DON_DAT_VE (ma_don, ma_suat) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_chi_tiet_ghe_suat_phong FOREIGN KEY (ma_suat, ma_phong)
        REFERENCES SUAT_CHIEU (ma_suat, ma_phong) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_chi_tiet_ghe_ghe_phong FOREIGN KEY (ma_ghe, ma_phong)
        REFERENCES GHE (ma_ghe, ma_phong) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE CHI_TIET_COMBO (
    ma_don BIGINT UNSIGNED NOT NULL,
    ma_combo BIGINT UNSIGNED NOT NULL,
    so_luong SMALLINT UNSIGNED NOT NULL,
    gia DECIMAL(14,0) NOT NULL,
    PRIMARY KEY (ma_don, ma_combo),
    KEY ix_chi_tiet_combo_combo (ma_combo, ma_don),
    CONSTRAINT ck_chi_tiet_combo_so_luong CHECK (so_luong > 0),
    CONSTRAINT ck_chi_tiet_combo_gia CHECK (gia >= 0),
    CONSTRAINT fk_chi_tiet_combo_don FOREIGN KEY (ma_don)
        REFERENCES DON_DAT_VE (ma_don) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_chi_tiet_combo_combo FOREIGN KEY (ma_combo)
        REFERENCES COMBO (ma_combo) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 006_payment_ticket.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE THANH_TOAN (
    ma_thanh_toan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_don BIGINT UNSIGNED NOT NULL,
    phuong_thuc VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL,
    so_tien DECIMAL(14,0) NOT NULL,
    trang_thai VARCHAR(24) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'PENDING',
    ngay_thanh_toan DATETIME(6) NULL DEFAULT NULL,
    so_tien_nhan DECIMAL(14,0) NULL DEFAULT NULL,
    cap_nhat_luc DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    khoa_dang_xu_ly TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN trang_thai = 'PENDING' THEN 1 ELSE NULL END) STORED,
    khoa_thanh_cong TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN ngay_thanh_toan IS NOT NULL THEN 1 ELSE NULL END) STORED,
    tao_luc DATETIME(6) NULL DEFAULT NULL,
    phien_cau_hinh CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    bao_chuyen_khoan_luc DATETIME(6) NULL DEFAULT NULL,
    ma_giao_dich_ngan_hang VARCHAR(96) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    nguoi_xac_nhan BIGINT UNSIGNED NULL DEFAULT NULL,
    doi_soat_luc DATETIME(6) NULL DEFAULT NULL,
    ghi_chu_doi_soat VARCHAR(500) NULL DEFAULT NULL,
    ly_do_doi_soat VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    khoa_thu_cong TINYINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN phuong_thuc IN ('BANK_QR', 'CASH') THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (ma_thanh_toan),
    UNIQUE KEY uq_thanh_toan_dang_xu_ly (ma_don, khoa_dang_xu_ly),
    UNIQUE KEY uq_thanh_toan_thanh_cong (ma_don, khoa_thanh_cong),
    UNIQUE KEY uq_thanh_toan_thu_cong (ma_don, khoa_thu_cong),
    UNIQUE KEY uq_thanh_toan_gd_ngan_hang (ma_giao_dich_ngan_hang),
    KEY ix_thanh_toan_doi_soat (trang_thai, cap_nhat_luc, ma_thanh_toan),
    KEY ix_thanh_toan_tao_luc (tao_luc, ma_thanh_toan),
    CONSTRAINT ck_thanh_toan_tien_nhan CHECK (so_tien_nhan IS NULL OR so_tien_nhan >= 0),
    CONSTRAINT ck_thanh_toan_moc CHECK (ngay_thanh_toan IS NULL OR ngay_thanh_toan <= cap_nhat_luc),
    CONSTRAINT ck_thanh_toan_ket_qua CHECK (
        (trang_thai IN ('PENDING', 'FAILED') AND so_tien_nhan IS NULL AND ngay_thanh_toan IS NULL)
        OR (trang_thai = 'SUCCESS' AND so_tien_nhan IS NOT NULL AND so_tien_nhan = so_tien AND ngay_thanh_toan IS NOT NULL)
        OR (trang_thai = 'REVIEW_REQUIRED' AND so_tien_nhan IS NOT NULL AND ngay_thanh_toan IS NULL)
        OR (trang_thai = 'REFUNDED' AND so_tien_nhan IS NOT NULL AND (ngay_thanh_toan IS NULL OR so_tien_nhan = so_tien))
    ),
    CONSTRAINT fk_thanh_toan_don FOREIGN KEY (ma_don)
        REFERENCES DON_DAT_VE (ma_don) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_thanh_toan_nguoi_xac_nhan FOREIGN KEY (nguoi_xac_nhan)
        REFERENCES NGUOI_DUNG (ma_nguoi_dung) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_thanh_toan_phuong_thuc CHECK (
        (phuong_thuc IN ('MOCK', 'BANK_QR', 'CASH') AND so_tien > 0)
        OR (phuong_thuc = 'INTERNAL' AND so_tien = 0)
    ),
    CONSTRAINT ck_thanh_toan_thu_cong CHECK (
        (phuong_thuc IN ('MOCK', 'INTERNAL') AND tao_luc IS NULL AND phien_cau_hinh IS NULL
            AND bao_chuyen_khoan_luc IS NULL AND ma_giao_dich_ngan_hang IS NULL AND nguoi_xac_nhan IS NULL
            AND doi_soat_luc IS NULL AND ghi_chu_doi_soat IS NULL AND ly_do_doi_soat IS NULL)
        OR (phuong_thuc IN ('BANK_QR', 'CASH') AND tao_luc IS NOT NULL AND phien_cau_hinh IS NOT NULL
            AND (phuong_thuc = 'BANK_QR' OR (bao_chuyen_khoan_luc IS NULL AND ma_giao_dich_ngan_hang IS NULL))
            AND ((trang_thai IN ('PENDING', 'FAILED') AND nguoi_xac_nhan IS NULL AND doi_soat_luc IS NULL
                    AND ghi_chu_doi_soat IS NULL AND ma_giao_dich_ngan_hang IS NULL AND ly_do_doi_soat IS NULL)
                OR (trang_thai IN ('SUCCESS', 'REVIEW_REQUIRED', 'REFUNDED')
                    AND nguoi_xac_nhan IS NOT NULL AND doi_soat_luc IS NOT NULL AND ghi_chu_doi_soat IS NOT NULL
                    AND (phuong_thuc = 'CASH' OR ma_giao_dich_ngan_hang IS NOT NULL)
                    AND (trang_thai <> 'REVIEW_REQUIRED' OR ly_do_doi_soat IS NOT NULL))))
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE VE_XEM_PHIM (
    ma_ve VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    ma_don BIGINT UNSIGNED NOT NULL,
    ma_qr VARBINARY(32) NOT NULL,
    trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'ISSUED',
    ngay_phat_hanh DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    ngay_su_dung DATETIME(6) NULL DEFAULT NULL,
    ma_ghe BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (ma_ve),
    UNIQUE KEY uq_ve_xem_phim_qr (ma_qr),
    UNIQUE KEY uq_ve_xem_phim_dong_ghe (ma_don, ma_ghe),
    CONSTRAINT ck_ve_xem_phim_ma_ve CHECK (OCTET_LENGTH(ma_ve) = 32),
    CONSTRAINT ck_ve_xem_phim_ma_qr CHECK (OCTET_LENGTH(ma_qr) = 32),
    CONSTRAINT ck_ve_xem_phim_su_dung CHECK (
        (trang_thai = 'USED' AND ngay_su_dung IS NOT NULL AND ngay_su_dung >= ngay_phat_hanh)
        OR (trang_thai IN ('ISSUED', 'VOID') AND ngay_su_dung IS NULL)
    ),
    CONSTRAINT fk_ve_xem_phim_don FOREIGN KEY (ma_don)
        REFERENCES DON_DAT_VE (ma_don) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_ve_xem_phim_dong_ghe FOREIGN KEY (ma_don, ma_ghe)
        REFERENCES CHI_TIET_GHE (ma_don, ma_ghe) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
