# Quy trình thanh toán QR và tiền mặt

**Admin xác nhận chuyển khoản bằng đối soát thủ công. Viet Cinema v1.0.0 chưa tích hợp webhook ngân hàng.**

## Chuyển khoản QR

1. Khách chọn chuyển khoản, kiểm tra tổng tiền và làm theo QR, thông tin nhận và nội dung riêng hiển thị trên đơn.
2. Khách gửi thông báo đã chuyển khoản. Giao dịch tiếp tục ở trạng thái chờ và chưa phát hành vé.
3. Admin kiểm tra tiền thực nhận bằng nguồn đối soát của rạp, khớp số tiền và mã đơn, nhập mã giao dịch ngân hàng và thông tin đối soát. Mỗi mã giao dịch ngân hàng chỉ được ghi nhận một lần.
4. Sau khi xác nhận khoản hợp lệ trong thời hạn giữ ghế, hệ thống hoàn tất đơn và phát hành vé. Khách mở lại lịch sử để xem vé.

## Tiền mặt tại quầy

1. Khách chọn tiền mặt và đưa mã đơn cho nhân viên thu ngân trong thời hạn giữ ghế.
2. Admin đối chiếu số tiền thực nhận và bằng chứng thu tại quầy rồi xác nhận giao dịch.
3. Đơn được hoàn tất và phát hành vé khi xác nhận hợp lệ.

## Đối soát và cấu hình

Giao dịch thiếu hoặc thừa tiền, đến muộn hoặc với ghế đã được bán được chuyển đến `REVIEW_REQUIRED`. Admin đối soát theo chính sách của rạp. Trạng thái này chưa cấp vé. Xác nhận lặp hoặc đồng thời giữ một bộ vé cho mỗi đơn hợp lệ. Doanh thu chỉ ghi nhận giao dịch thành công.

Cấu hình mẫu dùng `VC_PAYMENT_MODE=disabled`. Rich preview dùng `mock` với dữ liệu hư cấu. Test thủ công dùng `manual-test` trên instance biệt lập với QR và biên nhận giả. Môi trường thu tiền dùng `manual` sau khi có schema 009 và hồ sơ do Admin cấu hình. Khi cần tạm dừng thu và xác nhận, chuyển sang `disabled`. [Schema thanh toán](erd/payment-009.md)
