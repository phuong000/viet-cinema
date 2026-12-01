# Bản đồ route và quyền

Chọn một entry point `public/index.php`. Dải route dưới đây là hợp đồng đề xuất cho triển khai. Các path mới chưa tồn tại ở baseline. `routes/auth.php` và route quản trị đã nghiệm thu tiếp tục dùng `RequireAccess`. Định dạng trang và API sẽ được chốt trước khi mở consumer mới. [Quy ước route](../ARCHITECTURE.md) · [Hợp đồng Auth](../AUTH_MODULE_CONTRACT.md)

## Route canonical hiện có

| Method và path | File, bằng chứng | Chủ trì | Quyết định |
| --- | --- | --- | --- |
| GET `/`, `/health` | `routes/web.php:9–13` | PHUONG | Giữ home và health. Khi tích hợp, lấy danh sách phim nổi bật qua read contract của HUY. Health không đọc DB và không xuất metadata nhạy cảm. |
| GET `/movies`, `/movies/{id}`, `/showtimes` | `routes/movies.php:8–10`, `app/Controllers/Movies/MovieController.php:12–27` | HUY | Slot đã có. Detail hiện chỉ hiển thị `sample`. Thay source theo ID và cập nhật fixture hồi quy cùng PR. |
| GET `/booking` | `routes/booking.php:7`, `app/Views/booking/index.php:1–6` | QUY | Giữ điểm vào công khai. Tạo đơn và các trang riêng tư có login. |
| GET/POST `/login`, `/register`, POST `/logout` | `routes/auth.php:7–11` | PHUONG | Giữ contract P-01 đến P-04, gồm CSRF, trạng thái phản hồi và cookie; thêm regression cho đường quay lại nếu được duyệt. |
| GET `/admin`, `/admin/demo` | `routes/admin.php:9–10` | PHUONG | `/admin` có ADMIN. Demo vẫn chỉ có nội dung fixture công khai, không gắn dữ liệu quản trị. |
| GET/HEAD asset tĩnh | `public/.htaccess:1–7`, `app/Core/Application.php:23–30,56–70` | PHUONG | Dùng allowlist tài nguyên của Foundation. Không phục vụ file PHP, dump, config, thư mục nguồn hoặc evidence qua asset. |

`app/Core/Router.php:42–73` ưu tiên route literal, dùng GET cho HEAD, trả 404 nếu path không có và 405 + Allow nếu sai method. Foundation hiện không đăng ký OPTIONS chung và không có wildcard CORS.

## Toàn bộ API legacy và tuyến thay thế

Legacy nhận `resource` và `id` qua query của root `index.php`. Body đọc từ JSON hoặc `$_POST`; `_method` chỉ có tác dụng trên POST legacy. Các path trong cột đích dùng cùng origin và body form cho MVP. Chỉ thêm API JSON khi có consumer được xác minh. [Rà soát API và CSRF](SECURITY_REVIEW.md)

