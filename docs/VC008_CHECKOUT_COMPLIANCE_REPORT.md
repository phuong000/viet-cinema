# VC-008 · Nghiệm thu combo và checkout

**Kết quả 6/6 PASS** trên worktree `feature/vc008-checkout`, tạo từ Cinematic Edition `bd63804fb7b84c1533c502bf78afaa6bb1a7b47e`. Kiểm thử ghi dữ liệu dùng MySQL Community 8.0.30 loopback biệt lập. Các nhánh GitHub giữ nguyên trong đợt thực hiện này.

## Đối chiếu yêu cầu đồ án

| Yêu cầu | Kết quả | Tuyến và bằng chứng |
| --- | --- | --- |
| Thêm sản phẩm có kiểm tra điều kiện | **PASS** | Admin tạo combo theo `POST /admin/combos/new`. Máy chủ kiểm tên, mô tả, giá và URL ảnh HTTPS. Khách thêm combo đang bán vào đơn còn giữ ghế. E2E tạo combo hợp lệ và từ chối URL HTTP. [Route Admin](../routes/admin.php) · [Kiểm tra dữ liệu combo](../app/Services/Booking/SalesCatalogEditor.php) |
| Tăng, giảm và xóa có kiểm tra điều kiện | **PASS** | `GET /booking/orders/{code}/checkout` có nút tăng, giảm và xóa. `POST` trên cùng tuyến chỉ lưu cho chủ đơn còn giữ ghế. Số lượng hợp lệ từ 1 đến 20, số 0 bỏ combo. E2E kiểm tổng tạm tính và số lượng lưu lần lượt 2, 1, 0, đồng thời từ chối 21. [Giao diện](../app/Views/booking/checkout.php) · [Kiểm thử checkout](../tests/Integration/FullSystem/checkout.cjs) |
| Hiển thị đúng sản phẩm và kiểm tra thông tin người đặt | **PASS** | Checkout hiển thị ảnh riêng, tên, mô tả, đơn giá, số lượng và thành tiền. Ảnh thiếu, URL cũ không hợp lệ hoặc ảnh trả lỗi đều dùng ảnh dự phòng. Tự điền từ tài khoản và cho phép sửa họ tên, email, điện thoại, ghi chú cho từng đơn. Trình duyệt và máy chủ kiểm tra trường bắt buộc. E2E xác nhận tên tiếng Việt, dữ liệu nhập không hợp lệ và ghi chú HTML hiển thị dưới dạng văn bản. [Giao diện](../app/Views/booking/checkout.php) · [Kiểm tra máy chủ](../app/Services/Booking/BookingContact.php) |
| Tạo đơn mới có kiểm tra điều kiện | **PASS** | `POST /booking/holds` kiểm tài khoản hoạt động, suất và phòng, giới hạn ghế, ghế đúng phòng và khả năng giữ. `POST /booking/orders/{code}/pay` kiểm snapshot hợp lệ dưới khóa đơn trước khi ghi giao dịch. E2E xác nhận thanh toán thiếu snapshot bị chặn, giá gửi từ client bị bỏ qua và hai lượt thanh toán đồng thời chỉ phát vé một lần. [Route Booking](../routes/booking.php) · [Dịch vụ Booking](../app/Services/Booking/BookingService.php) |
| Hiển thị lịch sử đơn hàng của khách | **PASS** | `GET /booking` liệt kê đơn của tài khoản hiện tại. `GET /booking/orders/{code}` hiển thị thông tin đã lưu, phim, phòng, giờ chiếu, ghế, combo, giảm giá, tổng, trạng thái, giao dịch và QR. E2E xác nhận đơn xuất hiện sau thanh toán, tài khoản khác nhận 404 và thay đổi hồ sơ tài khoản không làm đổi snapshot. [Lịch sử](../app/Views/booking/index.php) · [Chi tiết](../app/Views/booking/order.php) |
| Hiển thị đơn hàng trong Admin | **PASS** | `GET /admin/bookings` tìm theo mã đơn, tên người đặt đã lưu, tên tài khoản hoặc phim. `GET /admin/bookings/{code}` hiển thị chi tiết và QR từ `GET /admin/tickets/{code}/qr`. E2E đối chiếu bốn trường snapshot, kiểm đơn cũ và xác nhận tài khoản khách không được đọc QR Admin. [Controller](../app/Controllers/Admin/SalesOperationsController.php) · [Chi tiết Admin](../app/Views/admin/sales/order.php) |

