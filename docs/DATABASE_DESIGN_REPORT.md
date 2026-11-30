# Báo cáo thiết kế database Viet Cinema

**28/11/2026 · Chốt 3.1C, GO triển khai SQL 3.2.** Nguồn chuẩn là ERD Baseline v1.0 do chủ dự án xác nhận. Phạm vi là database Viet Cinema trên `feature/database-foundation`, base `5487630`. MVC Foundation dùng lazy PDO, native prepares và có thể truyền cùng PDO vào model khi mở transaction. [ERD](erd/viet-cinema-erd-baseline.jpg) · [Kiến trúc MVC](ARCHITECTURE.md)

## Từ đối chiếu đến thiết kế chốt

| Chỉ số | Kết quả |
| --- | --- |
| ERD đã đối chiếu | 15/15 bảng, 89 cột. |
| Dự thảo 3.1 | 106 cột, gồm 22 khớp tên/PK, 51 cặp khác tên/PK, 16 cột gốc bị thiếu và 33 cột ngoài ERD. |
| Disposition 3.1C | 23 KEEP, 16 RESTORE, 50 RENAME về tên ERD, 10 ADD, 24 REJECT. Cả 89 trường gốc được giữ. |
| Schema chốt | **15 bảng, 99 cột, 15 PK, 19 FK, 13 UK, 34 CHECK và 15 index thường**. |
| Trạng thái quyết định | 9/9 APPROVED. Ba quan hệ thiếu đầu nối trong ảnh được chủ dự án xác nhận bằng phê duyệt bổ sung. |

Giữ nguyên khóa chính của 15 bảng. Mở rộng ba FK chi tiết ghế sang ghép để kiểm ghế/phòng/suất/đơn. Giữ FK vé–đơn và thêm FK/UK `(ma_don, ma_ghe)` để một vé thuộc đúng một dòng ghế. FK đơn–đánh giá nullable, việc kiểm người/phim/giờ kết thúc nằm ở transaction. [Đối chiếu ERD](ERD_RECONCILIATION.md) · [Từ điển](DATA_DICTIONARY.md)

## Các quyết định triển khai

| Mã | Nội dung đã chốt | Trạng thái |
| --- | --- | --- |
| D-01 | Tên và khóa theo ERD. Loại 24 cột dự thảo không cần cho phạm vi đã duyệt. | APPROVED |
| D-02 | MySQL 8.0.30, PHP 8.1.10, PDO, InnoDB, utf8mb4, UTC và VND DECIMAL. | APPROVED |
| D-03 | ADMIN/CUSTOMER, email chuẩn, hash, khóa tài khoản và bảo toàn lịch sử. | APPROVED |
| D-04 | Một địa điểm, khóa phòng, đệm 15 phút và lịch không giao nhau. | APPROVED |
| D-05 | TTL 10 phút, giữ/nhả dưới khóa, FK ghép và marker unique nullable. | APPROVED |
| D-06 | Giá snapshot, giảm riêng vé, half-up, quota tổng giữ dưới khóa. | APPROVED |
| D-07 | Mô phỏng, idempotency, đối soát muộn, hoàn toàn bộ theo quyền ADMIN. | APPROVED |
| D-08 | Một vé mỗi dòng ghế, QR duy nhất, soát nguyên tử, đánh giá sau suất với vé hợp lệ. | APPROVED |
| D-09 | Migration theo checksum, nhật ký ngoài DB và thử trên DB biệt lập ở 3.3. | APPROVED |

[Ma trận phê duyệt đầy đủ](DATABASE_DECISION_MATRIX.md) · [Ràng buộc và hợp đồng service](DATABASE_CONSTRAINTS.md) · [Phân công module](MODULE_DEPENDENCIES.md)

## Thứ tự triển khai và kiểm thử

1. `001_auth` tạo người dùng.
2. `002_catalog` tạo phim, thể loại, liên kết và đánh giá.
3. `003_exhibition` tạo phòng, ghế và suất.
4. `004_booking_catalog` tạo combo và mã giảm.
5. `005_booking` tạo đơn cùng chi tiết ghế/combo.
6. `006_payment_ticket` tạo thanh toán và vé.

`schema.sql` ghép DDL của migration theo đúng thứ tự. Manifest là danh mục và checksum, nhật ký áp dụng nằm ngoài database. Các lệnh DDL có implicit commit nên phải xác minh hiện trạng khi có lỗi giữa file. Chuẩn bị seed giả và ca MySQL hai kết nối cho giai đoạn 3.3. [Vận hành database](../database/README.md) · [Báo cáo triển khai](DATABASE_IMPLEMENTATION_REPORT.md)

Phiên 3.2 dùng kiểm tra tĩnh. Kiểm tương thích MySQL thực tế và các transaction nghiệp vụ cần thực hiện ở 3.3. Kiểm lại runtime và phần mở rộng PHP trên môi trường đích trước khi triển khai production.
