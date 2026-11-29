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
