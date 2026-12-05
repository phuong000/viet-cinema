# ERD cập nhật cho thanh toán VC-009

```mermaid
erDiagram
    DON_DAT_VE ||--o{ THANH_TOAN : "giao dịch"
    NGUOI_DUNG o|--o{ THANH_TOAN : "Admin đối soát"
    DON_DAT_VE ||--o{ VE_XEM_PHIM : "vé phát hành"
    THANH_TOAN {
        bigint ma_thanh_toan PK
        bigint ma_don FK
        varchar phuong_thuc
        varchar trang_thai
        decimal so_tien
        decimal so_tien_nhan
        bigint nguoi_xac_nhan FK
        varchar ma_giao_dich_ngan_hang UK
        tinyint khoa_thu_cong "Unique cùng ma_don"
    }
```

Mỗi đơn có tối đa một dòng thanh toán thủ công. Một giao dịch cũ hoặc đang chờ có thể chưa gắn người đối soát. Vé tiếp tục liên kết với đơn. Khóa ngoại từ giao dịch đến người xác nhận giữ thông tin đối soát. [Định nghĩa bảng](../DATA_DICTIONARY.md#14-thanh_toan--quy) · [ERD lịch sử](viet-cinema-erd-baseline.jpg)
