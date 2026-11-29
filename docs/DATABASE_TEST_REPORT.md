# Báo cáo kiểm thử Database Foundation 3.3–3.4

| Nhóm | PASS | FAIL | BLOCKED | NOT RUN |
| --- | ---: | ---: | ---: | ---: |
| Nạp lại seed trên database có dữ liệu bị từ chối | 1 | 0 | 0 | 0 |
| PHP PDO integration | 3 | 0 | 0 | 0 |
| Database constraint | 32 | 0 | 0 | 0 |
| SQL transaction protocol | 13 | 0 | 0 | 0 |
| SQL transaction protocol với hai kết nối | 9 | 0 | 0 | 0 |
| Application Service và luồng website dùng dữ liệu MySQL | 0 | 0 | 0 | Ngoài phạm vi |

## Phạm vi theo nhóm A–G

| Nhóm | Kết quả |
| --- | --- |
| A · Tài khoản | UK và CHECK email, CHECK vai trò/cờ khóa, FK giữ lịch sử. PHP kiểm hash và dữ liệu tài khoản khóa. |
| B · Phim | FK và PK ghép phim–thể loại, CHECK trạng thái và ngày phát hành/kết thúc. |
| C · Rạp | UK vị trí, FK phòng/phim và CHECK giờ. Protocol từ chối chồng lịch, cho đúng 15 phút và khóa phòng để chỉ một yêu cầu xung đột thành công. |
| D · Ghế | Ba FK ghép, UK cột sinh và dòng lịch sử `RELEASED`. Protocol giữ 10 phút hoặc tới giờ bắt đầu, cấp lại đúng deadline, rollback đơn khi dòng ghế thứ hai lỗi. Hai yêu cầu tranh tập ghế giao nhau chỉ ghi trọn một đơn. |
| E · Giá và mã | CHECK số lượng và tiền. Protocol kiểm snapshot, làm tròn half-up, mã hết hạn/vô hiệu, quota sau hết hạn/hủy/hoàn. Hai phòng tranh quota cuối chỉ một phòng lấy được. |
| F · Thanh toán | PK lần thử, UK lần chờ/lần thành công và CHECK số tiền. Protocol kiểm replay cùng lần thử, tiền sai, callback muộn và đúng deadline, rollback lỗi phát vé, admin hoàn toàn bộ trước suất, vé đã soát từ chối hoàn. |
| G · Vé và đánh giá | PK `ma_ve`, UK QR và dòng ghế, FK dòng vé, CHECK 1–5 sao, UK người/phim. Protocol soát một lần, kiểm khách/phim/thời gian/vé và cạnh tranh hai yêu cầu đánh giá. |

Concurrency dùng tiến trình PHP thứ hai, có `CONNECTION_ID()` riêng. Runner quan sát `performance_schema.data_lock_waits` trước khi cho giao dịch đầu commit. Deadlock InnoDB thực tế trả 1213 rồi retry thành công, và lock timeout thực tế trả 1205 đủ ba lần rồi dừng, rollback mọi ghi dở.

PDO gọi `App\Core\Database::connection()` thật với `vc_app`, prepared statements native, utf8mb4, truy vấn seed, commit/rollback và ngoại lệ constraint. Harness đặt session UTC và `READ COMMITTED`. Các kịch bản kiểm nghiệp vụ trên đồng hồ xác định, role giả lập và callback mock. Đăng nhập tài khoản khóa, phân quyền ở controller, điều phối thật qua các service, cron dọn giữ chỗ và kênh thanh toán ứng dụng còn **NOT RUN**. Các biến thể sửa/chuyển phòng có đơn, đối soát hoàn giao dịch bất thường và phục hồi DDL áp dở chỉ có hướng dẫn hoặc đặc tả.

## MVC regression và kiểm tra repo

| Kiểm tra | Baseline PASS | Lần này PASS |
| --- | ---: | ---: |
| PHP foundation | 63 | 63 |
| HTTP localhost | 56 | 56 |
| Lint PHP | 51 | 57 |
| Portable Git audit | 32 | 32 |
| JavaScript syntax | 1 | 1 |

Tổng đối chiếu 209 PASS so với 203 trước đây do 6 file PHP suite mới nằm trong `tests/lint.php`. File seeder ngoài phạm vi lint mặc định được kiểm `php -l` riêng, tổng 58 file PHP. PHP foundation và HTTP chạy từ bản sao tạm của source vì sandbox chặn ghi session/log trong workspace. Git audit kiểm secret theo mẫu, file ignore, ứng viên untracked và whitespace. Browser, Apache và TLS end-to-end **NOT RUN**.

## Lỗi đã xử lý

- Dùng thư mục tạm hệ điều hành thay `storage/cache` khi workspace từ chối ghi. Khớp PID thực theo PID file của MySQL trên Windows và dùng tài khoản quản trị TCP cho instance test.
- Ca FK chấp nhận mã chung 1216/1217 hoặc mã chi tiết 1452/1451 với SQLSTATE 23000. Tách trường hợp FK ghép sai suất khỏi xung đột UK ghế. Kiểm charset kết nối PDO độc lập với collation bảng.

**GO cho Database Foundation và PR review vào `develop`.** Kết quả áp dụng cho schema, seed, PDO và giao thức SQL đã kiểm. Git index và HEAD được giữ nguyên theo yêu cầu.

[Báo cáo runtime](DATABASE_RUNTIME_REPORT.md) · [Hướng dẫn thiết lập](DATABASE_SETUP_GUIDE.md)
