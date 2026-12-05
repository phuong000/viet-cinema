# Hướng dẫn quản trị và phân quyền

Đăng nhập tại `/login` bằng tài khoản ADMIN, sau đó mở `/admin`. Trên bản Rich biệt lập, dùng `rich-admin@example.test` và mật khẩu do người cài đặt chọn.

| Vai trò | Quyền |
| --- | --- |
| Khách chưa đăng nhập | Xem trang chủ, danh mục, chi tiết phim, lịch chiếu và ghế. Đăng ký hoặc đăng nhập để tiếp tục đặt vé. |
| CUSTOMER | Giữ ghế, checkout, theo dõi và thanh toán đơn của mình. Xem, in vé và đánh giá phim khi đủ điều kiện. |
| ADMIN | Mở các trang quản trị người dùng, phim, thể loại, phòng, ghế, suất chiếu, combo, mã giảm giá, đơn, giao dịch, vé và hồ sơ thanh toán. |

Ứng dụng lấy vai trò và trạng thái khóa từ dữ liệu tài khoản khi kiểm tra quyền. Các route ghi kiểm tra CSRF. Truy cập của khách chưa đăng nhập trả 401 trên route được bảo vệ. Tài khoản đăng nhập thiếu quyền trả 403. Chi tiết đơn và vé kiểm tra quyền sở hữu. [Kiến trúc và vòng đời request](ARCHITECTURE.md)

## Lịch chiếu và bán vé

- Tạo thể loại và phim, cập nhật poster và thông tin công chiếu. Thiết lập phòng, ghế và suất chiếu. Kiểm tra lịch tránh xung đột.
- Thêm combo và mã giảm giá, kiểm tra trạng thái và thời gian có hiệu lực.
- Tìm đơn bằng mã đặt vé, kiểm tra ghế và trạng thái giao dịch. Soát vé trong mục **Vé** bằng mã trên vé.
- Dùng mục **Người dùng** để quản lý quyền và trạng thái khóa. Tách tài khoản demo khỏi môi trường thu tiền.

Ứng dụng giải phóng ghế đã hết hạn trong transaction khi có lượt giữ mới. Có thể chạy định kỳ `php bin/expire-bookings.php` với cấu hình của môi trường tương ứng để cập nhật trạng thái đơn quá hạn.

## Giao dịch

Vào **Giao dịch → Cài đặt thanh toán** để cấu hình phương thức được duyệt trên môi trường vận hành. Cấu hình, ảnh QR và bằng chứng thu tiền ở phạm vi của môi trường đó. Trong chi tiết giao dịch, đối chiếu khoản thu với số tiền, nội dung chuyển khoản và mã giao dịch ngân hàng, hoặc đối chiếu phiếu thu tại quầy. Chỉ xác nhận khi đã kiểm tra thực nhận. Xử lý giao dịch lệch hoặc quá hạn theo trạng thái đối soát. [Các bước và hiệu lực xác nhận](PAYMENT_GUIDE.md)