| Mức, chủ trì | Resource legacy và bằng chứng | Route thay thế, dữ liệu vào và quyền |
| --- | --- | --- |
| P1 · HUY | `movies` GET list với `search` hoặc detail `id`. `index.php:67–84`. | GET `/movies?q=…` và `/movies/{id}` công khai. Filter/phân trang kiểm kiểu, ID chuỗi, detail 404 khi không hiển thị được. |
| P0 · HUY, PHUONG | `movies` POST/PUT/DELETE. `index.php:86–96`. | GET/POST `/admin/movies`, GET `/admin/movies/{id}/edit`, POST `/admin/movies/{id}/edit`, POST `/admin/movies/{id}/publish` và `/archive` trên cùng resource. Tất cả ADMIN. Ghi qua CSRF. Chốt chính sách xóa với lịch sử. |
| P1 · HUY | `categories` GET list/detail. `index.php:105–122`. | GET `/categories` và `/categories/{id}` công khai nếu có consumer. Catalog sử dụng bộ lọc `/movies?category=…`. Projection chỉ tên và ID chuẩn. |
| P0 · HUY, PHUONG | `categories` POST/PUT/DELETE. `index.php:124–134`. | GET/POST `/admin/categories`, GET/POST `/admin/categories/{id}/edit`, POST `/admin/categories/{id}/delete`. ADMIN. Kiểm liên kết phim công bố trước ghi/xóa. |
| P0 · HUY | `rooms` GET/POST. `index.php:143–156`. | GET/POST `/admin/rooms`, GET/POST `/admin/rooms/{id}/edit`. ADMIN. Công khai chỉ tên/sơ đồ cần cho suất có thể xem. Nhập kích thước sơ đồ khi tạo. |
| P0 · HUY, QUY | `seats` GET với `room_id/showtime_id`, POST. `index.php:160–182`. | GET `/showtimes/{id}/seats` hiển thị snapshot cho suất công khai, room suy từ suất. GET/POST `/admin/rooms/{id}/seats`, POST `/admin/rooms/{id}/seats/{seatId}/edit` khi cần quản lý, ADMIN. QUY cung cấp projection chiếm chỗ. |
| P0 · HUY, QUY | `showtimes` GET list/filter `movie_id/date` hoặc detail, POST. `index.php:188–208`. | GET `/showtimes?movie=…&date=…`, GET `/showtimes/{id}` công khai. GET/POST `/admin/showtimes`, GET/POST `/admin/showtimes/{id}/edit`, POST `/admin/showtimes/{id}/open`, `/close`, `/cancel` trên cùng resource, ADMIN. Dùng khóa phòng và guard lịch sử. |
| P0 · HUY, QUY | `reviews` GET với `movie_id`, POST. `index.php:214–230`. | GET `/movies/{id}/reviews` công khai theo chính sách hiển thị phim. POST cùng path yêu cầu login + CSRF, lấy actor từ Auth và verify đơn/vé. Điểm/nội dung được kiểm kiểu và độ dài. |
| P0 · QUY | `combos` GET/POST. `index.php:236–249`. | GET `/booking/combos` projection hàng đang bán dùng trong wizard. GET/POST `/admin/combos`, GET/POST `/admin/combos/{id}/edit`, POST `/admin/combos/{id}/deactivate`, ADMIN. |
| P0 · QUY | `discounts` GET/POST. `index.php:253–266`. | GET/POST `/admin/discounts`, GET/POST `/admin/discounts/{id}/edit`, POST `/admin/discounts/{id}/deactivate`, ADMIN. Ở trình đặt vé, nhận mã khi giữ hoặc POST `/booking/quote` có login + CSRF để xem ước tính. Công khai chỉ trả kết quả tra mã của chính yêu cầu, không liệt kê quota/cấu hình. |
| P0 · QUY | `bookings` POST. `index.php:272–278`. | POST `/booking/orders` login + CSRF. Body suất, ghế, combo, mã. Lấy chủ từ session, giá từ DB. HTML PRG tới GET `/booking/orders/{code}`, JSON nếu đã duyệt dùng 201. |
| P0 · QUY, PHUONG | `payments` POST. `index.php:281–287`. | POST `/booking/orders/{code}/payments` chủ đơn + CSRF để yêu cầu lần thử. Kết quả mô phỏng chỉ từ driver server dev/test, định danh bằng attempt ID và kiểm tiền. Không đăng ký endpoint công khai để tự đánh dấu paid. |
| P0 · PHUONG | OPTIONS toàn cục và `_method` từ body. `index.php:4–12,56–65`. | Dùng method đã đăng ký trong Router, form POST rõ nghĩa. Không đưa tiếp method override hay preflight wildcard. Nếu consumer bắt buộc, thay đổi tập trung sau review security. |

Trong các hàng quản trị, cụm `/archive`, `/close` và `/cancel` là suffix trên cùng `/admin/.../{id}`. Không giữ rewrite tổng quát từ root legacy vào MVC. Nếu consumer được xác minh cần chuyển tiếp, chỉ cho phép từng route đọc có scope và thời hạn gỡ đã duyệt.

