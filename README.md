# Viet Cinema Cinematic Edition

Phiên bản đề xuất `v1.0.0-rc.1`. [Kết quả nghiệm thu và điều kiện phát hành](FULL_SYSTEM_IMPLEMENTATION_REPORT.md)

Website rạp chiếu phim PHP MVC của nhóm PHUONG, HUY và QUY. Khách có thể
xem phim và lịch chiếu, giữ ghế, đặt combo, áp dụng mã giảm giá, thanh toán mô phỏng,
nhận vé QR và xem lịch sử. Quản trị viên quản lý danh mục, lịch chiếu và giao dịch.

## Công nghệ

PHP 8.1+, MySQL 8.0, PDO, HTML/CSS và JavaScript. Chạy `composer install`
để cài bộ tạo QR theo `composer.lock`. Laragon cần bật `pdo_mysql`, sessions,
`iconv` và `SimpleXML`. Bộ kiểm thử HTTP còn dùng `curl` và `proc_open`.

## Cài đặt và chạy

```powershell
git clone https://github.com/phuong000/viet-cinema.git
cd viet-cinema
composer install
Copy-Item .env.example .env
```

Sau khi cấu hình MySQL, chạy `php -S 127.0.0.1:8000 -t public public/index.php` và mở
<http://127.0.0.1:8000>. Có thể dùng Apache Laragon với DocumentRoot trỏ đến `public/`,
`mod_rewrite` và `AllowOverride All`. [Cấu hình VirtualHost](docs/SETUP.md#4-apache-laragon-hoặc-xampp)

## Cấu hình database

Để bắt đầu với đủ phim, phòng, ghế, lịch và tài khoản mẫu, chạy launcher `-Dev` và giữ terminal đó mở.
Launcher tạo instance MySQL loopback riêng và nạp schema canonical. Chọn cổng riêng, ví dụ 33630.
Trong `.env`, đặt `APP_ENV=local`, `SESSION_SECURE=false` với HTTP, và các biến sau.

```dotenv
DB_DSN=mysql:host=127.0.0.1;port=33630;dbname=viet_cinema_test;charset=utf8mb4
DB_USERNAME=vc_app
DB_PASSWORD=
```

Điền mật khẩu MySQL đã chọn khi chạy launcher. Đăng nhập ADMIN bằng `demo1@example.test`
và mật khẩu demo bạn đã nhập cho launcher. Dùng tên người dùng mới khi chạy luồng đăng ký.
Ảnh nền, minh họa combo và poster dự phòng đi kèm trong `public/assets/images/`.
Với database trống, áp dụng `database/schema.sql` hoặc migrations 001–008 theo manifest.
Với database đã có 007, sao lưu và áp một lần [migration 008](database/migrations/008_booking_contact.sql)
trước khi chạy mã VC-008. Nếu mới đến 006, áp 007 trước 008. Chế độ runner `-Upgrade` diễn tập cả hai bước trên MySQL biệt lập.
Giữ `.env` và dữ liệu local bên ngoài Git. [Lệnh launcher, biến môi trường và cách nạp seed](docs/DATABASE_SETUP_GUIDE.md#môi-trường-phát-triển)

## Kiểm thử

```powershell
php tests/run.php
php tests/Integration/http.php
php tests/Integration/git-audit.php --portable
php tests/lint.php
node --check public/assets/js/app.js
```

Bộ lệnh trên chạy hồi quy MVC độc lập với MySQL. Bộ E2E mở MySQL loopback, hai tiến trình PHP và Chrome headless.
Xem [kết quả VC-008](docs/VC008_CHECKOUT_COMPLIANCE_REPORT.md) và [lệnh E2E của Cinematic Edition](FINAL_E2E_TEST_REPORT.md).

Git audit `--portable` dùng cho clone mới, nhánh thành viên và CI. Chạy không có cờ này là
nghiệm thu lịch sử giai đoạn 2, yêu cầu đúng nhánh foundation và refs baseline; không dùng làm gate của develop.

## Đặt vé và quản trị

- Vào `/showtimes` để chọn phim và ngày. Vào `/booking` để xem lịch sử sau khi đăng nhập.
- Trong `/admin/rooms`, chọn **Hoạt động**, **Ngừng hoạt động** hoặc **Bảo trì**. Chỉ phòng đang hoạt động tiếp nhận suất mới và giữ ghế mới. Đơn đã giữ còn hạn tiếp tục checkout. Khi bật lại phòng, các suất tương lai còn mở bán xuất hiện trở lại.
- Giữ ghế tối đa 10 phút và kết thúc chậm nhất lúc suất bắt đầu. Có thể thử lại thanh toán thất bại trước hạn.
- Ở checkout, kiểm tra họ tên, email và số điện thoại được điền từ tài khoản, chỉnh cho đơn hiện tại nếu cần và thêm ghi chú tùy chọn. Chọn combo bằng nút tăng, giảm hoặc xóa, rồi bấm **Áp dụng và cập nhật tổng** trước khi thanh toán.
- Máy chủ tự tính tiền từ giá vé, combo và mã giảm giá đã lưu. Thanh toán mô phỏng chạy với `APP_ENV=local` hoặc `test`.
- Chi tiết đơn của khách và Admin hiển thị thông tin người đặt đã lưu. Đơn cũ thiếu snapshot có thông báo riêng. Thay đổi thông tin khi checkout chỉ áp dụng cho đơn đang giữ ghế.
- Quản trị viên dùng `/admin/tickets` để nhập mã vé hoặc dán nội dung quét QR và xác nhận vé đã sử dụng.
- Có thể chạy `php bin/expire-bookings.php` định kỳ để đồng bộ đơn quá hạn về `EXPIRED`.
  Khi khách khác chọn một ghế đã hết hạn giữ, ứng dụng tự giải phóng ghế trong transaction đặt mới.

## Cấu trúc

```text
app/Controllers/{Auth,Movies,Booking,Admin}/
app/Models/{Auth,Movies,Exhibition,Booking}/
app/Services/{Auth,Movies,Exhibition,Booking}/
app/{Core,Middleware,Helpers}/
app/Views/{layouts,partials,auth,movies,booking,admin,errors}/
config/                  Cấu hình tham khảo, cấu hình thật bị ignore
database/{migrations,seeds}/  SQL đã nghiệm thu và seed giả
public/{index.php,assets/}    DocumentRoot duy nhất
routes/{web,auth,movies,booking,admin}.php
storage/{logs,cache}/    File nội bộ, không public
tests/{Unit,Integration}/
docs/                   Kiến trúc, setup, quy chuẩn và workflow
bootstrap.php           Autoload và environment
```

## Làm việc nhóm

- **PHUONG**: Auth, Authorization, Users, Administration, Core, config và layout chung.
- **HUY**: Movies, Categories, Cinema Rooms, Seats, Showtimes, Reviews.
- **QUY**: Booking, Combos, Discounts, Payment, Tickets, Booking History.

Các nhánh cá nhân `PHUONG`, `HUY`, `QUY` mở Pull Request vào `develop`; `main` là nhánh ổn định.
Hồ sơ phát hành ngày 02/12/2026 ghi nhận gate cho credential lịch sử `15974e9` đã **CLOSED**.
Xác nhận của chủ dự án và đối chiếu cấu hình cho thấy credential hiện không được dùng trên các instance đã xác định.
Việc từng sử dụng credential trong quá khứ chưa được xác minh.

Tài liệu: [kiến trúc](docs/ARCHITECTURE.md), [quy trình nhóm](docs/TEAM_WORKFLOW.md),
[coding standard](docs/CODING_STANDARD.md).
