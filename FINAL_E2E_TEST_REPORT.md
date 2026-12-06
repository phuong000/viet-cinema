# Kiểm thử Viet Cinema v1.0.0-rc.1

PHP CLI 8.1.10, MySQL Community 8.0.30, Apache Laragon 2.4.54 và Chrome headless qua Playwright trên Windows. Suite MySQL dựng schema mới trên loopback và xác nhận cổng, PID, thư mục dữ liệu và tài khoản trước khi thực hiện ca ghi. Các tiến trình kiểm thử dừng khi runner kết thúc. Mọi ghi thử dùng instance kiểm thử trên cổng khác 3306.

## Lệnh chạy RC

Chạy từ thư mục gốc của worktree. `$vcPhp` và `$vcChrome` là đường dẫn file thực thi. `$vcMySql` trỏ đến thư mục MySQL `bin`.

```powershell
composer install
php tests/lint.php
php tests/run.php
php tests/Integration/http.php
php tests/Integration/git-audit.php --portable
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $vcMySql -Php $vcPhp -Port 33642 -Upgrade
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $vcMySql -Php $vcPhp -Port 33643
npm install --prefix storage/cache/rc-tools --no-audit --no-fund --ignore-scripts playwright-core@1.65.1 jsqr@1.4.0
$vcPlaywright = Join-Path $PWD 'storage/cache/rc-tools/node_modules/playwright-core'
$env:VC_QR_DECODER = Join-Path $PWD 'storage/cache/rc-tools/node_modules/jsqr'
node tests/Integration/Auth/local.cjs $vcMySql $vcPhp $vcPlaywright $vcChrome --room-rc --catalog
```

`--room-rc` chạy luồng Booking, migration-dependent và kiểm tra giao diện. `--catalog` chạy lại phần chịu ảnh hưởng bởi sửa bộ render. Kết quả Auth và Apache ở phần snapshot trước RC.

## Kết quả đã xác nhận cho RC

| Phạm vi | Bằng chứng |
|---|---|
| Nâng cấp 006 → 007 | PASS port 33642. 366 hàng cũ giữ nguyên giá trị, phòng cũ nhận `ACTIVE`, ba trạng thái hợp lệ round-trip, sai chữ hoa/thường, trạng thái lạ và NULL bị từ chối |
| Dựng schema mới | PASS SHA-256 8/8, 15 bảng, 100 cột, 35 CHECK. `schema.sql` và 001–007 khớp metadata và DDL |
| Hồi quy SQL sau 007 | 58 PASS trên port 33643, gồm 32 constraint, 13 transaction, 9 concurrency, 3 PDO và 1 seed |
| Hồi quy sau sửa bộ render | MVC 63 PASS, HTTP 77 PASS. PHP lint 135 file, JavaScript syntax PASS |
| Cài sạch | Bản sao 294 file ứng viên Git, gồm 59 file bàn giao trước. Composer cài 3 package từ lockfile trên PHP 8.1. Có thể nạp `.env.example` và autoload QR ngay trong bản sao |

Ca đồng thời RC đưa các request chờ khóa InnoDB qua hai PHP worker. Đổi phòng sang bảo trì thắng hold mới và giữ nguyên các bản ghi đơn trước đó. Hai phiên cùng chủ đơn thanh toán hold còn hạn chỉ ghi một giao dịch và một vé. Hai phòng tranh lượt mã cuối chỉ áp thành công một lần. Thanh toán đến sau hết hạn không phát vé, và lượt giảm giá cùng ghế được sử dụng lại đúng điều kiện. Khách khác vẫn nhận 404 với đơn, checkout và QR.

## Lệnh của bàn giao trước RC

Giữ các lệnh sau để truy nguyên snapshot trước khi bổ sung trạng thái phòng.

```powershell
composer install
php tests/lint.php
Get-ChildItem -Recurse public/assets/js,tests -Include *.js,*.cjs | ForEach-Object { node --check $_.FullName }
php tests/run.php
php tests/Integration/http.php
php tests/Integration/git-audit.php --portable
node tests/Acceptance/portable-git.cjs $vcPhp
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $vcMySql -Php $vcPhp -Port 33641
node tests/Integration/Auth/local.cjs $vcMySql $vcPhp $vcPlaywright $vcChrome --catalog --full-system
$env:VC_ACCEPTANCE_OUTPUT = (Join-Path $PWD 'storage/cache/acceptance-full-system')
node tests/Acceptance/local.cjs $vcPlaywright $vcChrome $vcApache (Split-Path $vcPhp) full-system
```

