# Đối chiếu yêu cầu PHP MVC của Viet Cinema

**Kết quả nghiệm thu phạm vi này: 20/20 tiêu chí triển khai đạt theo ma trận.** Triển khai trên `E:\viet-cinema-integration`, nhánh `integration/team-v1` ở `485b553`. Cây nguồn trước triển khai trùng commit merge PR #5 `bd06359`. Bảng dưới quy đổi Product thành Movie, Category thành thể loại và Product Image thành poster. Repo không có bản đề bài đánh số sẵn. Mã R-01 đến R-20 là cách nhóm các đầu việc do người dùng cung cấp thành tiêu chí kiểm thử.

## Đối chiếu 20 yêu cầu

Trong cột kiểm thử, tên nhóm trong ngoặc vuông là nhãn của runner `tests/Integration/Catalog/run.php` hoặc `tests/Integration/Catalog/browser.cjs`. Các kết quả gắn với lần chạy có dữ liệu giả trên MySQL test.

| Mã yêu cầu | Trạng thái trước triển khai | File triển khai | Route | Chức năng thực tế | Kết quả kiểm thử | Trạng thái sau triển khai | Công việc còn thiếu |
| --- | --- | --- | --- | --- | --- | --- | --- |
| R-01 · MVC, DB và Auth chung | MVC/DB/Auth đã đạt riêng. Root `index.php` còn dispatch legacy. | `public/index.php`, `index.php`, `app/Core/Database.php`, `routes/admin.php` | Mọi route MVC qua `public/index.php` | Kết nối lười qua biến `.env` hiện có. Dùng 15 bảng canonical và Auth đã nghiệm thu. Root legacy trả 404, không nạp DB legacy. | PASS [foundation] kiểm 15 bảng, entry point và đường dẫn legacy. DB 58/58, checksum 7/7, Auth 45/45. | Đạt | Git portable vẫn báo `config/database.php` đang tracked. Xử lý tracking trong PR nền riêng trước phát hành. |
| R-02 · Kế thừa MVC | Controller canonical có sẵn, namespace Models/Movies bỏ trống. | `app/Models/Movies/Movie.php`, `app/Models/Movies/Category.php`, `app/Controllers/Movies/MovieController.php`, `app/Controllers/Admin/CategoryController.php` | `/movies`, `/admin/categories` | Hai model kế thừa `Model`. Controller dùng `Controller` trực tiếp hoặc qua `AdminController`. | PASS [foundation] xác minh quan hệ lớp, các ca HTTP có truy vấn và render thật. | Đạt | — |
| R-03 · CRUD phim | CRUD chỉ có ở schema/API legacy. | `app/Controllers/Admin/MovieController.php`, `app/Models/Movies/Movie.php`, `app/Services/Movies/CatalogEditor.php` | GET/POST `/admin/movies`, GET `/admin/movies/new`, GET/POST `/admin/movies/{id}/edit` và `…/delete` | Admin xem, thêm, sửa và xóa phim đủ điều kiện. Trạng thái công bố, nháp và lưu trữ. | PASS [movie] kiểm ghi hai thể loại, cập nhật, 422 input lỗi và xóa hàng phim/cầu nối. | Đạt | — |
| R-04 · CRUD thể loại | CRUD dùng bảng `categories` legacy. | `app/Controllers/Admin/CategoryController.php`, `app/Models/Movies/Category.php`, `app/Services/Movies/CatalogEditor.php` | GET/POST `/admin/categories`, GET `/admin/categories/new`, GET/POST `/admin/categories/{id}/edit` và `…/delete` | CRUD `THE_LOAI`. Chặn xóa thể loại đang gắn phim. | PASS [category] tạo/sửa/xóa, ID sai 404, dữ liệu không hợp lệ 422 và còn liên kết 409. | Đạt | — |
| R-05 · Danh sách phim theo thể loại | Không có lọc canonical. Legacy gắn một `category_id`. | `app/Models/Movies/Movie.php`, `app/Views/partials/catalog-filter.php` | GET `/movies?category={id}` | Lọc bằng khóa thể loại trong bảng nối. Một phim xuất hiện trong từng thể loại đã chọn. | PASS [public] tìm được cùng phim qua hai bộ lọc ID riêng. | Đạt | — |
| R-06 · Chi tiết phim theo ID | `/movies/sample` render dữ liệu tĩnh. | `app/Controllers/Movies/MovieController.php`, `app/Models/Movies/Movie.php`, `app/Views/movies/show.php` | GET `/movies/{id}` | Dùng ID số hợp lệ, hiện chi tiết phim công bố, thể loại và poster của phim. | PASS [public] phim tạo trong MySQL trả 200. ID không có, URL sample và phim nháp trả 404. | Đạt | — |
| R-07 · Nhiều thể loại trên một phim | Schema có bảng nối, form và CRUD canonical chưa dùng. | `app/Services/Movies/CatalogEditor.php`, `app/Models/Movies/Category.php`, `app/Models/Movies/Movie.php`, `app/Views/admin/movies/form.php` | POST `/admin/movies` và `/admin/movies/{id}/edit` | Khóa thể loại, lưu phim và thay tập liên kết trong một transaction. Phim công bố phải có thể loại. | PASS [movie] hai liên kết, sửa xuống một liên kết, ID thể loại thiếu rollback và không để lại ảnh mới. | Đạt | — |
| R-08 · Tìm kiếm và lọc | Search có ở backend cũ. View công khai chưa kết nối. | `app/Controllers/Movies/MovieController.php`, `app/Models/Movies/Movie.php`, `app/Views/partials/catalog-filter.php` | GET `/movies?q=…&category=…` và `/admin/movies` | Tìm tên phim, đạo diễn hoặc tên thể loại. Có thể kết hợp từ khóa và bộ lọc. Giá trị bind qua PDO. | PASS [public] từ khóa chứa dấu nháy và ký tự wildcard được xử lý như văn bản, lọc kết hợp trả đúng phim. | Đạt | — |
| R-09 · Phân trang | Chưa có phân trang phim. | `app/Models/Movies/Movie.php`, `app/Views/partials/pagination.php` | GET `/movies?page=2`, `/admin/movies?page=2` | 12 phim/trang, sắp theo ngày và ID. Prev/next giữ từ khóa và thể loại. | PASS [public] 13 phim khớp điều kiện được chia 12 + 1, có link giữ bộ lọc. | Đạt | — |
| R-10 · Upload poster khi thêm phim | Legacy chỉ nhận trường poster dạng chuỗi. | `app/Views/admin/movies/form.php`, `app/Controllers/Admin/MovieController.php`, `app/Services/Movies/PosterStorage.php` | POST multipart `/admin/movies`, GET `/posters/{name}` | Lưu ảnh đã mã hóa lại ngoài webroot, ghi tên vào `PHIM.poster` và hiển thị cho phim công bố. | PASS [poster] JPEG/PNG/WebP ghi và đọc qua HTTP bằng MIME ảnh. | Đạt | — |
| R-11 · Kiểm tra file và tên an toàn | Chưa có kiểm upload tập trung. | `app/Services/Movies/PosterStorage.php`, `app/Controllers/Movies/MovieController.php` | POST `/admin/movies`, `/admin/movies/{id}/edit`, GET `/posters/{name}` | Kiểm nguồn file upload, đuôi, MIME, giải mã, giới hạn 4 MiB và 12 megapixel. Tên ngẫu nhiên 128 bit, mã hóa lại bằng GD. | PASS [poster] từ chối file text giả ảnh, đuôi không trùng và quá dung lượng; tên sinh đúng pattern. | Đạt | Bật `fileinfo` và `gd` có JPEG/PNG/WebP ở môi trường chạy. |
| R-12 · Thay poster | Chưa có quản lý vòng đời ảnh. | `app/Services/Movies/CatalogEditor.php`, `app/Services/Movies/PosterStorage.php` | POST `/admin/movies/{id}/edit` | Upload thay thế có tên mới, cập nhật DB, sau commit mới xét xóa ảnh cũ. Bỏ trống giữ ảnh hiện tại. | PASS [poster] thay ảnh còn tham chiếu giữ file, thay ảnh đơn lẻ dọn file cũ. | Đạt | — |
| R-13 · Xóa ảnh hết tham chiếu | Chưa có dọn ảnh khi xóa phim. | `app/Services/Movies/CatalogEditor.php`, `app/Models/Movies/Movie.php` | POST `/admin/movies/{id}/delete` | Sau khi xóa phim, chỉ dọn file quản lý khi cả dữ liệu công bố và bản nháp không còn tham chiếu. | PASS [poster] file dùng chung giữ khi còn phim tham chiếu và mất khi bỏ tham chiếu cuối. | Đạt | — |
| R-14 · Trang chủ dùng MySQL | Trang chủ hiện phim giả lập. | `app/Controllers/HomeController.php`, `app/Models/Movies/Movie.php`, `app/Views/home.php` | GET `/` | Tối đa sáu phim công bố, liên kết thật. Trang có trạng thái rỗng khi chưa cấu hình DB hoặc chưa có dữ liệu. | PASS [public] phim vừa tạo trên MySQL xuất hiện ở trang chủ. | Đạt | — |
| R-15 · Danh sách phim khách | Danh sách một thẻ mẫu. | `app/Views/movies/index.php`, `app/Views/partials/movie-card.php`, `app/Models/Movies/Movie.php` | GET `/movies` | Thẻ phim thật có tên, thời lượng, thể loại, poster nếu có và đường dẫn chi tiết. Chỉ liệt kê phim PUBLISHED. | PASS [public] danh sách có dữ liệu MySQL, draft bị ẩn, bộ lọc và phân trang trả đúng số thẻ. | Đạt | — |
| R-16 · Responsive | Responsive nền đã nghiệm thu cho trang mẫu. | `public/assets/css/app.css`, `app/Views/movies/`, `app/Views/admin/` | `/`, `/movies`, `/movies/{id}` và `/admin/*` | Layout nền với grid, form và điều hướng co theo viewport. | PASS 46/46 [responsive-catalog] trên 5 viewport, gồm thao tác thật trong browser. | Đạt | — |
| R-17 · Dashboard Admin | Trang Auth bảo vệ, nội dung tĩnh. | `app/Controllers/Admin/DashboardController.php`, `app/Models/Admin/ManagedUser.php`, `app/Views/admin/index.php` | GET `/admin` | Đếm phim, phim công bố, thể loại và tài khoản. Có liên kết tới từng màn hình. | PASS [admin] số đếm so với MySQL và kiểm liên kết. | Đạt | — |
| R-18 · Quản lý người dùng | Có Auth register/login, chưa có giao diện quản lý. | `app/Controllers/Admin/UserController.php`, `app/Models/Admin/ManagedUser.php`, `app/Views/admin/users/` | GET `/admin/users`, GET/POST `/admin/users/{id}/edit` | Tìm, phân trang, đổi vai trò và khóa/mở tài khoản. Giữ identity và lịch sử. Chặn tự đổi quyền hoặc tự khóa. | PASS [admin] đổi quyền thực, khóa làm phiên mất quyền, danh sách không lấy hash, chặn chỉnh chính mình. | Đạt | — |
| R-19 · Form, xác nhận, thông báo | Auth có form, Admin thiếu form nghiệp vụ. | `app/Views/admin/movies/form.php`, `app/Views/admin/categories/form.php`, `app/Views/admin/confirm-delete.php`, `app/Views/layouts/admin.php` | GET `new`, GET/POST `edit` và `delete`, POST tạo phim/thể loại | GET xác nhận không ghi. POST có token và ghi thành công trả 303 + flash. Validation trả 422, conflict tài nguyên trả 409. | PASS [admin], [movie], [category] kiểm GET/POST và thông báo. Chrome xác nhận tạo phim có poster và xóa bằng form. | Đạt | — |
| R-20 · Quyền, CSRF, XSS, SQLi, IDOR, bảo vệ tham chiếu | Auth canonical đã có. Legacy ghi không đi qua middleware và có thao tác xóa khác ràng buộc chuẩn. | `routes/admin.php`, `app/Middleware/RequireAccess.php`, `app/Middleware/VerifyCsrf.php`, `app/Core/View.php`, `app/Models/Movies/Movie.php`, `app/Services/Movies/PosterStorage.php` | `/admin/*`, `/movies/{id}`, `/posters/{name}` | ADMIN mới quản trị. Escape output, bind input, kiểm ID/quyền. Ảnh chỉ đọc qua handler. Cấm xóa phim có suất chiếu hoặc đánh giá, kể cả suất đã có đơn. | PASS [security] khách 401, CUSTOMER 403, token sai bị từ chối, sửa user qua ID bị chặn với CUSTOMER và đơn/suất còn nguyên khi xóa phim trả 409. | Đạt trong các ca đã chạy | TLS end-to-end chưa chạy. |

