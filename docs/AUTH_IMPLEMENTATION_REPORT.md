# Nghiệm thu Authentication và Authorization 4.1

**GO kỹ thuật cho P-01 đến P-04.** Luồng đăng ký, đăng nhập, phân quyền và đăng xuất đạt 45/45 kiểm tra trên MySQL 8.0.30 và HTTP loopback. Responsive riêng của Auth đạt 25/25 trên Chrome. Kết quả dùng để chủ dự án nghiệm thu.

## 1. Git và môi trường

- Workspace `E:\viet-cinema`, nhánh `PHUONG`, HEAD `a189b938a2a05edf673f050530e2e6f8832af09b`. Commit này là merge PR #3 của Database Foundation và trùng ref cục bộ `origin/develop`, `origin/PHUONG` khi bắt đầu. Remote `origin` là `https://github.com/phuong000/viet-cinema.git`.
- PHP CLI 8.1.10, PDO MySQL qua mysqlnd 8.1.10, MySQL Community 8.0.30. Các suite MySQL dùng DSN loopback từ launcher và tài khoản `vc_app` do launcher cấp. Credential giả sinh theo phiên chạy.
- Thay đổi nằm trong worktree của `PHUONG`. Git index trống. Các ref và 45 JSON bằng chứng nghiệm thu cũ được giữ nguyên.

## 2. Trạng thái phạm vi

| Hạng mục | Kết quả |
| --- | --- |
| P-01 User Model và Repository | **PASS**. PDO native prepares. Tìm theo ID/email, chuẩn hóa email, đọc role và lock, chèn CUSTOMER, bắt lỗi UNIQUE và cập nhật hash có điều kiện. |
| P-02 Đăng ký | **PASS**. Nhận họ tên, email, mật khẩu và xác nhận. Điện thoại cùng ngày sinh tùy chọn theo schema. CSRF và validation tiếng Việt. Thành công trả 303 tới `/login`. |
| P-03 Đăng nhập và đăng xuất | **PASS**. Xác minh hash và khóa tài khoản, giới hạn thử lại, rehash sau xác thực hợp lệ, đổi session ID và CSRF. POST logout hủy phiên và hết hạn cookie. |
| P-04 Authorization | **PASS**. Quyền lấy từ bản ghi MySQL hiện tại. `/admin` bảo vệ phía server. Header hiển thị hành động theo identity. Có hợp đồng dùng chung cho HUY và QUY. |

## 3. File thay đổi

| Loại | File |
| --- | --- |
| Mới · Model | `app/Models/Auth/User.php`, `app/Models/Auth/Role.php`, `app/Models/Auth/UserRepository.php`, `app/Models/Auth/DuplicateEmail.php` |
| Mới · Service | `app/Services/Auth/AuthService.php`, `app/Services/Auth/SessionAccess.php`, `app/Services/Auth/AccessStatus.php`, `app/Services/Auth/LoginThrottle.php`, `app/Services/Auth/LoginThrottled.php` |
| Mới · View | `app/Views/auth/access-denied.php`, `app/Views/admin/index.php` |
| Mới · Test | `tests/Integration/Auth/local.cjs`, `tests/Integration/Auth/run.php` |
| Mới · Tài liệu | `docs/AUTH_MODULE_CONTRACT.md`, `docs/AUTH_IMPLEMENTATION_REPORT.md` |
| Sửa · HTTP và Core | `app/Controllers/Auth/AuthController.php`, `app/Controllers/Admin/DashboardController.php`, `app/Core/Application.php`, `app/Core/Controller.php`, `app/Core/Request.php`, `app/Core/Session.php`, `app/Middleware/RequireAccess.php`, `routes/auth.php`, `routes/admin.php` |
| Sửa · UI | `app/Views/auth/form.php`, `app/Views/admin/dashboard.php`, `app/Views/layouts/admin.php`, `app/Views/layouts/main.php`, `app/Views/partials/header.php`, `public/assets/css/app.css` |
| Sửa · Hồi quy và tài liệu | `tests/Unit/foundation.php`, `tests/Integration/http.php`, `tests/Acceptance/local.cjs`, `README.md`, `docs/ARCHITECTURE.md` |

