# Viet Cinema · v1.0.0-rc.1

## Baseline và phạm vi

Ngày thực hiện 01/12/2026. Sau `git fetch origin`, `origin/main` là `002c18f`, `origin/integration/team-v1` là `f9115c5`, `origin/HUY` là `460dd23`, `origin/QUY` là `40c52ee`, và `origin/PHUONG` là `c17e853`. Nhánh `feature/full-system-integration` được tạo từ `origin/main` trong worktree `E:\viet-cinema-final\storage\cache\full-system`. Branch `integration/viet-cinema-deployment` trong workspace chính có thay đổi chưa commit. Worktree mới lấy lại phần triển khai Cinema/Booking đang có để kiểm tra, sửa lỗi và hoàn thiện. Checkpoint cũ vẫn ở workspace ban đầu.

Mọi chức năng web đi qua `public/index.php`, Router, PDO factory, Authentication, Authorization và middleware CSRF hiện có. Bản RC bảo toàn 59 file của bàn giao trước và kế thừa kết quả kiểm thử nền.

## Migration và trạng thái phòng

Migration 007 thêm `PHONG_CHIEU.trang_thai` với `ACTIVE`, `INACTIVE` và `MAINTENANCE`. Các phòng có trước migration mặc định `ACTIVE`. Schema có 15 bảng, 100 cột và 35 CHECK. SHA-256 của schema RC là `daf37a04aaaf113577b9376d02cf66c62f21d1cdb7b878264dd8e9b211ec264d`. Snapshot trước RC dùng checksum `e70dddaf3a712b46aa0c27d4565974cd1d6fed28a770e9c0835411a28e962e2c`.

Trạng thái khác `ACTIVE` chặn tạo suất, chuyển suất vào phòng, lưu suất ở trạng thái mở bán và giữ ghế mới. Trạng thái phòng và các thao tác này dùng cùng khóa row của phòng. Lịch, đơn đã xác nhận, vé và thanh toán được bảo toàn. Hold còn hạn có thể checkout và thanh toán. Khi bật lại phòng, suất tương lai còn `OPEN` xuất hiện lại. Quản trị viên vẫn có thể chủ động đóng bán các suất.

Diễn tập trên port 33642 dựng 001–006, nạp 366 hàng, áp riêng 007 và đối chiếu toàn bộ giá trị trước/sau. Schema dựng mới và schema đã nâng cấp trùng nhau khi so metadata và cấu trúc bảng. Đây là cơ sở đề xuất áp dụng 007 cho database phát triển trong một lần nâng cấp được lên lịch.

## Thay đổi

- **HUY**. Quản lý phòng, ghế, loại ghế và suất chiếu. Khóa phòng khi đổi lịch, quản lý ghế hoặc giữ ghế. Lịch dùng giờ Việt Nam ở giao diện, UTC trong MySQL và chừa 15 phút giữa các suất cùng phòng. Bảo vệ lịch và ghế đã dùng trong đơn; từ chối sơ đồ trùng và kích thước làm mất vị trí đã tạo. Đánh giá dựa trên đơn xác nhận, vé hợp lệ, chủ đơn và thời điểm suất kết thúc. Mỗi người đánh giá một lần trên mỗi phim.
- **QUY**. Bộ chọn phim, ngày và suất dẫn tới sơ đồ ghế từ MySQL. Ghế giữ tối đa 10 phút, giới hạn thêm bởi giờ chiếu. Thao tác giữ ghế tuần tự theo phòng và được bảo vệ bằng unique key `khoa_ghe`. Đơn hết hạn được giải phóng khi mua lại ghế hoặc khi chạy tác vụ CLI. Người mua hoặc ADMIN có thể hủy giữ ghế.
- **Bán hàng**. Combo và giảm giá có CRUD, tìm kiếm và bảo vệ tham chiếu. Giảm giá cố định hoặc phần trăm tính trên tiền ghế, làm tròn VND và chặn ở giá trị tiền ghế. Có giới hạn lượt theo đơn đã xác nhận và đơn đang giữ chưa hết hạn. Ứng dụng lấy giá từ MySQL, lưu snapshot khi giữ ghế và cập nhật checkout. Khoản tiền trình từ trình duyệt chỉ dùng để phát hiện màn hình đã cũ.
- **Thanh toán và vé**. Thanh toán mô phỏng chạy trên `local/test`. Giữ ghế và thanh toán có kiểm tra phát lại. Gửi lại cùng phiên bản thanh toán thất bại giữ nguyên một giao dịch, còn khách có thể mở lại checkout để thực hiện lần thử mới. Xác nhận đơn, ghi thành công, bán ghế và phát hành một vé mỗi ghế trong cùng transaction. QR được tạo tại máy chủ và chứa token của vé trong MySQL. ADMIN có thể tìm bằng nội dung quét và đánh dấu sử dụng một lần.
- **Admin**. Tích hợp sidebar và màu của QUY vào layout MVC duy nhất. Thay mẫu bằng dữ liệu MySQL trên dashboard, đơn, combo, mã giảm giá, thanh toán, vé và doanh thu. Quản lý phim, thể loại và quyền người dùng dùng logic MVC hiện hữu. `/admin/demo` là trang xem trước công khai đã có từ baseline. Các màn hình dữ liệu và thao tác ADMIN đi qua middleware.
- **Thiết lập**. Composer khóa thư viện QR. Launcher `-Dev` seed lịch theo thời gian hiện tại, còn suite database giữ mốc cố định để chạy lặp lại.
- **Form sửa**. Kiểm thử RC phát hiện biến nội bộ của bộ render trùng khóa `values` mà controller truyền. Sửa bộ render để form phim, phòng, ghế, suất, combo và mã giảm giá điền đúng dữ liệu đã lưu.
- **Responsive**. Giới hạn cột của tóm tắt đơn và thu vùng checkbox ẩn để ghế ở hàng khác không chặn thao tác. Ghế vẫn chọn được bằng nhãn bấm và phím Space.

