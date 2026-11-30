# Viet Cinema API

REST API PHP/MySQL cho quản lý phim và quy trình đặt vé xem phim.

## Chạy dự án

1. Dùng PHP có extension `pdo_mysql` và MySQL.
2. Chạy `database.sql` để tạo database `viet_cinema` và các bảng.
3. Cấu hình kết nối bằng biến môi trường (mặc định: `localhost`, database
   `viet_cinema`, user `root`, mật khẩu rỗng):

   - `DB_HOST`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASSWORD`

4. Trỏ web server vào thư mục dự án, hoặc chạy thử bằng
   `php -S localhost:8000`.
5. Gọi API tại `http://localhost:8000/?resource=...`.

Các request ghi dữ liệu nhận JSON với header `Content-Type: application/json`.
Response thống nhất có dạng `{ "status": 200, "message": "...", "data": ... }`.

## API

| Method | URL | Chức năng |
| --- | --- | --- |
| GET | `?resource=movies` | Danh sách phim; thêm `&search=avengers` để tìm theo tên, đạo diễn hoặc thể loại |
| GET | `?resource=movies&id=1` | Chi tiết phim kèm điểm trung bình và số lượt đánh giá |
| GET/POST | `?resource=rooms` | Danh sách / tạo phòng chiếu |
| GET | `?resource=seats&room_id=1&showtime_id=1` | Danh sách ghế và trạng thái còn/đã đặt |
| POST | `?resource=seats` | Thêm ghế vào phòng |
| GET/POST | `?resource=showtimes` | Danh sách/lọc hoặc tạo suất chiếu |
| GET | `?resource=showtimes&id=1` | Chi tiết suất chiếu |
| GET/POST | `?resource=reviews&movie_id=1` | Xem/gửi đánh giá |
| GET/POST | `?resource=combos` | Danh sách / tạo combo |
| GET/POST | `?resource=discounts` | Mã giảm giá đang hiệu lực / tạo mã |
| POST | `?resource=bookings` | Tạo đơn, giữ ghế 15 phút, tính giá và trả QR payload |
| POST | `?resource=payments` | Giả lập thanh toán cho đơn đang chờ |

### Ví dụ request

Tạo phòng và ghế:

```json
{ "name": "Phòng 1" }
```

Gửi JSON trên bằng `POST /?resource=rooms`.

```json
{ "room_id": 1, "seat_number": "A1", "seat_type": "standard" }
```

Gửi JSON trên bằng `POST /?resource=seats`.

Tạo suất chiếu (thời gian dùng `YYYY-MM-DD HH:MM:SS`):

```json
{
  "movie_id": 1,
  "room_id": 1,
  "starts_at": "2030-05-01 09:00:00",
  "ends_at": "2030-05-01 12:00:00",
  "price": 85000
}
```

Gửi JSON trên bằng `POST /?resource=showtimes`.

Đặt ghế và combo. `combos` và `discount_code` là tùy chọn; giá luôn được
đọc lại từ database để không tin giá do client gửi:

```json
{
  "showtime_id": 1,
  "seat_ids": [1, 2],
  "customer_name": "Nguyen Van A",
  "customer_email": "a@example.com",
  "combos": [{ "combo_id": 1, "quantity": 1 }],
  "discount_code": "WELCOME10"
}
```

Gửi JSON trên bằng `POST /?resource=bookings`.

Đơn trả về `booking_code`, số tiền, thời hạn giữ ghế và `qr_payload`. Đây là
QR payload demo để ứng dụng giao diện tự mã hóa thành hình QR; không phải mã
QR thanh toán ngân hàng.

```json
{ "booking_code": "A1B2C3D4E5" }
```

Gửi JSON trên bằng `POST /?resource=payments`.

Thanh toán hiện chỉ là **giả lập**, không thu tiền thật. Dự án chưa tích hợp
cổng thanh toán hay xác thực người dùng. Các API tạo phòng, suất chiếu, combo,
khuyến mãi và thanh toán demo cần được bảo vệ bằng xác thực/phân quyền trước
khi triển khai công khai. Cấu hình CORS hiện cho phép mọi origin theo mẫu API
ban đầu.
