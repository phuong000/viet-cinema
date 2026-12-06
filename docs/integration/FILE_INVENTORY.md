# Kiểm kê file baseline

**220 file Git-tracked** từ `git ls-tree -r --name-only bd063598beced5d2e9cb28c363a557a5e87d1bff`. Cây nguồn trùng workspace `integration/team-v1`. Mỗi đường dẫn có một phân loại chính. Bản kiểm kê giữ cả bằng chứng lịch sử và placeholder để phân biệt chúng với code phục vụ nghiệp vụ.

| Phân loại | Số file | Ý nghĩa |
| --- | ---: | --- |
| canonical | 173 | Nền MVC/DB/Auth, hạ tầng, test, tài liệu và bằng chứng đã theo dõi. |
| legacy | 3 | Entry point, kết nối DB và DDL cũ cần ngừng dùng theo kế hoạch. |
| duplicate | 4 | Home, shell hoặc style có chức năng trùng với MVC. |
| placeholder | 28 | Khung tuyến MVC, màn hình mẫu, placeholder Postman hoặc thư mục trống. |
| integration-required | 12 | Controller/model cũ và các bước UI có hành vi cần chuyển. |

Bằng chứng và cách xử lý các mục P0/P1 truy vết theo ID ở tổng quan. `config/database.php` xuất hiện trong Git index dù đã được ignore. Artifact runtime và file local ngoài Git nằm ngoài inventory baseline. [Tổng quan phát hiện](POST_MERGE_AUDIT.md#phát-hiện-và-xử-lý) · [Trình tự chuyển](MODULE_MIGRATION_PLAN.md) · [Phạm vi test](BASELINE_TEST_REPORT.md)

## Entry point, cấu hình, metadata và công cụ

| Đường dẫn | Phân loại | Phụ trách | Ghi chú |
| --- | --- | --- | --- |
| `.env.example` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `.gitattributes` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `.gitignore` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `.htaccess` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `.postman/resources.yaml` | placeholder | HUY, QUY | P2 · A-10 · Metadata/scaffold Postman. Request đã theo dõi có URL rỗng. |
| `FOUNDATION_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `README.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `bootstrap.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `composer.json` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `config/database.example.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `postman/collections/New Collection/.resources/definition.yaml` | placeholder | HUY, QUY | P2 · A-10 · Metadata/scaffold Postman. Request đã theo dõi có URL rỗng. |
| `postman/collections/New Collection/New Request.request.yaml` | placeholder | HUY, QUY | P2 · A-10 · Metadata/scaffold Postman. Request đã theo dõi có URL rỗng. |
| `postman/globals/workspace.globals.yaml` | placeholder | HUY, QUY | P2 · A-10 · Metadata/scaffold Postman. Request đã theo dõi có URL rỗng. |

## MVC, routes, public và storage

| Đường dẫn | Phân loại | Phụ trách | Ghi chú |
| --- | --- | --- | --- |
| `app/Controllers/Admin/DashboardController.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Controllers/Auth/AuthController.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Controllers/Booking/BookingController.php` | placeholder | QUY | P1 · A-08 · Slot MVC chuẩn cho luồng đặt vé. |
| `app/Controllers/HomeController.php` | placeholder | PHUONG | P1 · A-08 · Route hoặc shell MVC chuẩn. Nội dung mẫu cần nối module theo phạm vi. |
| `app/Controllers/Movies/MovieController.php` | placeholder | HUY | P1 · A-08 · Slot MVC chuẩn, nguồn dữ liệu/route nghiệp vụ còn phải bổ sung. |
| `app/Core/Application.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Controller.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Csrf.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Database.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Environment.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/HttpException.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Model.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Request.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Response.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Router.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Session.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/Validator.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Core/View.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Helpers/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |
| `app/Middleware/Middleware.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Middleware/RequireAccess.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Middleware/VerifyCsrf.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Models/Auth/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |
| `app/Models/Auth/DuplicateEmail.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Models/Auth/Role.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Models/Auth/User.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Models/Auth/UserRepository.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Models/Booking/.gitkeep` | placeholder | QUY | Giữ thư mục. Không có logic chạy. |
| `app/Models/Movies/.gitkeep` | placeholder | HUY | Giữ thư mục. Không có logic chạy. |
| `app/Services/Auth/AccessPolicy.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Auth/AccessStatus.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Auth/AuthService.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Auth/DenyAccess.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Auth/LoginThrottle.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Auth/LoginThrottled.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Auth/SessionAccess.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Services/Booking/.gitkeep` | placeholder | QUY | Giữ thư mục. Không có logic chạy. |
| `app/Services/Movies/.gitkeep` | placeholder | HUY | Giữ thư mục. Không có logic chạy. |
| `app/Views/admin/dashboard.php` | placeholder | PHUONG | P1 · A-08 · Route hoặc shell MVC chuẩn. Nội dung mẫu cần nối module theo phạm vi. |
| `app/Views/admin/index.php` | placeholder | PHUONG | P1 · A-08 · Route hoặc shell MVC chuẩn. Nội dung mẫu cần nối module theo phạm vi. |
| `app/Views/auth/access-denied.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/auth/form.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/booking/index.php` | placeholder | QUY | P1 · A-08 · Slot MVC chuẩn cho luồng đặt vé. |
| `app/Views/errors/http.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/home.php` | placeholder | PHUONG | P1 · A-08 · Route hoặc shell MVC chuẩn. Nội dung mẫu cần nối module theo phạm vi. |
| `app/Views/layouts/admin.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/layouts/main.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/movies/index.php` | placeholder | HUY | P1 · A-08 · Slot MVC chuẩn, nguồn dữ liệu/route nghiệp vụ còn phải bổ sung. |
| `app/Views/movies/show.php` | placeholder | HUY | P1 · A-08 · Slot MVC chuẩn, nguồn dữ liệu/route nghiệp vụ còn phải bổ sung. |
| `app/Views/movies/showtimes.php` | placeholder | HUY | P1 · A-08 · Slot MVC chuẩn, nguồn dữ liệu/route nghiệp vụ còn phải bổ sung. |
| `app/Views/partials/alerts.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/partials/footer.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/partials/header.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `app/Views/partials/movie-card.php` | placeholder | PHUONG | P1 · A-08 · Route hoặc shell MVC chuẩn. Nội dung mẫu cần nối module theo phạm vi. |
| `public/.htaccess` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `public/assets/css/app.css` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `public/assets/images/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |
| `public/assets/js/app.js` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `public/index.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `routes/admin.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `routes/auth.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `routes/booking.php` | placeholder | QUY | P1 · A-08 · Slot MVC chuẩn cho luồng đặt vé. |
| `routes/movies.php` | placeholder | HUY | P1 · A-08 · Slot MVC chuẩn, nguồn dữ liệu/route nghiệp vụ còn phải bổ sung. |
| `routes/web.php` | canonical | PHUONG | MVC/Auth, cấu hình mẫu, hạ tầng hoặc asset chung đã theo dõi. |
| `storage/cache/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |
| `storage/logs/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |

## Legacy và mẫu giao diện

| Đường dẫn | Phân loại | Phụ trách | Ghi chú |
| --- | --- | --- | --- |
| `VietCinema/assets/css/style.css` | duplicate | QUY, PHUONG | P1 · A-08 · Trùng vai trò layout/theme. Chỉ chuyển component booking có phạm vi. |
| `VietCinema/includes/footer.php` | duplicate | QUY, PHUONG | P1 · A-08 · Trùng vai trò layout/theme. Chỉ chuyển component booking có phạm vi. |
| `VietCinema/includes/header.php` | duplicate | QUY, PHUONG | P1 · A-08 · Trùng vai trò layout/theme. Chỉ chuyển component booking có phạm vi. |
| `VietCinema/index.php` | duplicate | QUY, PHUONG | P1 · A-08 · Trang chủ mẫu song song. Dồn điều hướng về trang chủ MVC. |
| `VietCinema/pages/chon-combo.php` | integration-required | QUY | P1 · A-08 · Mẫu bước đặt vé. Dùng view MVC và dữ liệu server. |
| `VietCinema/pages/chon-ghe.php` | integration-required | QUY | P1 · A-08 · Mẫu bước đặt vé. Dùng view MVC và dữ liệu server. |
| `VietCinema/pages/chon-suat.php` | integration-required | QUY | P1 · A-08 · Mẫu bước đặt vé. Dùng view MVC và dữ liệu server. |
| `VietCinema/pages/ket-qua.php` | integration-required | QUY | P1 · A-08 · Mẫu bước đặt vé. Dùng view MVC và dữ liệu server. |
| `config/database.php` | legacy | PHUONG, HUY | P0 · A-02 · Lớp Database global đang tracked. Thay call site và bỏ tracking ở PR riêng. |
| `controllers/BookingController.php` | integration-required | QUY | P0 · A-05, A-06 · Chuyển logic sang Booking service/repository và Auth. |
| `controllers/CategoryController.php` | integration-required | HUY | P1 · A-04, A-08 · Đưa catalog/validation sang namespace MVC và bảng chuẩn. |
| `controllers/CinemaController.php` | integration-required | HUY, QUY | P0 · A-04, A-06, A-07 · Tách phòng/ghế/suất/review khỏi combo/mã. |
| `controllers/MovieController.php` | integration-required | HUY | P1 · A-04, A-08 · Đưa catalog/validation sang namespace MVC và bảng chuẩn. |
| `database.sql` | legacy | HUY, QUY | P0 · A-03 · DDL/seed tiếng Anh. Dùng làm đối chiếu. |
| `index.php` | legacy | PHUONG, HUY, QUY | P0 · A-01, A-04, A-05 · Router JSON root. Chuyển từng contract vào routes MVC. |
| `models/Booking.php` | integration-required | QUY | P0 · A-05, A-06 · Chuyển logic sang Booking service/repository và Auth. |
| `models/Category.php` | integration-required | HUY | P1 · A-04, A-08 · Đưa catalog/validation sang namespace MVC và bảng chuẩn. |
| `models/Cinema.php` | integration-required | HUY, QUY | P0 · A-04, A-06, A-07 · Tách phòng/ghế/suất/review khỏi combo/mã. |
| `models/Movie.php` | integration-required | HUY | P1 · A-04, A-08 · Đưa catalog/validation sang namespace MVC và bảng chuẩn. |

## Database Foundation

| Đường dẫn | Phân loại | Phụ trách | Ghi chú |
| --- | --- | --- | --- |
| `database/README.md` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/manifest.json` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/migrations/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |
| `database/migrations/001_auth.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/migrations/002_catalog.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/migrations/003_exhibition.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/migrations/004_booking_catalog.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/migrations/005_booking.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/migrations/006_payment_ticket.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/schema.sql` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/seeds/.gitkeep` | placeholder | PHUONG | Giữ thư mục. Không có logic chạy. |
| `database/seeds/README.md` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |
| `database/seeds/demo.php` | canonical | PHUONG, HUY, QUY | Database Foundation. Bảo toàn DDL, manifest và seed. |

## Kiểm thử

| Đường dẫn | Phân loại | Phụ trách | Ghi chú |
| --- | --- | --- | --- |
| `tests/Acceptance/local.cjs` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Acceptance/portable-git.cjs` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Auth/local.cjs` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Auth/run.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/concurrency.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/constraints.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/protocols.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/run.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/run.ps1` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/suite.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/Database/worker.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/git-audit.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/http.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Integration/router.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/Unit/foundation.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/lint.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |
| `tests/run.php` | canonical | PHUONG, HUY, QUY | Baseline suite. Xem phạm vi và trạng thái thực chạy trong báo cáo kiểm thử. |

## Tài liệu và bằng chứng đã theo dõi

| Đường dẫn | Phân loại | Phụ trách | Ghi chú |
| --- | --- | --- | --- |
| `docs/ARCHITECTURE.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/AUTH_IMPLEMENTATION_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/AUTH_MODULE_CONTRACT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/AUTH_RELEASE_FILES.txt` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/AUTH_RELEASE_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/CODING_STANDARD.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_CONSTRAINTS.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_DECISION_MATRIX.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_DESIGN_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_IMPLEMENTATION_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_RELEASE_FILES.txt` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_RELEASE_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_REVIEW.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_RUNTIME_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_SETUP_GUIDE.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATABASE_TEST_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/DATA_DICTIONARY.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/ERD_RECONCILIATION.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/FOUNDATION_ACCEPTANCE_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/FOUNDATION_GUIDE.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/FOUNDATION_RELEASE_REPORT.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/MODULE_DEPENDENCIES.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/PRE_COMMIT_REVIEW.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/RELEASE_COMMIT_FILES.txt` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/RELEASE_EXCLUDED_FILES.txt` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/SETUP.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/TEAM_WORKFLOW.md` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/erd/viet-cinema-erd-baseline.jpg` | canonical | PHUONG, HUY, QUY | Tài liệu hoặc artifact đã theo dõi. Hợp đồng hiện hành liên kết trong audit. |
| `docs/evidence/README.md` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/README.md` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/candidates.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/composer.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/admin-demo.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/booking.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/error.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/home.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/login.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/movie.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/movies.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/register.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1366x768/showtimes.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/admin-demo.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/booking.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/error.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/home.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/login.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/movie.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/movies.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/register.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/1920x1080/showtimes.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/admin-demo.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/booking.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/error.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/home.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/login.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/movie.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/movies.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/register.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/360x800/showtimes.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/admin-demo.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/booking.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/error.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/home.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/login.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/movie.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/movies.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/register.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/390x844/showtimes.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/admin-demo.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/booking.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/error.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/home.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/login.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/movie.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/movies.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/register.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/768x1024/showtimes.png` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/final/results.json` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/git-audit.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/git-portable.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/git-state.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/http.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/initial-results.json` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/javascript.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/lint.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/acceptance/unit.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/files.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/git-audit.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/git-state.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/http.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/lint.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
| `docs/evidence/unit.txt` | canonical | PHUONG | Bằng chứng/tài liệu lịch sử. Phạm vi kết quả theo baseline tương ứng. |
