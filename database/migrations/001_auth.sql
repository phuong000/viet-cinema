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