`$vcPhp` và `$vcChrome` là đường dẫn file thực thi. `$vcMySql` trỏ đến thư mục `bin`, `$vcApache` trỏ đến thư mục Apache, và `$vcPlaywright` trỏ đến thư mục module Node `playwright`.

Để chạy thêm phép giải mã độc lập của QR, cài [jsQR](https://github.com/cozmo/jsQR) vào thư mục runtime trước khi gọi `--full-system`.

```powershell
npm install --prefix storage/cache/qr-verification --no-audit --no-fund --ignore-scripts jsqr@1.4.0
$env:VC_QR_DECODER = (Join-Path $PWD 'storage/cache/qr-verification/node_modules/jsqr')
```

## Kết quả snapshot trước RC

| Kiểm thử | Kết quả |
|---|---|
| PHP lint | 134 file PASS |
| JavaScript syntax | PASS nguồn JS và bộ test Node |
| MVC | 63 PASS |
| HTTP | 77 PASS |
| MySQL canonical | Checksum 7/7, metadata trùng nhau, 15 bảng và 58 ca PASS trên port 33641 |
| Auth/MySQL | 45 PASS |
| Catalog/MySQL | 39 PASS, gồm dashboard, phim, thể loại, poster, quyền người dùng và route công khai |
| E2E trên MySQL biệt lập | 9 nhóm PASS trên port 52272, gồm Cinema, Showtime, Combo/Discount, Booking, Payment, Ticket, CSRF, quyền truy cập, IDOR và đặt ghế đồng thời |
| Kiểm QR độc lập | Giải mã ảnh SVG trong Chromium và đối chiếu đúng token MySQL, sau đó ADMIN đánh dấu vé đã sử dụng |
| Responsive với MySQL | 25 ca Auth, 46 ca Catalog, thêm 40 lượt kiểm trang dữ liệu của Booking/Admin ở 5 kích thước |
| Apache và responsive baseline | 102/102 PASS, đóng các tiến trình của runner |
| Portable Git và quét mẫu credential | 32 PASS trong worktree. Fixture branch mới cũng PASS và giữ đúng guard strict |
| Composer | Cài từ lock thành công. Composer không báo advisory cho các package lúc cài |

## Chứng cứ nghiệp vụ

- Trình duyệt đăng ký, đăng nhập, chọn phim và ngày, giữ hai ghế, chọn hai combo và áp mã giảm 20%. Snapshot MySQL ghi giá combo 25.000 ₫, giảm 36.000 ₫ và tổng 194.000 ₫ dù request gửi kèm trường giá giả.
- Xác nhận tổng cũ tạo 0 giao dịch. Gửi lại yêu cầu thất bại giữ đúng một giao dịch `FAILED`. Sau một lần thử mới, giao dịch `SUCCESS`, hai ghế `SOLD`, hai vé và đơn `CONFIRMED` cùng tồn tại. Gửi lại thanh toán không phát hành thêm vé.
- Hai tiến trình PHP bị chặn trước cùng một khóa phòng InnoDB. Khi mở khóa, đúng một khách có đơn giữ ghế. Khách còn lại có thể giữ ghế khi đơn cũ hết hạn. Hủy đơn và chạy tác vụ quét đều giải phóng ghế. Quota mã đã dùng hết được từ chối.
- Một khách khác nhận 404 khi xem đơn, checkout hoặc QR và khi trả tiền, hủy hay đánh giá đơn. POST thiếu CSRF nhận 403. ADMIN tra bằng nội dung QR và lần ghi nhận sử dụng thứ hai trả 409.
- Đánh giá trước khi suất kết thúc bị từ chối. Ca sau suất tạo đánh giá gắn với chủ đơn, hiển thị nội dung đã escape cùng điểm trung bình và từ chối lần gửi trùng.

Quét source kiểm các mẫu credential phổ biến trên ứng viên tracked và untracked. Credential lịch sử tại `15974e9` vẫn là **SECURITY BLOCKER OPEN**. Kết quả E2E dùng PHP workers và MySQL biệt lập. Suite Apache riêng xác nhận cấu hình, router, static asset, bảo mật HTTP và responsive.
