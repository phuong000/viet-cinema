# Rà soát kiến trúc Viet Cinema sau PR #5

**GO để bắt đầu triển khai tích hợp theo thứ tự PR trong task board. NO-GO bật endpoint nghiệp vụ legacy hoặc đưa bản hợp nhất vào vận hành ở baseline.** Ưu tiên khóa đường vào legacy, xử lý cấu hình Git và chốt hợp đồng giữa các module trước khi mở route ghi. [Thứ tự và điều kiện bàn giao](INTEGRATION_TASK_BOARD.md)

## Baseline và phạm vi

| Bằng chứng Git | Kết quả |
| --- | --- |
| Workspace yêu cầu | `E:\viet-cinema-integration`. Nhánh `integration/team-v1`, HEAD `485b553e3f0e469956f3a515775095a719cbeab0`, upstream `origin/integration/team-v1`, worktree và index ban đầu sạch. |
| Baseline | `bd063598beced5d2e9cb28c363a557a5e87d1bff`, merge PR #5 trên `main` với parent thứ hai là `485b553`. Đã xác minh live `refs/heads/main` trên `origin`. |
| Đối chiếu cây | HEAD workspace và commit merge đều có tree `fb62b04e72c7f1e8f06066dbe3141c63fcb689eb`. Đọc và chạy test từ clone tạm của `main`. |
| Remote | `origin` fetch và push dùng `https://github.com/phuong000/viet-cinema.git`. |
| Thay đổi của audit | Tám tài liệu mới trong `docs/integration/` ở workspace yêu cầu. Mọi ca runtime dùng clone và thư mục tạm. |

INT-01 kiểm kê 220 file được theo dõi. INT-02 đối chiếu hai DDL và 41 điểm gọi truy vấn legacy. INT-03 lập bản đồ toàn bộ route, quyền sở hữu và luồng giao diện. INT-04 rà soát tĩnh các ranh giới bảo mật và ghi nhận kết quả kiểm thử thực tế. INT-05 lập kế hoạch triển khai, điều kiện nghiệm thu và thứ tự ngừng sử dụng legacy. [Kiểm kê](FILE_INVENTORY.md) · [Schema](SCHEMA_MAPPING.md) · [Routes](ROUTE_MAPPING.md) · [Bảo mật](SECURITY_REVIEW.md) · [Kế hoạch](MODULE_MIGRATION_PLAN.md) · [Baseline](BASELINE_TEST_REPORT.md)

## Kiến trúc đích

`public/index.php` tiếp nhận HTTP. `app/Core/Application.php` khởi động session, đăng ký CSRF và gọi Router. `routes/*.php` gắn Auth cho từng thao tác. Controller chuyển input đã kiểm kiểu và identity cho service. Service sở hữu transaction, gọi model bằng một PDO và trả dữ liệu có phạm vi cho view hoặc JSON. Tất cả đường nghiệp vụ dùng bảng chuẩn từ `database/schema.sql` và sáu migration đã duyệt. View dùng layout/partial hiện có, asset nằm trong `public/assets/`.

MVC Foundation, Database Foundation và Auth P-01 đến P-04 được giữ làm nền. Trong giai đoạn chuyển đổi, cấu hình máy chủ phải giới hạn DocumentRoot ở `public/`. Legacy chỉ là nguồn đối chiếu cho đến khi đạt điều kiện ngừng sử dụng. [Kiến trúc](../ARCHITECTURE.md) · [Từ điển dữ liệu](../DATA_DICTIONARY.md) · [Hợp đồng Auth](../AUTH_MODULE_CONTRACT.md)

## Phát hiện và xử lý

