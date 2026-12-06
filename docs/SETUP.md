# Cài đặt Viet Cinema v1.0.0 trên Windows

## 1. Chuẩn bị Laragon

Cài Git, PHP CLI 8.1 trở lên, Composer 2 và MySQL Community Server/client 8.0.30. Mở Laragon Terminal hoặc thêm PHP và Composer vào PATH. Dùng `php -v`, `php --ri pdo_mysql`, `php -m` và `composer --version` để kiểm tra. Bật PDO MySQL, session, `iconv` và `SimpleXML`. HTTP tests cần `curl` và `proc_open`. Browser tests cần Node.js, Playwright và Chrome. Truyền `-Php` nếu PHP CLI của Laragon chưa có trên PATH.

## 2. Cài và mở Rich Catalog

Chạy các lệnh clone và `composer install` trong [README](../README.md), sau đó dùng PowerShell tại thư mục clone.

```powershell
composer check-platform-reqs
$vcLaragon = 'C:\laragon' # Đổi theo nơi cài Laragon.
$vcMySql = Join-Path $vcLaragon 'bin/mysql/mysql-8.0.30-winx64/bin'
powershell.exe -NoProfile -ExecutionPolicy Bypass -File setup.ps1 -Profile Rich -Action Check
powershell.exe -NoProfile -ExecutionPolicy Bypass -File setup.ps1 -Profile Rich -Action Install -MySqlBin $vcMySql -MySqlPort 33630 -WebPort 8004
```

`Install` cấp mật khẩu MySQL ngẫu nhiên nếu chưa đặt `VC_DEV_DB_PASSWORD` và hỏi mật khẩu tài khoản demo qua prompt bảo mật. Chọn mật khẩu riêng, dài 12–72 byte. Bộ cài tạo schema `viet_cinema_rich_demo` cùng fixture hư cấu, rồi truyền cấu hình vào PHP preview. Mở <http://127.0.0.1:8004>. Admin mẫu là `rich-admin@example.test`, khách mẫu là `rich-guest-001@example.test`. Giữ terminal đến khi dùng xong, rồi nhấn Enter.

`-WebPort` là quy trình khởi động đi kèm `setup.ps1`. Rich mở thanh toán mock trên instance demo loopback. Chọn hai cổng riêng còn trống, tránh cổng MySQL 3306.

## 3. Chạy lại và giữ dữ liệu

`Check` xác minh tệp phân phối. Mỗi lần `Install` dựng một instance với data directory mới và in vị trí khi dừng. Các data directory trước vẫn nằm trên đĩa. Seeder Rich được gọi hai lần trên cùng schema trước khi preview chạy. Lần thứ hai trả `already_installed` và giữ nguyên số dòng của 15 bảng. Seeder từ chối schema có dữ liệu dở dang hoặc thuộc bộ dữ liệu khác. Giữ một phiên demo đang chạy nếu cần tiếp tục các đơn trong phiên đó.

Với MySQL chạy lâu dài, dùng tài khoản riêng và đặt DSN trong `.env`. Khởi tạo bằng `database/schema.sql` trên schema mới trống, sau đó dùng quy trình khởi động bên dưới cho các lần sau. Dùng migration có kiểm soát cho database đã có dữ liệu. [Schema và manifest](../database/README.md)

## 4. Khởi động riêng hoặc dùng Apache Laragon

Sau khi MySQL đã chạy và `.env` trỏ đúng đích, chạy từ thư mục clone.

```powershell
php -S 127.0.0.1:8000 -t public public/index.php
```

Kiểm tra `/health`, `/`, `/movies` và `/login`. Dừng bằng Ctrl+C. Với Apache Laragon, đặt VirtualHost `DocumentRoot` và `<Directory>` tới thư mục `public/` của bản clone. Bật `mod_rewrite` và `AllowOverride All`, đặt `Options -Indexes` và `Require all granted` trên thư mục public. Khai báo hostname local trong hosts nếu dùng VirtualHost theo tên. Kiểm lại route, CSS và trang Admin sau khi khởi động Apache. Repo root, `.env`, `storage/` và `vendor/` nằm ngoài document root.

## 5. Cấu hình và kiểm tra

Biến của tiến trình ưu tiên hơn `.env`. `SESSION_SECURE=false` dành cho HTTP loopback và `true` dành cho HTTPS. Cấp quyền ghi vào thư mục runtime cần dùng trong `storage/`. Giới hạn quyền đọc cấu hình, session và log theo tài khoản chạy PHP. Dùng `VC_PAYMENT_MODE=disabled` khi chưa cấu hình thanh toán. [Quy trình thanh toán](PAYMENT_GUIDE.md)

```powershell
composer test
composer lint
composer test:http
```

[Database tests và UpgradeCheck](DATABASE_SETUP_GUIDE.md) · [Kết quả kiểm thử v1.0.0](FINAL_RELEASE_REPORT.md)
