# Hợp đồng Auth, Catalog và Booking

**P-INT-03 · Baseline `bd06359`.** Hợp đồng này cụ thể hóa kiến trúc đã duyệt cho các PR tiếp theo. Các projection và thao tác nghiệp vụ bên dưới mô tả giao diện đích. Core Assignment Requirements đi qua cổng phê duyệt trước khi đăng ký route ghi. [Auth hiện hành](../AUTH_MODULE_CONTRACT.md) · [Sở hữu module](../MODULE_DEPENDENCIES.md) · [Ràng buộc database](../DATABASE_CONSTRAINTS.md) · [Route Mapping](ROUTE_MAPPING.md)

## Quy tắc chung

- `public/index.php` là entry point, Auth kiểm identity qua `SessionAccess`, repository dùng PDO từ `App\Core\Database::connection()`. Service nhận PDO đang dùng nếu tham gia transaction của module khác.
- ID MySQL `BIGINT UNSIGNED` truyền dưới dạng chuỗi chữ số dương trong path, DTO và PHP. Kiểm định dạng và miền giá trị trước khi bind. Tránh cast ID sang số nguyên PHP hoặc JavaScript. Ngày nghiệp vụ là `YYYY-MM-DD`, thời điểm API là ISO 8601 UTC. UI hiển thị theo `Asia/Ho_Chi_Minh`. Giá và tổng là số nguyên VND, xuất chuỗi thập phân khi cần giữ chính xác.
- Tham số như ID, mã, lựa chọn, số lượng và filter đến từ client. Actor, role, giá, trạng thái, tổng tiền, quota, quyền sở hữu và kết quả thanh toán lấy từ server. Projection sử dụng danh sách trường rõ ràng. Credential, hash và QR được giới hạn ở đúng luồng nghiệp vụ.

## Auth · PHUONG

| Hợp đồng | Giá trị và trách nhiệm |
| --- | --- |
| Identity | `SessionAccess::currentUser()` trả `User { id, role, locked }` cho phiên hợp lệ và tài khoản hoạt động. `currentUserId()` trả ID chuỗi hoặc `null`. Dữ liệu body và query không cấp identity hay role. |
| Role và trạng thái | `ADMIN` và `CUSTOMER` đọc lại từ `NGUOI_DUNG`. `bi_khoa=1` thu hồi phiên và chặn yêu cầu. Guest, phiên hết hạn hoặc không hợp lệ trả 401. Tài khoản khóa và thiếu quyền trả 403 theo contract hiện hành. |
| Đường ghi | `Application` chạy `VerifyCsrf` trước middleware route. HTML form gửi `_token` trong body. Tác vụ quản trị dùng `RequireAccess::admin()`. Tác vụ cá nhân dùng `RequireAccess::login()` rồi kiểm quyền trên đối tượng. Token thiếu hoặc sai trả 403, kể cả trước khi kiểm role. |
| Biên giới | PHUONG giữ login, đăng ký, logout, chính sách phiên, quản lý người dùng và middleware. Module khác chỉ nhận projection. Lỗi hạ tầng trả thông điệp chung và log kỹ thuật đã lọc. |

## Catalog · HUY

| Projection và khóa đọc | Trường công khai tối thiểu và điều kiện |
| --- | --- |
| Movie theo `id`, danh sách theo filter | `id`, `title`, `description`, `durationMinutes`, `releaseDate`, `endDate`, `ageLimit`, `director`, `posterUrl`, `categories`. Mapping từ `PHIM` và `PHIM_THE_LOAI`. Public chỉ thấy `PUBLISHED`. “Đang chiếu” áp dụng khoảng ngày địa phương. Detail trả 404 nếu sai ID, không tìm thấy hoặc không công khai. |
| Category theo `id` và danh sách | `{ id, name }` từ `THE_LOAI`. M:N đi qua `PHIM_THE_LOAI`. Tìm theo thể loại dùng `EXISTS` hoặc projection tương đương để mỗi phim xuất hiện một lần. Truy vấn tìm kiếm và khoảng ngày có bind, sort dùng allowlist. |
| Showtime theo `id` hoặc phim/ngày | `{ id, movieId, roomId, startsAt, endsAt, format, priceVnd, status }`. Public lấy theo chính sách lịch và visibility của phim. Booking chỉ tạo hold cho `OPEN` và trước giờ bắt đầu. |
| Room và Seat theo suất | Room `{ id, name, rows, seatsPerRow }`. Seat `{ id, roomId, row, number, type }`. Suy ra room từ suất, kiểm tất cả ghế trong cùng phòng. Public nhận sơ đồ gắn với suất, không nhận dữ liệu khách/đơn. |
| Bảo toàn Catalog | Publish cần ít nhất một thể loại. Phòng mở bán cần ghế. Lịch khóa phòng trước khi kiểm đệm 15 phút và lịch sử hold/đơn đã xác nhận. Cập nhật hoặc xóa phải tôn trọng quan hệ và dữ liệu lịch sử. |