## Hành vi checkout và dữ liệu cũ

- Tổng tạm tính cập nhật theo số lượng và mức giảm đã lưu. Máy chủ tính lại giá chính thức, combo và mã giảm giá khi khách bấm **Áp dụng và cập nhật tổng**. Đơn giá của dòng giữ nguyên số lượng dùng giá đã lưu. Đổi số lượng áp giá bán hiện hành của combo.
- Thanh toán bị khóa trên giao diện khi dữ liệu đang sửa chưa được lưu. Máy chủ đọc snapshot đã lưu trong giao dịch thanh toán. Nhập không hợp lệ hiển thị lỗi tiếng Việt và giữ dữ liệu form để khách chỉnh sửa.
- Snapshot, combo, mã giảm giá và tổng tiền cùng commit trong transaction checkout. Đơn đã thanh toán, hết hạn và đơn của người khác không nhận cập nhật thông tin người đặt. Hồ sơ tài khoản giữ nguyên khi lưu checkout.
- Migration 008 thêm bốn cột nullable trên `DON_DAT_VE`. Các đơn đã tồn tại giữ snapshot `NULL`. Chi tiết khách và Admin hiển thị thông báo thiếu snapshot, còn tên tài khoản ở Admin được gắn nhãn riêng. Migration 001–007 giữ nguyên.
- Ảnh HTTPS do trình duyệt tải trên trang checkout với `referrerpolicy="no-referrer"`. Các trang khác vẫn dùng chính sách ảnh cùng nguồn.

## Kiểm thử thực tế

| Bộ kiểm thử | Kết quả |
| --- | --- |
| Booking E2E và Full System RC | **14 nhóm PASS**. Bao gồm ảnh riêng, ảnh lỗi và ảnh mặc định, nút tăng giảm xóa, vượt giới hạn, kiểm tra liên hệ, lưu snapshot, thanh toán thiếu snapshot, từ chối sửa đơn đã thanh toán hoặc hết hạn, truy cập chéo, giá từ client, Admin và giải mã QR. |
| Giao diện Cinematic | **165 lượt màn hình PASS** ở 360, 768 và 1440 px. Kiểm riêng checkout ở 390 và 1440 px. Catalog Chrome **46 ca PASS** trên năm kích thước. |
| Auth và Catalog MySQL | **45 ca Auth** và **39 ca Catalog PASS**. |
| MySQL Integration | **58 ca PASS**, gồm constraint, transaction, tranh chấp đồng thời, PDO và seed. Checksum **9/9**, metadata và DDL khớp giữa schema canonical và migrations 001–008. |
| Nâng cấp 007 → 008 | **PASS**. Đối chiếu đủ 366 dòng mẫu qua hai bước 007 và 008, giữ snapshot cũ `NULL`, từ chối snapshot một phần và lưu đọc chính xác tên tiếng Việt. [Kịch bản nâng cấp](../tests/Integration/Database/upgrade.php) |
| PHP lint, MVC, HTTP và JavaScript | **132 file PHP**, **63 kiểm tra MVC**, **77 kiểm tra HTTP** và cú pháp JS thay đổi đều PASS. |
| Git Portable Audit | **32 kiểm tra PASS** cho file theo dõi và file mới trong worktree. |

Khi đưa VC-008 vào môi trường đã chạy migration 007, sao lưu và áp [migration 008](../database/migrations/008_booking_contact.sql) một lần trước khi chạy mã mới. Với database trống, dùng schema canonical hoặc danh sách migrations trong manifest. [Hướng dẫn cài đặt](../README.md) · [Từ điển dữ liệu](DATA_DICTIONARY.md)