| ID | Mức | Phụ trách | Bằng chứng ở baseline | Xử lý |
| --- | --- | --- | --- | --- |
| A-01 | P0 | PHUONG | `index.php:4–17,56–65` là entry point JSON song song và nạp controller không qua `public/index.php:7–12`. `.htaccess:1–2` chỉ là lớp phòng thủ bổ sung. | Chốt DocumentRoot, kiểm bề mặt công khai trên Apache và môi trường triển khai, ngừng mở entry point gốc ngay khi xác nhận traffic đang đi qua MVC. |
| A-02 | P0 | PHUONG, HUY | `config/database.php:6–16,32–33` còn được theo dõi. `.gitignore` đã có quy tắc ignore. `tests/Integration/git-audit.php:37–43` thất bại trên bản clone sạch. | Rà lịch sử cấu hình ở kênh hạn chế, ngừng sử dụng lớp DB global, bỏ tracking trong PR có người sở hữu và chạy lại policy Git. |
| A-03 | P0 | PHUONG, HUY, QUY | `database.sql:2–31` khởi tạo database cùng tên phát triển và dùng bảng tiếng Anh. `database/schema.sql:5–277` là schema đã nghiệm thu với các ràng buộc khác. | Lan can cho launcher và seed, dùng duy nhất schema chuẩn cho app, xác minh checksum và không nhập dump legacy vào DB phát triển. |
| A-04 | P0 | HUY, PHUONG | `index.php:67–230` có các nhánh ghi catalog, phòng, suất và đánh giá. `controllers/CinemaController.php:139–171` nhận tên tác giả từ input. | Đưa ghi quản trị qua ADMIN, đánh giá qua Auth và bằng chứng của Booking, áp CSRF từ Application. |
| A-05 | P0 | QUY, PHUONG | `controllers/BookingController.php:30–42,87–98` lấy thông tin khách và mã đặt từ request. `models/Booking.php:214–232` chốt trạng thái theo mã, thiếu đối chiếu chủ và payment attempt. | Dùng identity server và kiểm chủ dưới lock, thay đường thanh toán bằng state machine chuẩn, giới hạn mô phỏng ở dev/test. |
| A-06 | P0 | HUY, QUY | `models/Cinema.php:114–172` khóa phòng cho tạo lịch. `models/Booking.php:17–55,83–128` bắt đầu bằng suất, dọn hạn toàn cục và khóa combo trước mã. | Dùng chung khóa phòng và thứ tự D-04/D-05/D-06. Cùng PDO, đọc lại dưới lock, bảo tồn lịch sử. |
| A-07 | P1 | HUY, QUY | `controllers/CinemaController.php:174–253` và `models/Cinema.php:202–254` ghi combo/mã giảm trong module Cinema. `models/Cinema.php:36–97` đọc trực tiếp trạng thái đặt vé. | QUY sở hữu catalog đặt vé và chiếm chỗ. HUY cung cấp suất/sơ đồ và dùng projection khả dụng, lịch sử và chứng cứ đánh giá theo hợp đồng. |
| A-08 | P1 | HUY, QUY, PHUONG | `app/Controllers/Movies/MovieController.php:12–27`, `app/Controllers/Booking/BookingController.php:11–13` và `VietCinema/pages/*` còn dùng mẫu tĩnh hoặc JS mô phỏng. | Thay nguồn dữ liệu từng route, dùng layout hiện tại, kiểm UI với đơn/vé ghi thật vào MySQL test trước khi chuyển traffic. |
| A-09 | P1 | PHUONG, HUY, QUY | `tests/lint.php:6–13` bỏ sót thư mục legacy và seed. `tests/Integration/Database/protocols.php` cung cấp fixture giao thức SQL. 87/87 PHP syntax đã chạy riêng, chưa có HTTP suite nghiệp vụ legacy. | Thêm CI lint toàn bộ PHP Git-tracked và test service/HTTP cùng E2E theo route, khóa và quyền. Không dùng số PASS fixture để kết luận nghiệp vụ đã tích hợp. |
| A-10 | P1 | PHUONG, HUY, QUY | `app/Core/Request.php:18–34` và `app/Middleware/VerifyCsrf.php:12–21` dùng body form. `index.php:32–41,61–62` nhận JSON và đổi method. | Chốt contract HTML/JSON, lỗi, CSRF và compatibility với consumer đã xác minh trước khi thay API. |

## Ranh giới dữ liệu và quyết định còn mở

- Local Laragon `127.0.0.1:3306/viet_cinema` với 15 bảng và 366 bản ghi là thông tin bàn giao. Audit không kết nối instance đó. Database Integration và Auth đã dùng hai MySQL test riêng, cổng loopback động hoặc cổng test được chỉ định. [Báo cáo kiểm thử](BASELINE_TEST_REPORT.md)
- Cần PHUONG, HUY và QUY duyệt chính sách tiếp nhận dữ liệu cũ trước khi viết quy trình nhập. Phải có ánh xạ identity, múi giờ, điều kiện tiền và nguồn chứng minh trạng thái lịch sử. Tập phát triển canonical đang có là dữ liệu cần bảo toàn. [Điểm chờ quyết định](SCHEMA_MAPPING.md#quyết-định-dữ-liệu-trước-khi-chuyển)
- Quy tắc quyền quản trị và thứ tự giao dịch đã chốt trong Database Foundation. Đường ghi chéo duy nhất cần phối hợp rõ là liên kết đánh giá với đơn trong cùng transaction. [Sở hữu dữ liệu](../MODULE_DEPENDENCIES.md) · [Quy tắc giao dịch](../DATABASE_CONSTRAINTS.md)
