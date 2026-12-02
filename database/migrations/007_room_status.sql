-- 007_room_status.sql | Viet Cinema v1.0.0-rc.1
ALTER TABLE PHONG_CHIEU
    ADD COLUMN trang_thai VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'ACTIVE',
    ADD CONSTRAINT ck_phong_chieu_trang_thai CHECK (trang_thai IN ('ACTIVE', 'INACTIVE', 'MAINTENANCE'));