## Trình tự, phụ thuộc và bàn giao

| Bước | Chủ trì và phối hợp | Phụ thuộc | Phần đã triển khai và cách nghiệm thu |
| --- | --- | --- | --- |
| 1 · Nền và biên truy cập | PHUONG | MVC/DB/Auth đã nghiệm thu | Giữ Core, Auth routes, middleware và DDL. Cô lập dispatcher root. Lint và kiểm endpoint private/legacy trước khi chạy luồng dữ liệu. |
| 2 · Catalog | HUY, PHUONG review quyền | 1, khóa chuẩn `PHIM/THE_LOAI/PHIM_THE_LOAI` | Áp dụng pattern PDO binding, CRUD và search hợp lệ của HUY lên tên bảng/cột canonical. Nghiệm thu nhóm [category], [movie], [public] trên dữ liệu MySQL. |
| 3 · Poster và giao diện | HUY phối hợp PHUONG | 2, `fileinfo` và `gd` | Lưu file và ghi tham chiếu có quy tắc rollback/cleanup. Nghiệm thu nhóm [poster], sau đó kiểm homepage, list, detail và Admin trong Chrome. |
| 4 · Quản trị người dùng | PHUONG | 1, Auth `SessionAccess` | Lấy actor từ session đã xác thực, khóa hàng actor/target khi cập nhật quyền. Nghiệm thu [admin], [security] và chạy lại Auth. |
| 5 · Ranh giới lịch/đơn | QUY phối hợp HUY | 2, FK `SUAT_CHIEU → PHIM` và `DON_DAT_VE → SUAT_CHIEU` | Catalog bảo toàn luồng và dữ liệu sở hữu của QUY. Nghiệm thu với phim có suất và đơn bằng MySQL fixture. Tái lập Database Foundation và chạy workflow catalog sau nghiệm thu từng nhóm. Luồng giữ ghế, thanh toán và vé nằm trong task board tích hợp riêng. |

