-- 009_manual_payment.sql | Manual bank QR and cash verification
ALTER TABLE THANH_TOAN
    DROP CHECK ck_thanh_toan_phuong_thuc,
    ADD COLUMN tao_luc DATETIME(6) NULL DEFAULT NULL,
    ADD COLUMN phien_cau_hinh CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    ADD COLUMN bao_chuyen_khoan_luc DATETIME(6) NULL DEFAULT NULL,
    ADD COLUMN ma_giao_dich_ngan_hang VARCHAR(96) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    ADD COLUMN nguoi_xac_nhan BIGINT UNSIGNED NULL DEFAULT NULL,
    ADD COLUMN doi_soat_luc DATETIME(6) NULL DEFAULT NULL,
    ADD COLUMN ghi_chu_doi_soat VARCHAR(500) NULL DEFAULT NULL,
    ADD COLUMN ly_do_doi_soat VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
    ADD COLUMN khoa_thu_cong TINYINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN phuong_thuc IN ('BANK_QR', 'CASH') THEN 1 ELSE NULL END) STORED,
    ADD UNIQUE KEY uq_thanh_toan_thu_cong (ma_don, khoa_thu_cong),
    ADD UNIQUE KEY uq_thanh_toan_gd_ngan_hang (ma_giao_dich_ngan_hang),
    ADD KEY ix_thanh_toan_tao_luc (tao_luc, ma_thanh_toan),
    ADD CONSTRAINT fk_thanh_toan_nguoi_xac_nhan FOREIGN KEY (nguoi_xac_nhan)
        REFERENCES NGUOI_DUNG (ma_nguoi_dung) ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT ck_thanh_toan_phuong_thuc CHECK (
        (phuong_thuc IN ('MOCK', 'BANK_QR', 'CASH') AND so_tien > 0)
        OR (phuong_thuc = 'INTERNAL' AND so_tien = 0)
    ),
    ADD CONSTRAINT ck_thanh_toan_thu_cong CHECK (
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
    );
