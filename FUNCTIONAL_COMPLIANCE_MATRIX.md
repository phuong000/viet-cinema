# Ma trận tuân thủ chức năng

| Phạm vi | Điểm vào | Kết quả và bằng chứng |
|---|---|---|
| MVC, Auth, catalog PHUONG | `/`, `/movies`, `/login`, `/register`, `/admin/movies`, `/admin/categories`, `/admin/users` | Hồi quy MVC/HTTP, suite Auth, suite Catalog |
| Admin QUY | `/admin`, layout `app/Views/layouts/admin.php`, `public/assets/css/admin.css` | Đăng nhập ADMIN, danh sách dữ liệu MySQL, thống kê giao dịch và các kích thước trình duyệt |
| HUY-01 phòng, loại ghế, sơ đồ, bảo vệ tham chiếu | `/admin/rooms`, `/admin/rooms/{room}/seats` | Tạo phòng, tạo ghế VIP, chặn ghế trùng, kích thước không hợp lệ và xóa dữ liệu còn tham chiếu |
| HUY-01 trạng thái riêng của phòng | `PHONG_CHIEU.trang_thai`, `/admin/rooms/{id}/edit` | PASS 007 gán `ACTIVE` cho phòng cũ và bảo toàn 366 hàng. Khóa trạng thái với hold mới, tiếp tục thanh toán đơn còn hạn và mở lại suất khi kích hoạt phòng |
| HUY-02 quản lý lịch | `/admin/showtimes`, `/showtimes` | PASS thêm, sửa, kiểm tra trùng, lọc ngày/phim và chặn tạo/mở bán tại phòng bảo trì hoặc ngừng hoạt động |
| HUY-03 đánh giá | `/movies/{id}`, `POST /booking/orders/{code}/review` | Chặn trước giờ kết thúc và sai chủ, xác nhận điểm trung bình, giữ một đánh giá mỗi người/phim |
| QUY-01 chọn suất | `/showtimes?movie=&day=` | Lịch, giá và phòng thực tế từ MySQL |
| QUY-02 giữ ghế | `/showtimes/{id}/seats`, `POST /booking/holds` | Trống/giữ/bán, hai tiến trình PHP tranh cùng ghế, hết hạn và nhả ghế, chặn khi trạng thái phòng đổi trước khi lấy được khóa |
| QUY-03 combo và giảm giá | `/admin/combos`, `/admin/discounts`, trang checkout | CRUD, tìm kiếm, bảo vệ lịch sử, snapshot giá và phép tính phía máy chủ. Hai phòng dùng chung quota dưới khóa mã. Đơn hết hạn trả lại lượt |
| QUY-04 đơn và thanh toán | `/booking/orders/{code}` và các thao tác checkout/pay/cancel | Tổng tiền, chặn xác nhận giá cũ, thất bại/thử lại, idempotency, hủy và quá hạn |
| QUY-05 vé và lịch sử | `/booking`, `/booking/orders/{code}/tickets/{ticket}/qr`, `/admin/tickets` | Phát hành một vé mỗi ghế, QR, IDOR, lịch sử, ADMIN tra soát và chặn sử dụng lần hai |
| Quản lý và doanh thu | `/admin/bookings`, `/admin/payments`, `/admin/tickets`, `/admin` | Tra cứu đơn, giao dịch, kiểm tra vé và số liệu giao dịch mô phỏng |
| Authorization và CSRF | Router, middleware và truy vấn theo chủ đơn | Khách 401, CUSTOMER 403 trên ADMIN, chủ khác 404 trên chi tiết đơn và QR, POST thiếu CSRF 403 |
| Nâng cấp và cài mới | `database/schema.sql`, `database/migrations/007_room_status.sql`, `composer.lock` | Đối chiếu metadata dựng mới với nâng cấp dữ liệu cũ, cài từ source và lockfile trong thư mục sạch |
| Credential lịch sử | Commit `15974e9` | **SECURITY BLOCKER OPEN**. Đang chờ bằng chứng thu hồi hoặc xác nhận phạm vi |

Kết quả có số liệu và lệnh chạy lại nằm trong [FINAL_E2E_TEST_REPORT.md](FINAL_E2E_TEST_REPORT.md).
