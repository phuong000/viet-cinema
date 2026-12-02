# Viet Cinema — Cinematic Edition

Redesign cục bộ trên `feature/full-system-integration`, worktree `E:\viet-cinema-final\storage\cache\full-system`, HEAD `002c18f652587fac6aa7fd1b6eac6de65051ced8`. Khi bắt đầu, worktree đã có các thay đổi bàn giao chưa commit. Ảnh và số liệu kiểm thử sử dụng các mẫu dữ liệu của bộ test chạy trong MySQL biệt lập.

## Before/After

| Màn hình | Before | After |
| --- | --- | --- |
| Trang chủ | Banner tĩnh và một nhóm phim | Backdrop lớn, phim nổi bật điều khiển bằng bàn phím, mua vé nhanh và hai dải poster 2:3 |
| Danh mục và chi tiết | Bộ lọc cơ bản, lịch chiếu nằm ở trang riêng | Tìm phim, lọc trạng thái chiếu, phân trang, lịch tại trang chi tiết, điểm và nhận xét đã lưu |
| Đặt vé | Các màn hình chức năng với bố cục riêng | Stepper chung, trạng thái ghế có ký hiệu, bộ đếm giữ ghế từ MySQL, tổng đơn phân mục, vé QR và badge trạng thái |
| Đăng nhập và đăng ký | Form đơn cột | Bố cục có ảnh điện ảnh, lỗi cạnh trường, hiện/ẩn cả hai trường mật khẩu và trạng thái gửi |
| Quản trị | Các danh sách và số liệu tổng đơn lẻ | Sidebar quản trị, KPI, biểu đồ 14 ngày, bảng giao dịch responsive, lọc danh sách, badge và dialog xác nhận xóa |

Bộ ảnh Before/After được lưu trong `storage/cache/cinematic-qa/` của worktree gốc. Bộ ảnh gồm 102 ảnh Before ở 360 × 800 và 1366 × 768 cùng 260 ảnh After ở năm kích thước. Mục **Ghế** trong sidebar mở trang chọn phòng mới và dùng lại CRUD ghế theo phòng hiện có.

## Nguồn dữ liệu và quyết định giao diện

- Trang chủ và trang phim lấy dữ liệu MySQL qua lớp MVC. Nhóm **Đang chiếu** dùng ngày khởi chiếu và ngày kết thúc theo giờ Việt Nam. Nhóm **Sắp chiếu** dùng ngày khởi chiếu trong tương lai. Phim công bố chưa có ngày vẫn xuất hiện khi duyệt toàn bộ danh mục. Điều kiện suất chiếu công khai được dùng chung với luồng hiện tại.
- Thể loại, thời lượng, phân loại độ tuổi, mô tả, giá vé, combo, mã giảm giá và đánh giá hiển thị theo trường đã có. Phim liên quan dùng thể loại chung. Khi thiếu thông tin tùy chọn, giao diện bỏ qua trường đó.
- Poster tải qua route MVC hiện có. Bản dữ liệu chưa có trường backdrop riêng nên trang phim tận dụng poster đã tải lên khi có. Ảnh rạp, bộ ảnh dự phòng poster và ảnh minh họa combo được tạo riêng cho Viet Cinema, lưu dưới `public/assets/images`. Hai trang Galaxy Play chỉ được tham khảo về bố cục và nhịp thị giác. [Galaxy Play](https://galaxyplay.vn/) · [Kho phim Galaxy Play](https://galaxyplay.vn/browse)
- Phông hệ thống Segoe UI và Arial hỗ trợ tiếng Việt. Kiểm tra tương phản các cặp màu định danh cho kết quả 18,28:1 với chữ chính trên nền, 7,88:1 với chữ phụ trên surface, 4,93:1 với chữ trên nút chính và 9,22:1 với viền focus trên surface phụ.
- Checkout trình bày combo và thanh toán trên cùng route hiện có. Dòng tổng sử dụng snapshot giá đã lưu. Mốc giữ ghế và thời gian còn lại được đọc từ MySQL. Trang xác nhận giữ nguyên cơ chế phát vé và URL QR của từng vé. Giao diện chỉ mở thanh toán mô phỏng trong môi trường dự án hiện có hỗ trợ.
- Doanh thu trên dashboard lấy tổng tiền nhận của giao dịch thành công theo ngày Việt Nam. Mục **Xem số liệu theo ngày** cung cấp giá trị từng cột dưới dạng văn bản. Bản hiện tại có xác thực thành viên và lịch sử vé, chưa có chức năng hồ sơ cá nhân.

## Kiểm thử

| Bộ kiểm thử | Kết quả |
| --- | --- |
| PHP lint | 144 file đã qua |
| JavaScript syntax | Đã qua |
| MVC | 63 ca đã qua |
| HTTP | 77 ca đã qua |
| MySQL canonical biệt lập | 58 ca đã qua, SHA-256 8/8, 15 bảng, 100 cột, 35 CHECK |
| Auth và phân quyền | 45 ca dữ liệu và 25 ca responsive đã qua |
| Apache/Chrome | 102/102, gồm kiểm tra HTTP, tài nguyên và giao diện tại 5 kích thước |
| Catalog/MySQL và Chrome | 39 ca dữ liệu và 46 ca responsive đã qua |
| E2E Full System RC | 12 nhóm đã qua. Kiểm tra UI RC gồm 165 lượt màn hình, 990 tương tác, 69 liên kết, 34 nhóm form kiểm tra CSRF và 36 lượt mở menu. Mã QR được giải mã độc lập và trùng token MySQL. |

| Viewport | After |
| --- | --- |
| 360 × 800 | 52/52 màn hình, tràn ngang toàn trang 0 px, không có lỗi console hoặc lỗi tải tài nguyên. |
| 390 × 844 | 52/52 màn hình, tràn ngang toàn trang 0 px, không có lỗi console hoặc lỗi tải tài nguyên. |
| 768 × 1024 | 52/52 màn hình, tràn ngang toàn trang 0 px, không có lỗi console hoặc lỗi tải tài nguyên. |
| 1366 × 768 | 52/52 màn hình, tràn ngang toàn trang 0 px, không có lỗi console hoặc lỗi tải tài nguyên. |
| 1920 × 1080 | 52/52 màn hình, tràn ngang toàn trang 0 px, không có lỗi console hoặc lỗi tải tài nguyên. |

Kiểm tra bằng Chrome 158 và Playwright. Số liệu responsive và log kiểm thử nằm trong thư mục QA của worktree gốc. [Cách chạy lại bộ E2E](../FINAL_E2E_TEST_REPORT.md)

## Checkpoint và phạm vi bàn giao

Manifest RC có đủ 71/71 file tại worktree, gồm 59 file của bàn giao trước. So với bản trước redesign, 46 file giữ nguyên SHA-256 và 25 file giao diện, phần đọc dữ liệu hoặc kiểm thử được cập nhật. Bản gốc có SHA-256 khớp của 25 file được lưu tại `storage/cache/cinematic-qa/checkpoint-files/`. Đối chiếu thêm xác nhận SHA-256 gốc của `database/schema.sql`, migration `007_room_status.sql`, `BookingService.php`, `BookingController.php`, `routes/booking.php` và `RELEASE_MANIFEST.txt`. Git HEAD vẫn ở baseline local của worktree.

Danh sách 58 file thay đổi và đối chiếu SHA-256 nằm trong thư mục QA của worktree gốc. [Danh sách file của bản phát hành](../RELEASE_MANIFEST.txt)

Thay đổi được bàn giao trong worktree cục bộ. Không có push, merge hay deploy.