Giữ nguyên `database/schema.sql`, sáu migration, manifest và seed. File `database.sql` cùng controller/model/UI legacy được giữ trong cây nguồn để đối chiếu, nằm ngoài entry point public. [Audit sau merge](integration/POST_MERGE_AUDIT.md) · [Task board tích hợp](integration/INTEGRATION_TASK_BOARD.md)

## Kiểm thử và giới hạn

| Bộ kiểm | Kết quả thực tế |
| --- | --- |
| MVC Foundation và loopback HTTP | **63/63** và **56/56 PASS** |
| PHP lint theo runner | **92/92 PASS** |
| Database Integration, MySQL Community 8.0.30 | **58/58 PASS**, SHA-256 7/7, metadata snapshot và migrations khớp |
| Auth HTTP/MySQL và responsive Auth | **45/45** và **25/25 PASS** |
| Catalog HTTP/MySQL | **39/39 PASS**, gồm 3 foundation, 4 admin, 10 security, 5 category, 6 movie, 7 poster, 4 public |
| Chrome responsive Catalog | **46/46 PASS** trên 5 viewport, gồm workflow thêm poster và xác nhận xóa |
| Apache và responsive nền | **48/48** và **45/45 PASS**, các process runner đã dừng |
| Git audit portable | **FAIL** tại kiểm tra `config/database.php` đang được Git theo dõi từ baseline |
| TLS end-to-end | **NOT RUN** |