## Booking · QUY

| Hợp đồng | Kết quả và điều kiện |
| --- | --- |
| Khả dụng ghế `(showtimeId, seatId)` | Snapshot theo thời điểm UTC server, gồm ID ghế và trạng thái `AVAILABLE`, `HELD` hoặc `SOLD` cho suất đang mở. `HELD` chỉ chiếm khi đơn còn hạn, `SOLD` chiếm cho suất. Snapshot không giữ chỗ. Khi ghi, khóa và kiểm lại, nhả hold hết hạn liên quan trong cùng transaction. |
| Quyền sở hữu | `DON_DAT_VE.ma_nguoi_dung` bằng ID từ Auth server. Lookup mã/ID công khai và quyền sở hữu là hai bước. Đọc đơn/vé người khác trả 404. Khi ghi, kiểm chủ dưới khóa. Quản trị, soát và hoàn có tuyến ADMIN riêng. Trang đơn/vé riêng tư dùng `private, no-store`. |
| Hold và trạng thái | Hold dùng `min(now UTC + 10 phút, gio_bat_dau)`. `HELD` chuyển `CONFIRMED`, `EXPIRED` hoặc `CANCELLED`. `CONFIRMED` sang `REFUNDED` khi đủ điều kiện. Ghế tương ứng `HELD`, `SOLD` hoặc `RELEASED`. Giữ lịch sử các dòng đã nhả. |
| Giá, thanh toán và vé | Tính giảm giá trên subtotal vé, làm tròn half-up đến đồng, rồi cộng combo. Quota tính `CONFIRMED` và `HELD` còn hạn dưới khóa mã. Payment dùng `PENDING/FAILED/SUCCESS/REVIEW_REQUIRED/REFUNDED`; `MOCK` chỉ dev/test, `INTERNAL` dành cho 0 đồng. Chấp nhận cùng transaction với đơn, ghế và vé `ISSUED`. Kết quả lặp đọc lại attempt đã có. Vé chỉ chuyển `USED` khi soát đúng và `VOID` khi hoàn hợp lệ. |
| Bằng chứng đánh giá | HUY kiểm cùng người/phim. QUY cung cấp bằng chứng đơn `CONFIRMED`, ghế `SOLD`, vé `ISSUED/USED` và suất đã kết thúc. HUY ghi `DANH_GIA`, QUY cập nhật `DON_DAT_VE.ma_danh_gia` bằng cùng PDO và transaction. |

## Transaction và quyền ghi

1. Service của owner bắt đầu, commit hoặc rollback; repository tham gia bằng cùng PDO. Dùng UTC và `READ COMMITTED` cho các đường ghi đồng thời. Sau khi lấy khóa liên quan, lấy một mốc UTC từ DB để đọc lại điều kiện và thực hiện mọi ghi liên quan. Rollback đầy đủ khi lỗi. Retry tối đa ba lần tổng cộng cho deadlock hoặc lock timeout đã rollback. Nếu chưa rõ kết quả commit, đọc theo định danh bền vững trước khi thử lại.
2. Thứ tự khóa là **phòng → suất → tài khoản cần kiểm → mã → combo → đơn → chi tiết ghế/combo → thanh toán → vé → đánh giá**. Các dòng cùng nhóm khóa theo PK tăng dần. Bỏ qua nhóm không dùng. HUY và QUY dùng cùng khóa phòng cho lịch và hold.
3. Mỗi module chỉ ghi bảng thuộc quyền sở hữu. Admin gọi service owner. Dữ liệu giữa module là projection hoặc bằng chứng trong transaction, có scope. Xem lại quyền cột/bảng trên instance test trước khi đề nghị mở quyền ghi ở dev.

| Owner | Bảng được ghi theo hợp đồng |
| --- | --- |
| PHUONG | `NGUOI_DUNG`. Điều phối Auth, ADMIN, schema và approval thay đổi quyền. |
| HUY | `PHIM`, `THE_LOAI`, `PHIM_THE_LOAI`, `DANH_GIA`, `PHONG_CHIEU`, `GHE`, `SUAT_CHIEU`. |
| QUY | `DON_DAT_VE`, `CHI_TIET_GHE`, `CHI_TIET_COMBO`, `COMBO`, `MA_GIAM_GIA`, `THANH_TOAN`, `VE_XEM_PHIM`. |

## Xác nhận và kiểm hồi quy

Foundation và Auth được kiểm hồi quy ở cổng kiến trúc. Projection và thao tác Catalog/Booking được kiểm khi triển khai trên schema canonical ở instance riêng. Quyền ADMIN, CSRF và kiểm chủ đơn có ca từ chối. Các thay đổi lịch, hold và thanh toán cần test hai kết nối. PHUONG, HUY và QUY dùng hợp đồng này khi review. Chủ dự án duyệt cổng trước khi mở route ghi. [Task board](INTEGRATION_TASK_BOARD.md)
