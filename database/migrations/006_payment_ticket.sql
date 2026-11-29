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
    PRIMARY KEY (ma_thanh_toan),
    UNIQUE KEY uq_thanh_toan_dang_xu_ly (ma_don, khoa_dang_xu_ly),
    UNIQUE KEY uq_thanh_toan_thanh_cong (ma_don, khoa_thanh_cong),
    KEY ix_thanh_toan_doi_soat (trang_thai, cap_nhat_luc, ma_thanh_toan),
    CONSTRAINT ck_thanh_toan_phuong_thuc CHECK ((phuong_thuc = 'MOCK' AND so_tien > 0) OR (phuong_thuc = 'INTERNAL' AND so_tien = 0)),
    CONSTRAINT ck_thanh_toan_tien_nhan CHECK (so_tien_nhan IS NULL OR so_tien_nhan >= 0),
    CONSTRAINT ck_thanh_toan_moc CHECK (ngay_thanh_toan IS NULL OR ngay_thanh_toan <= cap_nhat_luc),
    CONSTRAINT ck_thanh_toan_ket_qua CHECK (
        (trang_thai IN ('PENDING', 'FAILED') AND so_tien_nhan IS NULL AND ngay_thanh_toan IS NULL)
        OR (trang_thai = 'SUCCESS' AND so_tien_nhan IS NOT NULL AND so_tien_nhan = so_tien AND ngay_thanh_toan IS NOT NULL)
        OR (trang_thai = 'REVIEW_REQUIRED' AND so_tien_nhan IS NOT NULL AND ngay_thanh_toan IS NULL)
        OR (trang_thai = 'REFUNDED' AND so_tien_nhan IS NOT NULL AND (ngay_thanh_toan IS NULL OR so_tien_nhan = so_tien))
    ),
    CONSTRAINT fk_thanh_toan_don FOREIGN KEY (ma_don)
        REFERENCES DON_DAT_VE (ma_don) ON DELETE RESTRICT ON UPDATE RESTRICT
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
