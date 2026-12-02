# Thiết lập MySQL local cho PHUONG, HUY và QUY

## Chuẩn bị

Dùng MySQL Community Server và client 8.0.30 cùng PHP CLI 8.1.10 có PDO MySQL. Từ thư mục gốc repo, đặt đường dẫn tới binary trên máy.

```powershell
$vcMySql = 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin'
$vcPhp = 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe'
$vcPort = 33630
& "$vcMySql\mysqld.exe" --no-defaults --version
& "$vcMySql\mysql.exe" --no-defaults --version
& $vcPhp -v
& $vcPhp --ri pdo_mysql
```

## Chạy schema, migration và suite

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $vcMySql -Php $vcPhp -Port $vcPort
```

Runner tạo instance loopback mới, kiểm data directory, PID, cổng, phiên bản, quyền, checksum 8/8 và strict SQL mode. Nó dựng `viet_cinema_schema_test` từ `schema.sql`, dựng `viet_cinema_test` từ migrations 001–007, đối chiếu `INFORMATION_SCHEMA` với `SHOW CREATE TABLE`, nạp seed và chạy suite. `-SchemaOnly` chỉ chạy DDL. Mỗi lần dùng database và data directory mới rồi dừng instance. Log và metadata nằm trong `%TEMP%\mysql-test-<id>`.

`-Upgrade` dựng database theo 001–006, nạp dữ liệu, áp riêng 007 và đối chiếu các bản ghi trước và sau. Đối với database phát triển đã có 001–006, 007 là thay đổi cần áp một lần trước khi chạy mã RC. Xác nhận đích, sao lưu và kiểm `SHOW CREATE TABLE PHONG_CHIEU` khi lập lịch áp dụng. Các thử nghiệm RC dùng cổng biệt lập.

## Môi trường phát triển

Đặt hai mật khẩu dành riêng cho lần chạy. Mật khẩu MySQL dài 16–64 ký tự ASCII thuộc nhóm chữ, số, gạch ngang và gạch dưới. Mật khẩu demo dài 12–72 byte. Launcher giữ instance tới khi nhấn Enter.

```powershell
function Read-VcLocalPassword($prompt) {
    $secure = Read-Host $prompt -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }
}
$env:VC_DEV_DB_PASSWORD = Read-VcLocalPassword 'Mat khau MySQL test'
$env:VC_DEMO_PASSWORD = Read-VcLocalPassword 'Mat khau tai khoan mau'
try {
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $vcMySql -Php $vcPhp -Port $vcPort -Dev
} finally {
    Remove-Item Env:VC_DEV_DB_PASSWORD,Env:VC_DEMO_PASSWORD -ErrorAction SilentlyContinue
}
```

Trong terminal phát triển, sao chép `.env.example` thành `.env` nếu chưa có. Đồng bộ cổng DSN với launcher rồi điền mật khẩu MySQL vừa đặt vào `DB_PASSWORD`.

```dotenv
APP_ENV=local
DB_DSN=mysql:host=127.0.0.1;port=33630;dbname=viet_cinema_test;charset=utf8mb4
DB_USERNAME=vc_app
DB_PASSWORD=
```

Giữ `.env` trên máy local. Biến môi trường của tiến trình được ưu tiên hơn `.env`. Để kiểm PDO, lưu đoạn dưới vào file PHP tạm, cập nhật đường dẫn tới repo rồi chạy với PHP CLI.

```php
<?php
require 'E:/viet-cinema/bootstrap.php';
$pdo = \App\Core\Database::connection();
$pdo->exec("SET time_zone = '+00:00'");
$pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
$query = $pdo->prepare('SELECT COUNT(*) FROM PHIM WHERE trang_thai = ?');
$query->execute(['PUBLISHED']);
echo $query->fetchColumn(), PHP_EOL;
```

Truy vấn trả 10 phim `PUBLISHED`. Chạy lại `-Dev` trên một instance mới để nạp lại seed. Lịch chiếu của `-Dev` lấy mốc UTC lúc nạp; suite SQL dùng mốc `2026-11-29 12:00:00 UTC`. [README seed](../database/seeds/README.md)

| Thành viên | Điểm bắt đầu |
| --- | --- |
| PHUONG | Kiểm `-SchemaOnly`, manifest, PDO và tài khoản ADMIN, CUSTOMER, tài khoản khóa. |
| HUY | Xem phim, thể loại, lịch, sơ đồ ghế và đánh giá. |
| QUY | Xem đơn, snapshot, quota, thanh toán và vé. Chạy suite để kiểm các ca tranh chấp. |

## Lỗi thường gặp

- Thiếu PDO MySQL. Dùng `php --ini` để xác định cấu hình PHP local và kiểm lại bằng `php --ri pdo_mysql` sau khi bật `extension=pdo_mysql`.
- **Cổng bận.** xem `netstat -ano -p TCP`, đổi `-Port` và đồng bộ DSN.
- **`BLOCKED`.** đọc `mysql.log` trong thư mục run, kiểm phiên bản và quyền ghi thư mục tạm.
- **`Access denied`.** xác nhận launcher còn mở, dùng `127.0.0.1`, cổng đúng và tài khoản `vc_app`.
- **Checksum sai.** dùng đúng file SQL UTF-8/LF theo manifest.
- **DDL dừng giữa chừng.** xem statement và `SHOW CREATE TABLE`, sau đó chạy lại trên instance sạch.
- **MVC lỗi session/log.** kiểm quyền ghi `storage/cache` và `storage/logs`.

Regression MVC chạy bằng `php tests/run.php`, `php tests/Integration/http.php`, `php tests/lint.php`, `php tests/Integration/git-audit.php --portable` và `node --check public/assets/js/app.js`.
