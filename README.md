# Viet Cinema Cinematic Edition v1.0.0

Website rạp chiếu phim PHP MVC của PHUONG, HUY và QUY, dùng schema **VC-009**. Khách xem phim, tra lịch chiếu, giữ ghế, đặt combo, áp dụng mã giảm giá, thanh toán QR hoặc tiền mặt, nhận vé QR và xem lịch sử. Admin quản lý danh mục, lịch chiếu và giao dịch. Admin đối soát chuyển khoản thủ công. Phiên bản này chưa tích hợp webhook ngân hàng.

## Cài và chạy bản demo trên Windows với Laragon

Mở Laragon Terminal có Git, PHP 8.1+ và Composer 2 trên PATH. Bật PDO MySQL, session, `iconv` và `SimpleXML` trong PHP CLI. Chọn thư mục `bin` của MySQL Community Server và client 8.0.30 trên máy.

```powershell
git clone --branch v1.0.0 https://github.com/phuong000/viet-cinema.git
Set-Location viet-cinema
composer install --no-interaction --prefer-dist
if (-not (Test-Path -LiteralPath .env)) { Copy-Item .env.example .env }
$vcLaragon = 'C:\laragon' # Đổi theo nơi cài Laragon.
$vcMySql = Join-Path $vcLaragon 'bin/mysql/mysql-8.0.30-winx64/bin'
powershell.exe -NoProfile -ExecutionPolicy Bypass -File setup.ps1 -Profile Rich -Action Install -MySqlBin $vcMySql -MySqlPort 33630 -WebPort 8004
```

Tạo mật khẩu demo theo prompt (12–72 byte) rồi mở <http://127.0.0.1:8004>. Dùng `rich-admin@example.test` hoặc `rich-guest-001@example.test` với mật khẩu vừa chọn. Rich có phim, poster, backdrop, lịch chiếu, combo và thanh toán mô phỏng. `setup.ps1 -WebPort` khởi động cả MySQL và PHP trên loopback. Nhấn Enter để dừng phiên demo. Chọn cổng trống khác nếu cần.

## Tài liệu

- [Cài đặt Windows và Apache Laragon](docs/SETUP.md) · [Schema, migration và seed](database/README.md)
- [Hướng dẫn khách hàng và đặt vé](docs/CUSTOMER_GUIDE.md) · [Hướng dẫn Admin và phân quyền](docs/ADMIN_GUIDE.md) · [Thanh toán QR và tiền mặt](docs/PAYMENT_GUIDE.md)
- [Kiến trúc PHP MVC](docs/ARCHITECTURE.md) · [ERD VC-009](docs/erd/schema-009.md) · [Từ điển dữ liệu](docs/DATA_DICTIONARY.md)
- [Changelog](CHANGELOG.md) · [Release notes](docs/RELEASE_NOTES_v1.0.0.md) · [Báo cáo phát hành và kiểm thử](docs/FINAL_RELEASE_REPORT.md)

## Cấu trúc và làm việc nhóm

- **PHUONG** phụ trách Auth, phân quyền, User, Admin, Core và layout chung.
- **HUY** phụ trách phim, thể loại, phòng, ghế, lịch chiếu và đánh giá.
- **QUY** phụ trách đặt vé, combo, mã giảm giá, thanh toán, vé và lịch sử.

Các nhánh cá nhân mở PR vào `develop`. `main` là nhánh ổn định. `public/` là document root, `app/` chứa các lớp MVC, `routes/` định tuyến từng module, `database/` chứa schema và seed hư cấu, `storage/` chứa dữ liệu runtime ở máy cài. [Quy trình nhóm](docs/TEAM_WORKFLOW.md) · [Quy chuẩn mã](docs/CODING_STANDARD.md)
