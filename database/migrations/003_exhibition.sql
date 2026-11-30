-- 003_exhibition.sql | Viet Cinema ERD Baseline v1.0 / 3.1C
CREATE TABLE PHONG_CHIEU (
    ma_phong BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_phong VARCHAR(100) NOT NULL,
    so_hang SMALLINT UNSIGNED NOT NULL,
    so_ghe_moi_hang SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (ma_phong),
    CONSTRAINT ck_phong_chieu_kich_thuoc CHECK (so_hang > 0 AND so_ghe_moi_hang > 0)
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