## 4. Kiến trúc và hợp đồng

`AuthController` nhận dữ liệu từ body, gọi `AuthService` và trả view hoặc redirect 303. `AuthService` dùng `UserRepository` kế thừa `Core\Model`. Repository dùng tên cột ERD trên `NGUOI_DUNG` và binding PDO. Email lưu ASCII chữ thường đã trim. Mật khẩu có tối thiểu 8 ký tự Unicode và tối đa 72 byte với bcrypt trên PHP 8.1.10. INSERT đăng ký ghi rõ CUSTOMER và kèm retry giới hạn khi InnoDB báo deadlock 1213. MySQL UNIQUE quyết định yêu cầu nào thắng.

`SessionAccess` triển khai `AccessPolicy` và đọc trực tiếp ID, vai trò, trạng thái khóa từ MySQL khi kiểm quyền. Projection public chỉ có ID dạng chuỗi, role và trạng thái khóa. Session lưu ID cùng hai mốc thời gian. Phiên hết hạn sau 30 phút không hoạt động hoặc tối đa 8 giờ. Chính sách mặc định từ chối quyền ngoài danh sách. `RequireAccess::login()` và `RequireAccess::admin()` dùng cùng global CSRF middleware. [Hợp đồng và ví dụ tích hợp](AUTH_MODULE_CONTRACT.md)

## 5. MySQL và kiểm thử Auth

Suite Auth dùng launcher Database Foundation ở chế độ `-Dev`, hai tiến trình PHP HTTP độc lập và app copy trong thư mục tạm. Launcher xác minh PID, data directory, bind loopback, đúng phiên bản và schema. Hai lượt DB độc lập cho Auth và Database Integration đã dừng, có mốc `Shutdown complete`. DDL có 15 bảng, 99 cột và 7/7 checksum hợp lệ. Ca đăng ký đồng thời giữ một bản ghi email tạm trong transaction rồi rollback để hai request cùng tranh UNIQUE. Kết quả 303/422 và đúng một bản ghi được lưu.

| Bộ kiểm thử Auth | PASS | Đã kiểm |
| --- | ---: | --- |
| Repository | 5 | Lookup ID/email tồn tại và không tồn tại, chuẩn hóa, role/lock, PDO native prepares, email có dấu nháy đơn được bind như một giá trị và projection không lộ hash. |
| Đăng ký | 13 | MySQL, PRG, hash, giá trị do client gửi cho role/lock/ID, email sai/trùng, mật khẩu ngắn và quá byte, xác nhận sai, ngày/điện thoại sai, CSRF, ký tự HTML vô hại được escape và hai yêu cầu đồng thời. |
| Đăng nhập | 12 | CUSTOMER và ADMIN, lỗi chung cho sai mật khẩu/không có tài khoản/tài khoản khóa, đổi ID, rehash chỉ khi hợp lệ, CSRF, giới hạn thử xuyên cookie và HTTP worker, credential vắng trong session và log. |
| Authorization | 11 | Guest 401, Customer 403 dù gửi role/ID, Admin 200, cookie lạ, phiên sai cấu trúc, hạn idle và tuyệt đối, role bị hạ, lock sau đăng nhập và session bị thu hồi vẫn bị chặn sau mở khóa. |
| Đăng xuất | 4 | POST thành công, GET 405, token cũ 403, cookie hết hạn và session cũ mất quyền. |
| **Tổng** | **45** | **0 FAIL** |

## 6. Regression và kiểm tra bảo mật

| Kiểm tra | Kết quả |
| --- | --- |
| PHP foundation | 63/63 PASS |
| HTTP localhost | 56/56 PASS |
| PHP lint | 69/69 PASS qua runner, thêm `database/seeds/demo.php` PASS riêng |
| Git audit portable | 32/32 PASS, gồm quét mẫu secret và kiểm file ứng viên |
| JavaScript syntax | `app.js` và hai runner Node PASS |
| MVC regression theo cách đếm baseline | 221 PASS, gồm 63 foundation + 56 HTTP + 69 lint + 32 Git + 1 JavaScript |
| Database Integration | 58/58 PASS, gồm 1 seed + 3 PDO + 32 constraint + 13 transaction + 9 concurrency |
| Apache biệt lập | 48/48 PASS |
| Responsive nền | 45/45 PASS |
| Responsive Auth trên MySQL | 25/25 PASS. Năm viewport từ 360×800 đến 1920×1080, gồm đăng nhập/đăng ký, guest vào admin, header Customer và trang Admin. |
| `git diff --check` | PASS |

