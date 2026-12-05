# ERD Viet Cinema VC-009

```mermaid
erDiagram
    PHIM ||--o{ PHIM_THE_LOAI : "ma_phim"
    THE_LOAI ||--o{ PHIM_THE_LOAI : "ma_the_loai"
    NGUOI_DUNG ||--o{ DANH_GIA : "ma_nguoi_dung"
    PHIM ||--o{ DANH_GIA : "ma_phim"
    PHONG_CHIEU ||--o{ GHE : "ma_phong"
    PHONG_CHIEU ||--o{ SUAT_CHIEU : "ma_phong"
    PHIM ||--o{ SUAT_CHIEU : "ma_phim"
    NGUOI_DUNG ||--o{ DON_DAT_VE : "ma_nguoi_dung"
    SUAT_CHIEU ||--o{ DON_DAT_VE : "ma_suat"
    MA_GIAM_GIA o|--o{ DON_DAT_VE : "ma_giam_gia"
    DANH_GIA o|--o{ DON_DAT_VE : "ma_danh_gia"
    DON_DAT_VE ||--o{ CHI_TIET_GHE : "ma_don, ma_suat"
    SUAT_CHIEU ||--o{ CHI_TIET_GHE : "ma_suat, ma_phong"
    GHE ||--o{ CHI_TIET_GHE : "ma_ghe, ma_phong"
    DON_DAT_VE ||--o{ CHI_TIET_COMBO : "ma_don"
    COMBO ||--o{ CHI_TIET_COMBO : "ma_combo"
    DON_DAT_VE ||--o{ THANH_TOAN : "ma_don"
    NGUOI_DUNG o|--o{ THANH_TOAN : "nguoi_xac_nhan"
    DON_DAT_VE ||--o{ VE_XEM_PHIM : "ma_don"
    CHI_TIET_GHE ||--o| VE_XEM_PHIM : "ma_don, ma_ghe"
```

Sơ đồ gồm 15 bảng và 20 khóa ngoại. Các cặp cột trên cạnh biểu thị khóa ngoại ghép. Đơn giữ snapshot tiền, combo và liên hệ. Schema 009 bổ sung trường đối soát vào `THANH_TOAN`, khóa duy nhất cho giao dịch thủ công trên mỗi đơn và cho mã giao dịch ngân hàng. Vé gắn với một dòng ghế của đơn.

[SQL canonical](../../database/schema.sql) · [Manifest migration](../../database/manifest.json) · [Từ điển dữ liệu](../DATA_DICTIONARY.md) · [Chi tiết thanh toán VC-009](payment-009.md)