## Đối chiếu giao diện HUY và QUY

| Nguồn đối chiếu | MVC hiện hành | Mức tích hợp |
|---|---|---|
| HUY `models/Cinema.php`, `controllers/CinemaController.php` tại `460dd23` | `Exhibition`, `ExhibitionEditor`, `ExhibitionController`, view phòng/ghế/suất và chi tiết phim | Giữ luồng quản lý phòng, ghế, lịch và đánh giá. Bổ sung trạng thái phòng, khóa và quyền sở hữu vé trên schema canonical. |
| QUY `admin-playout-start.php`, `admin-layout-end.php`, `admin.css` tại `40c52ee` | `app/Views/layouts/admin.php`, `public/assets/css/admin.css` | Sidebar, tông tối và điểm nhấn đỏ chuyển vào layout MVC. Menu dùng route thật và cùng lớp phân quyền. |
| QUY `views/admin/dashboard.php`, `bookings.php` | `app/Views/admin/index.php`, `app/Views/admin/sales/activity.php`, `order.php` | Thẻ số liệu, đơn gần đây, tìm kiếm, chi tiết và trạng thái đọc từ giao dịch MySQL. |
| QUY `views/admin/combos.php`, `discounts.php` | `app/Views/admin/sales/catalog.php`, `catalog-form.php` | Giữ thao tác thêm, tìm, sửa và xóa. Danh sách dạng thẻ thích ứng màn hình nhỏ, các form dùng CSRF. |
| QUY `views/admin/movies.php` | `app/Views/admin/movies/index.php`, `form.php` | Dùng layout QUY và giữ quản lý phim canonical, gồm poster, tìm kiếm, lọc thể loại, sửa và xóa. |
| QUY `chon-suat.php`, `chon-ghe.php`, `chon-combo.php`, `ket-qua.php` | `movies/showtimes.php`, `booking/seats.php`, `checkout.php`, `order.php`, `booking.css` | Chọn ngày và phim, sơ đồ theo hàng và chú giải, tổng đơn và kết quả vé chuyển sang MVC. Giá, trạng thái và QR lấy từ nghiệp vụ thật. |

Đối chiếu theo luồng sử dụng, thành phần chính và route. Các mẫu QUY dùng bảng, icon và dữ liệu minh họa. RC dùng thẻ, nội dung MySQL và layout dùng chung trên mobile, tablet và desktop.

## Phần còn mở

- `SECURITY BLOCKER OPEN` cho credential lịch sử ở commit `15974e9`. Chưa có bằng chứng thu hồi hoặc xác nhận phạm vi. Xác minh local tiếp tục trong instance biệt lập. Phê duyệt phát hành cần xử lý blocker này.
- Kiểm tra vé dùng mã vé hoặc nội dung QR được quét bằng thiết bị ngoài và dán vào trang quản trị. Doanh thu phản ánh giao dịch mô phỏng. Thanh toán thực và một quy trình hoàn tiền mới nằm ngoài yêu cầu mô phỏng đợt này.

## Đề xuất commit và Pull Request

1. `feat(exhibition): integrate rooms, seats and showtimes`
2. `feat(booking): reserve seats, price orders and issue mock-paid tickets`
3. `feat(admin): connect sales catalog, transactions and ticket check-in`
4. `test(integration): verify the full cinema flow with isolated MySQL`
5. `docs: deliver Viet Cinema setup and acceptance evidence`

Commit bổ sung đề xuất: `feat(exhibition): gate showtime sales on persisted room status`.

PR đề xuất **Viet Cinema v1.0.0-rc.1** từ `feature/full-system-integration` vào `main`. Phần mô tả nêu migration 007 áp một lần trên schema 006, kết quả bảo toàn dữ liệu và các ca tranh chấp HTTP. Đính kèm ma trận, báo cáo E2E và manifest. Đặt gate phát hành ở trạng thái chờ xử lý credential `15974e9`. Mã nguồn và đề xuất PR nằm trong worktree local.

[Thiết lập Laragon](README.md) · [Kiểm thử](FINAL_E2E_TEST_REPORT.md) · [Ma trận](FUNCTIONAL_COMPLIANCE_MATRIX.md) · [Danh sách file](RELEASE_MANIFEST.txt)
