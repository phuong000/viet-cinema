# Kiểm thử baseline sau PR #5

**Baseline `bd063598beced5d2e9cb28c363a557a5e87d1bff`.** Phần hồi quy MVC, Auth và schema đã chạy. Gate Git portable **FAIL** vì `config/database.php` đang được theo dõi. Test nghiệp vụ legacy, service Movies/Booking canonical và TLS end-to-end chưa chạy.

## Môi trường cách ly

- Clone tạm của `origin/main` xác minh đúng commit và cây nguồn `fb62b04e72c7f1e8f06066dbe3141c63fcb689eb`. PHP 8.1.10, MySQL Community 8.0.30, Apache 2.4.54 mod_php, Node 24.21.0, Playwright 1.65.1 và Chrome headless 158.0.8127.88.
- Các tiến trình test xóa các biến DB kế thừa trong phạm vi process trước khi chạy. Clone test không có `.env`. `tests/Integration/Database/run.ps1:22–31,39–57,76–95` kiểm cổng loopback, khởi tạo data directory mới bằng `--no-defaults`, xác minh PID/data directory qua runner rồi mới provision hai schema test. Database Integration chạy cổng `33715`. Suite Auth chạy MySQL cổng `63952`, hai worker PHP và cùng app copy biệt lập. Cả hai có bằng chứng shutdown hoàn tất.
- PHP HTTP suite và Apache cấu hình DocumentRoot `public/`. Nhãn evidence của Apache là `postmerge-baseline` trong clone tạm. Ảnh, JSON, log và thư mục MySQL test nằm ngoài workspace tích hợp. Không kết nối Laragon `127.0.0.1:3306/viet_cinema` và không đọc file cấu hình local ngoài Git.

## Kết quả đã quan sát

| Kiểm tra và lệnh/runner | Trạng thái | Kết quả và phạm vi |
| --- | --- | --- |
| `php tests/run.php` | PASS | **63/63**, gồm 11 kiểm MVC ban đầu và bộ Unit foundation. Không mở kết nối DB. |
| `php tests/Integration/http.php` | PASS | **56/56**. Kiểm loopback, response, route/method, CSRF, phiên, HTTP error boundary và fixture Secure cookie. |
| `php tests/lint.php` | PASS | **70/70**. Bootstrap và PHP dưới app/config/public/routes/tests. File cấu hình được kiểm cú pháp, không được thực thi. |
| `git ls-files '*.php'` rồi `php -l` cho từng file | PASS | **87/87**. Bổ sung 4 controller, 4 model, 7 file VietCinema, root `index.php` và `database/seeds/demo.php`. 16 PHP legacy đạt cú pháp. |
| `node --check` cho 4 file JS/CJS được theo dõi | PASS | **4/4**, gồm asset JS, hai runner Acceptance và runner Auth. |
| `php tests/Integration/git-audit.php --portable` | **FAIL** | Exit 255, dừng ở kiểm tra `Ignore sensitive/generated path config/database.php`. Những kiểm tra nằm sau điểm dừng chưa chạy trên baseline. |
| `node tests/Acceptance/portable-git.cjs <php.exe>` | PASS | Fixture Git riêng đạt **32/32** và xác minh guard phase 2 vẫn từ chối nhánh fixture. Runner này kiểm hành vi công cụ trong repo giả, gate trên baseline vẫn FAIL. |
| `powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin <mysql-bin> -Php <php.exe> -Port 33715` | PASS | **58/58** gồm 1 seed, 3 PDO, 32 constraint, 13 transaction, 9 concurrency. SHA-256 **7/7**, snapshot và migrations có metadata giống nhau. |
| `node tests/Integration/Auth/local.cjs <mysql-bin> <php.exe> <playwright> <chrome.exe>` | PASS | Auth HTTP/MySQL **45/45**, gồm 5 repository, 13 đăng ký, 12 đăng nhập, 11 authorization và 4 đăng xuất. |
| Responsive Auth trong runner Auth | PASS | **25/25** trên 5 viewport. MySQL test shutdown được runner xác nhận. |
| `node tests/Acceptance/local.cjs <playwright> <chrome.exe> <apache-dir> <php-dir> postmerge-baseline` | PASS | **93/93** gồm Apache **48/48** và responsive nền **45/45**. Runner xác nhận các tiến trình con đã dừng. |
| TLS end-to-end | NOT RUN | Cookie Secure được kiểm bằng fixture. Chưa chạy HTTPS qua cấu hình reverse proxy hoặc endpoint triển khai. |
| Legacy E2E, import legacy, tích hợp Movies/Booking canonical | NOT RUN | Chỉ kiểm cú pháp và rà tĩnh legacy. Routes chuẩn hiện hiển thị nội dung mẫu. Database suite chạy fixture SQL, Auth suite chạy ứng dụng Auth thật. |

