# Báo cáo MySQL runtime 3.3–3.4

| Hạng mục | Kết quả |
| --- | --- |
| Git | `feature/database-foundation` · `548763073b1d8e1ab886e42e3096abc0edb56e69` |
| MySQL server và client | Community 8.0.30 Win64 |
| PHP/PDO | PHP CLI 8.1.10, `pdo_mysql` và mysqlnd 8.1.10 |
| Instance nghiệm thu | PID 39720, `127.0.0.1:33630`, `%TEMP%\mysql-test-e687e63885ce4fb085a4731cc7f530fe\data` |
| Phiên MySQL | UTC `+00:00`, `STRICT_TRANS_TABLES`, `foreign_key_checks=1`, `lower_case_table_names=1` |
| Quyền | `vc_runner@127.0.0.1` cho DDL và kiểm lock waits. `vc_app@127.0.0.1` cho DML trên `viet_cinema_test`. |

Launcher xác minh cổng trống trước khi khởi động. Sau khi xác thực, runner đối chiếu PID file của tiến trình mới, `@@datadir`, `@@pid_file`, địa chỉ bind, phiên bản và `DATABASE()`. Instance dùng dữ liệu giả, tùy chọn riêng theo tiến trình và đã dừng sau phiên kiểm thử. Lượt `-Dev` trên cổng 33636 cũng đã tạo seed và dừng khi nhận Enter.

## Schema và migration

| Đích | Nguồn | CREATE TABLE | Kết quả |
| --- | --- | ---: | --- |
| `viet_cinema_schema_test` | `schema.sql` | 15 | PASS |
| `viet_cinema_test` | `001_auth.sql` | 1 | PASS |
| `viet_cinema_test` | `002_catalog.sql` | 4 | PASS |
| `viet_cinema_test` | `003_exhibition.sql` | 3 | PASS |
| `viet_cinema_test` | `004_booking_catalog.sql` | 2 | PASS |
| `viet_cinema_test` | `005_booking.sql` | 3 | PASS |
| `viet_cinema_test` | `006_payment_ticket.sql` | 2 | PASS |

SHA-256 7/7 trước khi chạy. Sáu migration theo manifest. Hai database trùng nhau theo `SHOW CREATE TABLE` và từng mục `INFORMATION_SCHEMA`, gồm kiểu, nullability, default, charset/collation, engine, khóa, thứ tự cột index, biểu thức cột sinh và FK actions. Mỗi database có 15 bảng, 99 cột, 15 PK, 19 FK, 13 UK, 34 CHECK, 15 index thường, 11 `AUTO_INCREMENT` và 3 cột `STORED GENERATED`. Các bảng dùng InnoDB, `utf8mb4_0900_ai_ci`. Hai FK trong `PHIM_THE_LOAI` có `ON DELETE CASCADE`, các FK còn lại dùng `RESTRICT`. Tất cả FK dùng `ON UPDATE RESTRICT`.

Phiên PDO dùng `utf8mb4` và thực tế thương lượng collation kết nối `utf8mb4_general_ci`. Collation bảng vẫn là `utf8mb4_0900_ai_ci`, các cột có collation riêng theo DDL. PDO round-trip thành công với tiếng Việt và ký tự Unicode 4 byte. Schema và migration tương đương.

## Seed trên `viet_cinema_test`

| Bảng | Số hàng |
| --- | ---: |
| `NGUOI_DUNG` | 12 |
| `THE_LOAI` | 8 |
| `PHIM` | 15 |
| `PHIM_THE_LOAI` | 15 |
| `PHONG_CHIEU` | 3 |
| `GHE` | 180 |
| `SUAT_CHIEU` | 30 |
| `COMBO` | 6 |
| `MA_GIAM_GIA` | 5 |
| `DON_DAT_VE` | 20 |
| `CHI_TIET_GHE` | 20 |
| `CHI_TIET_COMBO` | 10 |
| `THANH_TOAN` | 19 |
| `VE_XEM_PHIM` | 13 |
| `DANH_GIA` | 10 |

[Hướng dẫn tái lập](DATABASE_SETUP_GUIDE.md) · [Kết quả kiểm thử](DATABASE_TEST_REPORT.md)
