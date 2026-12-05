# Viet Cinema v1.0.0

Viet Cinema v1.0.0 bàn giao website PHP MVC của PHUONG, HUY và QUY với MySQL schema VC-009, giao diện Cinematic Edition và bộ demo Rich Catalog.

- **Khách hàng** xem phim, lọc lịch, chọn ghế, đặt combo, áp dụng mã giảm giá, kiểm tra lịch sử và xem hoặc in vé QR.
- **Admin** quản lý danh mục, rạp và lịch chiếu, người dùng, đơn đặt vé, giao dịch và vé.
- **Thanh toán** hỗ trợ chuyển khoản QR và tiền mặt tại quầy. Admin đối soát chuyển khoản thủ công. Phiên bản này chưa tích hợp webhook ngân hàng. Vé được cấp sau xác nhận hợp lệ.
- **Cài đặt nhóm** dùng Composer lockfile và `setup.ps1` trên Windows/Laragon. Rich preview có poster, backdrop, lịch và combo hư cấu. Người cài tự đặt mật khẩu demo. `.env.example` mặc định tắt thanh toán.

Cài mới dùng schema canonical 009. Cấu hình ngân hàng, QR và dữ liệu vận hành được cấp riêng cho từng môi trường. [Hướng dẫn cài đặt](https://github.com/phuong000/viet-cinema/blob/v1.0.0/docs/SETUP.md) · [Changelog](https://github.com/phuong000/viet-cinema/blob/v1.0.0/CHANGELOG.md) · [Báo cáo phát hành và kiểm thử](https://github.com/phuong000/viet-cinema/blob/v1.0.0/docs/FINAL_RELEASE_REPORT.md)