## Route cần thêm cho luồng đặt vé và vận hành

| Mức, chủ trì | Route đề xuất và quyền | Điều kiện chức năng và bằng chứng |
| --- | --- | --- |
| P1 · QUY | GET `/booking/showtimes/{id}` công khai theo chính sách suất. | `VietCinema/pages/chon-suat.php:118` và `VietCinema/pages/chon-ghe.php:173` đang chuyển trang bằng link tĩnh. Dùng view chọn ghế/upsell với ID thật và snapshot; yêu cầu login ở POST. |
| P0 · QUY | GET `/booking/orders`, GET `/booking/orders/{code}`, POST `/booking/orders/{code}/cancel`. Login, chủ đơn; hủy có CSRF. | `models/Booking.php:131–208` tạo mã/giữ nhưng thiếu lịch sử và hủy. Check owner bằng identity trusted, cập nhật dưới lock và nhả toàn bộ ghế. |
| P0 · QUY | GET `/booking/orders/{code}/tickets`, GET `/booking/orders/{code}/tickets/{ticket}`. Login, chủ đơn. | `VietCinema/pages/ket-qua.php:74` có QR minh họa. Chỉ render vé đã tạo và QR có quyền đọc, cache private/no-store. |
| P0 · QUY, PHUONG | GET `/admin/bookings`, GET `/admin/bookings/{id}`, POST `/admin/bookings/{id}/refund`. ADMIN. | D-07 và `docs/AUTH_MODULE_CONTRACT.md:44–52`. Refund toàn bộ trước giờ chiếu nếu đủ điều kiện và chưa dùng vé, dùng service Booking và replay. |
| P0 · QUY | GET `/admin/payments`, POST `/admin/payments/{id}/reconcile`. ADMIN. | `models/Booking.php:214–234` thiếu attempt và đối soát. Quyết định tiền đến muộn/lệch đi qua trạng thái chuẩn, audit và replay. |
| P0 · QUY, PHUONG | GET `/admin/tickets/scan` cho form, POST cùng path để soát. ADMIN theo MVP. | D-08. Đưa mã vào body và giới hạn response. Ghi trạng thái theo suất, đơn, ghế và vé trong transaction. |
| P1 · QUY | Tác vụ dọn hold và đối soát kỹ thuật chạy dưới process đã cấu hình. | `models/Booking.php:33–55` đang dọn toàn cục trong request giữ. Tách batch job gọi service chung, giữ ranh giới dữ liệu test và prod. |

## Quy ước I/O và kiểm hồi quy

- Hợp đồng mặc định là HTML form POST và redirect 303 cho thao tác thành công. Dùng `Request::all()` cho body, `Request::parameter()` cho path và token `_token` từ `Csrf::token()`. Query filter kiểm riêng. Giá và ID trong DTO giữ dạng chuỗi khi cần bảo toàn miền số. Dữ liệu trả về có whitelist trường.
- Nếu có JSON, đăng ký route trong Application. Thiết kế parse content type, giới hạn kích thước, object schema, CSRF, lỗi JSON cho cả middleware, và cache phù hợp trong một PR. Hiện `Response::json()` có sẵn, `Request::capture()` chưa parse JSON và `RequireAccess` trả lỗi HTML.
- Contract lỗi đề xuất gồm 400 bad request, 401 guest/phiên không hợp lệ khi qua quyền, 403 thiếu quyền hoặc CSRF, 404 không có đối tượng hoặc nhất quán khi che đối tượng của khách khác, 405 kèm Allow, 409 xung đột nghiệp vụ, 422 validation và 500 không lộ nội bộ. Vì CSRF global chạy trước route auth, POST thiếu token có thể trả 403 trước khi kiểm guest.
- Lập bảng kiểm per route cho GET/HEAD, POST, method sai, session hết hạn/khóa, hai chủ đơn, CSRF, cache, response fields và CORS. Baseline chưa kiểm các path đề xuất. [Phạm vi kiểm thử](BASELINE_TEST_REPORT.md)
