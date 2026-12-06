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
