# Thiết lập trên Windows với Laragon hoặc XAMPP

## 1. Chuẩn bị

Cài Git, PHP >= 8.1, MySQL 8.0 và Composer. Bật PDO, `pdo_mysql`, session, `iconv`, `SimpleXML` và
`curl` để chạy HTTP tests. Kiểm tra `php --version`, `php -m`. Nếu chưa có PATH, dùng
`C:\xampp\php\php.exe` hoặc đường dẫn Laragon đang có tại máy này:

```powershell
$phpRuntime = 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe'
& $phpRuntime --version
```

Chạy `composer install` để cài bộ tạo mã QR. Cài Node.js nếu chạy bộ kiểm thử trình duyệt.
`composer test` tương đương `php tests/run.php`.

## 2. Clone mới (bỏ qua nếu đang dùng workspace hiện tại)

```powershell
git clone https://github.com/phuong000/viet-cinema.git
cd viet-cinema
git status
git branch -a
# Chọn nhánh tích hợp sau khi nhánh có trên remote hoặc mở worktree đang triển khai.
code .
Copy-Item .env.example .env
```

Đặt VS Code encoding UTF-8 và line endings LF. Xem [README](../README.md) để chọn nhánh và
cấu hình MySQL cùng seed trước khi khởi động.

## 3. PHP Development Server

```powershell
php -S 127.0.0.1:8000 -t public public/index.php
# Hoặc:
& $phpRuntime -S 127.0.0.1:8000 -t public public/index.php
```

Chạy tại repository root. Mở `http://127.0.0.1:8000`, thử `/movies`, `/login`, `/admin/demo`.
Ctrl+C dừng server. Chỉ bind localhost cho phát triển. Không dùng built-in server cho production.
Application phục vụ CSS/JS/image allowlist trong assets; không dùng `return false` để vô tình chạy PHP upload.

## 4. Apache Laragon hoặc XAMPP

Thêm VirtualHost vào cấu hình Apache rồi đổi đường dẫn ví dụ cho khớp thư mục clone.

```apache
<VirtualHost *:80>
    ServerName viet-cinema.local
    DocumentRoot "C:/laragon/www/viet-cinema/public"
    <Directory "C:/laragon/www/viet-cinema">
        Require all denied
    </Directory>
    <Directory "C:/laragon/www/viet-cinema/public">
        AllowOverride All
        Options -Indexes
        Require all granted
    </Directory>
</VirtualHost>
```

Bật mod_rewrite; khai báo hosts `127.0.0.1 viet-cinema.local` nếu muốn dùng hostname này.
Khởi động lại Apache và mở `http://viet-cinema.local`. Việc chỉnh config/hosts cần quyền quản trị
và do thành viên thực hiện. Nếu đặt dự án trong htdocs, vẫn phải cấu hình document root public;
không truy cập trực tiếp toàn repo qua `http://localhost/viet-cinema`.
Root `.htaccess` deny là lớp dự phòng; không thay thế document root đúng.
PHP có thể dùng handler khác nhau giữa XAMPP và Laragon. Sau khi cấu hình VirtualHost, kiểm trang chủ,
tài nguyên CSS, quyền ADMIN và việc chặn đường dẫn riêng tư. [Kiểm thử Apache](../FINAL_E2E_TEST_REPORT.md)

## 5. Environment và database

`.env` là local và được Git ignore. MySQL dùng `database/schema.sql` hoặc migrations 001–008 trong manifest.
Launcher `-Dev` tạo instance biệt lập và nạp seed có phim, suất, combo, mã giảm giá và tài khoản demo.
Thanh toán mô phỏng dùng `APP_ENV=local` hoặc `test`. Đặt `SESSION_SECURE=false` cho HTTP loopback
và `true` khi truy cập qua HTTPS. [Các bước cấu hình, seed và kiểm tra PDO](DATABASE_SETUP_GUIDE.md)

Ứng dụng tự tạo `storage/cache/sessions`; cấp quyền ghi cho user chạy PHP vào storage/cache và storage/logs.
Đừng đổi quyền toàn bộ repo thành public writable. Nếu session lỗi, kiểm tra ACL của storage thay vì
vô hiệu hóa session security. Session file hết hạn do PHP GC; định kỳ dọn cache/log theo quy trình vận hành.

## 6. Kiểm tra trước PR

```powershell
php tests/run.php
php tests/Integration/http.php
php tests/Integration/git-audit.php --portable
php tests/lint.php
Get-ChildItem app,config,public,routes,tests -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
php -l bootstrap.php
git diff --check
git status --short
git check-ignore .env config/database.php storage/logs/application.log
git ls-files
```

HTTP tests cần curl và proc_open, tự khởi động/dừng server port trống. Không đặt fixture router làm
server router cho website dùng thật. Không đưa logs/session vào Git. Nếu port 8000 bận, chọn port khác;
đừng dừng process không thuộc phiên làm việc của bạn.

Git audit không có `--portable` giữ nguyên guard nghiệm thu giai đoạn 2 (nhánh foundation/SHA baseline).
Clone mới hoặc CI dùng `--portable`: vẫn kiểm ignore, secrets, whitespace và xác nhận refs không bị đổi
trong lúc audit, không yêu cầu có đủ các remote-tracking refs lịch sử.

### Quyền thư mục trên Windows

Chặn HTTP không đồng nghĩa file chỉ một tài khoản local được đọc. Trên Windows, `mkdir(0700)` của PHP
không thay thế NTFS ACL. Kiểm `Get-Acl storage/cache/sessions` và config/log trước dùng máy nhiều tài khoản.
Runtime chỉ cần đọc source và ghi các thư mục storage cần thiết; giới hạn đọc session/log/config theo identity
đã chọn. Không tự áp dụng lệnh ACL chung cho mọi máy hoặc đổi quyền toàn repo. Workspace hiện tại còn ACL
kế thừa rộng; xem FOUNDATION_ACCEPTANCE_REPORT.md trước dùng chung hoặc triển khai.
