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