Lượt chạy dùng PHP 8.1.10, MySQL 8.0.30, Apache 2.4.54 và Chrome headless 158.0.8127.88. App/test copy trong thư mục tạm, không có `.env` của người dùng. Launcher Auth/Catalog khởi tạo MySQL mới trên loopback cổng động `59201`. Database Integration dùng một MySQL test khác ở `33716`. Hai launcher xác minh PID/data directory/schema trước khi ghi và có log shutdown hoàn tất. Không kết nối instance `127.0.0.1:3306/viet_cinema`.

Hai phép kiểm được sửa trước lần chạy đạt. Runner PHP xóa cache stat trước khi kiểm file đã bị worker HTTP xóa. Runner Apache chấp nhận phản hồi 304 khi đã quan sát cùng tài nguyên trả 200 trong phiên trình duyệt đó. Các thay đổi này không bỏ kiểm filesystem, layout hay tải asset.

Dùng `public/` làm DocumentRoot và cho PHP ghi `storage/uploads/posters/`. Đặt giới hạn PHP `upload_max_filesize` từ 4 MiB và `post_max_size` cao hơn để có chỗ cho các trường multipart. Ứng dụng không tự nhập ảnh hoặc dữ liệu từ DDL legacy. Nếu lượt dọn file không thể xác minh tình trạng DB, service giữ ảnh để tránh xóa một tham chiếu đã commit.

### Chạy lại trong bản sao tạm

Dùng biến đường dẫn tới các runtime đã cài. Chạy trong clone sạch chứa thay đổi, bỏ các biến DB local kế thừa, và để launcher tạo dữ liệu giả riêng.

```powershell
& $php tests/run.php
& $php tests/Integration/http.php
& $php tests/lint.php
& $php tests/Integration/git-audit.php --portable
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Database/run.ps1 -MySqlBin $mysqlBin -Php $php -Port 33716
node tests/Integration/Auth/local.cjs $mysqlBin $php $playwright $chrome --catalog
node tests/Acceptance/local.cjs $playwright $chrome $apacheDir $phpDir requirements
```
