-- 008_booking_contact.sql | VC-008 checkout
ALTER TABLE DON_DAT_VE
    ADD COLUMN nguoi_dat_ho_ten VARCHAR(150) NULL DEFAULT NULL,
    ADD COLUMN nguoi_dat_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL,
    ADD COLUMN nguoi_dat_so_dien_thoai VARCHAR(24) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL,
    ADD COLUMN nguoi_dat_ghi_chu VARCHAR(1000) NULL DEFAULT NULL,
    ADD CONSTRAINT ck_don_dat_ve_nguoi_dat CHECK (
        (nguoi_dat_ho_ten IS NULL AND nguoi_dat_email IS NULL
            AND nguoi_dat_so_dien_thoai IS NULL AND nguoi_dat_ghi_chu IS NULL)
        OR (nguoi_dat_ho_ten IS NOT NULL AND CHAR_LENGTH(TRIM(nguoi_dat_ho_ten)) > 0
            AND nguoi_dat_email IS NOT NULL AND CHAR_LENGTH(TRIM(nguoi_dat_email)) > 0
            AND nguoi_dat_so_dien_thoai IS NOT NULL AND CHAR_LENGTH(TRIM(nguoi_dat_so_dien_thoai)) > 0)
    );