Kiểm tra bảo mật xác minh phân quyền phía server, dữ liệu từ client không nâng quyền, session fixation, thu hồi phiên, CSRF, binding SQL và escape khi phản chiếu dữ liệu. Private log lỗi chỉ ghi lớp lỗi và vị trí file, bỏ thông điệp ngoại lệ cùng stack arguments. Secret scan đã xem xét cả chuỗi bcrypt công khai dùng cho đường kiểm thời gian của email vắng mặt. Hash này không được gán cho tài khoản.

Các bài hồi quy vốn kiểm form mẫu được cập nhật để kiểm phản hồi validation, CSRF và ranh giới guest. Suite Auth kiểm riêng các đường thành công trên MySQL. Trong lần thử đầu tiên, PowerShell mới truyền dấu nháy vào tham số đường dẫn MySQL. Chạy launcher qua Windows PowerShell theo setup guide đã khắc phục. Ca tranh chấp phát hiện lỗi PDO khi hai INSERT cùng được giải phóng sau rollback. Retry 1213 đã được kiểm lại bằng ca đó.

## 7. Giới hạn

- Bộ giới hạn đăng nhập dùng file có khóa ở máy chủ PHP. Cửa sổ 15 phút gồm tối đa 5 lần sai cho cặp IP/email và 30 lần sai theo IP. Địa chỉ lấy từ `REMOTE_ADDR`. Triển khai nhiều máy hoặc qua proxy cần thiết kế lưu trữ giới hạn dùng chung và cấu hình tin cậy tương ứng.
- Kiểm thử chạy trên local HTTP, Chrome headless và Apache biệt lập. TLS end-to-end, trình duyệt khác và thiết bị vật lý ở trạng thái NOT RUN. Cookie Secure được xác minh bằng fixture HTTPS của hồi quy.
- Auth Application Service đã chạy qua HTTP với MySQL. Bộ Database Integration xác minh các giao thức SQL của Database Foundation. CRUD quản trị, chức năng Movies/Booking của các thành viên và P-05 đến P-10 thuộc các mốc sau.

## 8. Chạy lại và tích hợp

Dùng PHP 8.1.10 có `pdo_mysql` và `curl`. Điền đường dẫn local vào các biến. Chạy suite Auth cùng Playwright và Chrome để tái lập cả 45 ca Auth và 25 ca responsive riêng.

```powershell
$vcMysql = 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin'
$vcPhp = 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe'
$vcChrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
$vcPlaywright = 'C:\duong-dan\playwright'
node tests/Integration/Auth/local.cjs $vcMysql $vcPhp $vcPlaywright $vcChrome

& $vcPhp tests/run.php
& $vcPhp tests/Integration/http.php
& $vcPhp tests/lint.php
& $vcPhp tests/Integration/git-audit.php --portable
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $vcMysql -Php $vcPhp
```

Để kiểm thủ công, chạy launcher `-Dev` và cấu hình DSN cho PHP theo hướng dẫn database. Chạy acceptance Apache/Chrome từ bản sao tạm với nhãn khác `final` nếu cần tái lập bằng chứng nền. [Setup MySQL](DATABASE_SETUP_GUIDE.md) · [Setup Apache và responsive](evidence/acceptance/README.md)

HUY gắn `RequireAccess::login()` vào thao tác ghi đánh giá và `RequireAccess::admin()` vào routes quản trị. QUY lấy `ma_nguoi_dung` từ `SessionAccess::currentUserId()` và kiểm chủ đơn trong service khi xử lý booking. Cả hai dùng token CSRF hiện có trong body form. [Ví dụ theo từng module](AUTH_MODULE_CONTRACT.md)

**Nhiệm vụ tiếp theo sau nghiệm thu.** PHUONG xem xét P-05 đến P-10 ở phiên riêng. HUY và QUY có thể phát triển theo hợp đồng Auth đã nêu.