Không cộng số ca lint trùng nhau. Không sử dụng con số 221 PASS lịch sử cho baseline này vì Git portable đã thất bại. Gate Git audit phase 2 không được chạy trực tiếp trên baseline `main`. Nhánh fixture chỉ xác minh guard lịch sử. [Báo cáo nghiệm thu Auth trước merge](../AUTH_IMPLEMENTATION_REPORT.md)

## Phủ thêm trong các PR tích hợp

| ID | Mức | Chủ trì | Bằng chứng khoảng trống | Kiểm thử cần có |
| --- | --- | --- | --- | --- |
| T-01 | P0 | PHUONG | `tests/Integration/git-audit.php:37–43` dừng ở config. `tests/lint.php:6–13` không duyệt các thư mục legacy hoặc seed. | Git portable PASS trên clone mới, quét cả cấu hình và đầu ra public, lint mọi PHP Git-tracked và kiểm cú pháp script/dữ liệu mẫu. Đặt policy hồi quy theo inventory. |
| T-02 | P0 | PHUONG, HUY, QUY | `index.php` và `VietCinema/` thiếu HTTP test. `tests/Acceptance/local.cjs` chủ yếu đo đường canonical. | Test cô lập với DocumentRoot chuẩn xác nhận entry point gốc, dump, cấu hình và legacy pages không được thực thi hoặc phục vụ trực tiếp. Kiểm cả cấu hình reverse proxy và TLS thật ở môi trường test. |
| T-03 | P1 | HUY | `models/Movie.php`, `models/Category.php`, `models/Cinema.php:15–200` chưa có suite nghiệp vụ HTTP. | Fixture tổng hợp cho CRUD ADMIN, catalog công khai chỉ phim đủ điều kiện, M:N thể loại, room/seat format, mốc giờ địa phương/UTC, đệm lịch đúng 15 phút, lịch có hold hoặc lịch sử, CSRF và lỗi theo contract. |
| T-04 | P1 | QUY | `models/Booking.php:15–234` chưa chạy Runtime E2E. `tests/Integration/Database/protocols.php` kiểm fixture D-04–D-08. | Application service với MySQL test thật cho hold, hết hạn đúng mốc, cạnh tranh ghế/quota, rollback và retry, snapshot giá, replay, hòa giải tiền, vé, refund và soát. Fixture hai identity khác nhau xác minh quyền chủ đơn/vé. |
| T-05 | P1 | HUY, QUY | `controllers/CinemaController.php:139–171` chưa tích hợp bằng chứng Đơn/Vé. `VietCinema/pages/*` dùng mẫu tĩnh. | E2E catalog → suất → ghế → đơn → mock xác nhận → vé → hết suất → đánh giá. Chạy cả nhánh đầy ghế, phiên hết hạn, chuyển trạng thái ADMIN, trải nghiệm 5 viewport và điều hướng bàn phím. |
| T-06 | P1 | PHUONG, HUY, QUY | `database.sql:2–46` có lệnh tạo database và hai nhóm seed legacy. Dữ liệu bàn giao 366 bản ghi chưa được xác minh trong audit. | Nếu cần nhập, chỉ đọc bản xuất tổng hợp/sanitized đã duyệt. Chạy preflight, đối chiếu và chạy lại trên hai instance test tách biệt. Kiểm số dòng từng bảng, bản ghi bị từ chối, toàn vẹn FK/UK, timezone và tiền. |
