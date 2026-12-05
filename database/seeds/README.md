# Dữ liệu mẫu Viet Cinema

Dùng `run.ps1 -Dev` để mở database local đã seed hoặc chế độ mặc định để chạy cả suite. Cả hai gọi `demo.php` trong một transaction trên `viet_cinema_test` đã dựng bằng migration và xác minh instance. Seeder yêu cầu 15 bảng trống và rollback nếu xảy ra lỗi. Lần chạy mới tạo instance và database mới để nạp lại nguyên bộ dữ liệu. [Thiết lập và chạy lại](../../docs/DATABASE_SETUP_GUIDE.md)

| Nhóm | Dữ liệu |
| --- | --- |
| Tài khoản | `demo1@example.test` và `demo2@example.test` là ADMIN, `demo3@example.test` đến `demo12@example.test` là CUSTOMER. Tài khoản số 12 bị khóa. Seeder sinh hash từ mật khẩu demo lúc chạy và chỉ ghi hash vào database. |
| Phim | 15 phim, 8 thể loại, 15 liên kết. Phim 1–5 đã kết thúc và `ARCHIVED`, 6–10 đang chiếu, 11–15 sắp chiếu. Hai nhóm cuối là `PUBLISHED` và phân biệt theo ngày khởi chiếu tại mốc fixture. |
| Rạp | 3 phòng, mỗi phòng 6 hàng × 10 ghế. 30 suất, gồm 10 suất `CLOSED` đã qua và 20 suất `OPEN` sau mốc fixture. |
| Combo và mã | 6 combo, 5 mã gồm `DEMOFIXED`, `DEMOPERCENT` (50%), `DEMOEXPIRED`, `DEMOOFF` và `DEMOLAST` (quota 1). |
| Đơn | Mã số 1–12 `CONFIRMED`, 13–15 `HELD`, 16–17 `EXPIRED`, 18–19 `CANCELLED`, 20 `REFUNDED`. Có 20 dòng ghế và 10 dòng combo theo snapshot. Trên schema 008, đơn 2 có thông tin người đặt giả lập và các đơn khác minh họa tình trạng chưa có snapshot. |
| Thanh toán, vé, đánh giá | 19 lần thử mock, gồm thất bại, chờ, thành công, đối soát muộn và hoàn tiền. Các cột đối soát thủ công trong schema 009 giữ `NULL` cho giao dịch mẫu cũ. 13 vé QR giả gồm `ISSUED`, `USED` và `VOID`. 10 đánh giá có vé hợp lệ sau suất, gồm cả vé chưa soát. |

Fixture giao dịch `BANK_QR` và `CASH` được tạo qua giao diện trong bộ kiểm thử `--manual-payment`, với QR và khoản thu giả. Seed sạch nạp trên 009 và cũng dùng được để tạo dữ liệu 006 cho bài kiểm thử nâng cấp.

Suite SQL dùng mốc cố định `2026-11-29 12:00:00 UTC`. Chế độ `-Dev` tính lịch chiếu theo thời gian UTC lúc cấp dữ liệu. Mã đặt và QR mô phỏng dùng định danh tái lập. Hash mật khẩu dùng salt do PHP tạo. Fixture dành cho MySQL local biệt lập. [Số hàng đã xác nhận](../../docs/DATABASE_RUNTIME_REPORT.md)
