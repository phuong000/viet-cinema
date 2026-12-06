# Kế hoạch chuyển module về PHP MVC

**Chuyển từng luồng qua namespace `App\`, một PDO theo transaction và một schema MySQL.** PR chuyển đầu tiên đóng các lỗi cấu hình/entry point. PR cuối xác minh browser đi từ phim đến vé trên dữ liệu test. Kế hoạch bảo toàn Auth P-01 đến P-04, MVC Foundation và Database Foundation, đồng thời tách migration dữ liệu thành quyết định riêng. [Task board](INTEGRATION_TASK_BOARD.md)

## Hợp đồng dùng chung

| ID, mức, chủ trì | Bằng chứng | Cách tích hợp và chấp nhận |
| --- | --- | --- |
| M-01 · P0 · PHUONG | `public/index.php:7–12`, `app/Core/Application.php:10–33` và root `index.php:4–17` | Một DocumentRoot `public/`. Core route và Auth boot như đã nghiệm thu. Gắn middleware cho từng thao tác, public read là projection, private read giữ cache policy. Chặn entry point legacy ở cấu hình web ngay trong PR nền. |
| M-02 · P0 · PHUONG | `app/Core/Database.php:8–22` và `tests/Integration/Database/run.php:86–89` | Kết nối lười qua env canonical. Với đường ghi cần concurrency, thiết lập UTC và READ COMMITTED trước transaction. Repository nhận cùng PDO khi service điều phối, không kết nối lại bên trong. Chốt cách dùng test connection, timeout và retry mà vẫn giữ Auth đã nghiệm thu. |
| M-03 · P0 · PHUONG, HUY, QUY | `app/Core/Request.php:18–35`, `app/Core/Router.php:42–73` và `app/Middleware/VerifyCsrf.php:12–21` | Thống nhất ID chuỗi, ISO-8601 UTC, VND nguyên, body form + CSRF và mã lỗi. JSON chỉ thêm khi có client, có schema và phạm vi quyền rõ. Giữ route literal ưu tiên và không tạo router phụ. |
| M-04 · P1 · PHUONG, HUY, QUY | `app/Views/layouts/main.php`, `app/Views/layouts/admin.php`, `public/assets/css/app.css`, `VietCinema/assets/css/style.css:6–34,103–115` | Dùng header/footer/layout chuẩn. Chuyển styling phần booking sang asset theo module, scope dưới wrapper, dùng biến màu/button/form chung; xem lại allowlist phục vụ CSS/JS. Bỏ các trùng lặp CSS global/asset path trong view đích, kiểm bàn phím và 5 viewport. |

Controller nhận request từ Router, bất biến và authorization nghiệp vụ ở service. Repository làm truy vấn có bind với projection theo tác vụ, không tự phơi toàn hàng DB. `SessionAccess::currentUserId()` cung cấp actor. Đọc công khai chạy được mà không cần đăng nhập. Mỗi service ghi xác minh identity và điều kiện state cần thiết dưới khóa. [Hợp đồng Auth](../AUTH_MODULE_CONTRACT.md) · [Sở hữu dữ liệu](../MODULE_DEPENDENCIES.md)

## PHUONG · nền và điều phối

1. **P0 · Entry point và cấu hình.** Đối chiếu `index.php:4–17`, `config/database.php:6–33` và gate Git bị lỗi. Chốt local/staging DocumentRoot, môi trường tài khoản DB quyền tối thiểu và biến cấu hình. Thống nhất với HUY cách bỏ call site kết nối cũ và ngừng tracking file trong PR riêng, có hướng dẫn local config mẫu và kiểm lịch sử credential. Hai thay đổi có thể đi theo hai PR nhỏ với legacy đã được cô lập.
2. **P0 · Quyền và hợp đồng.** Giữ `routes/auth.php`, `app/Services/Auth/SessionAccess.php` và P-01 đến P-04. Duyệt ma trận route, status, token và policy log. Module admin chỉ gọi service của owner. Cùng nhóm ký hợp đồng shared lock, actor/ownership và read projection.
3. **P1 · Hồi quy và runtime.** Gắn CI lint mọi PHP tracked, Git audit portable, các suite unit/HTTP và MySQL Auth. Bảo vệ ranh giới database test. Điều phối test cắt chuyển, TLS và topology session/throttle. [Báo cáo baseline](BASELINE_TEST_REPORT.md)

## HUY · catalog, phòng, ghế, suất và review

| Bước | Mức, chủ trì | Từ và đến | Điều kiện nhận |
| --- | --- | --- | --- |
| H-1 | P1 · HUY | `controllers/MovieController.php`, `controllers/CategoryController.php`, `models/Movie.php` và `models/Category.php` → `app/Controllers/Movies/`, `app/Models/Movies/` và `app/Services/Movies/`. `routes/movies.php:8–10` và `app/Views/movies/` là điểm gắn. | Catalog read có pagination/filter, chọn projection, nguồn PHIM/THE_LOAI/PHIM_THE_LOAI. Admin ghi film + tập category trong transaction, dùng publish/archive. Thay fixture sample bằng seed test và kiểm 404 thực. |
| H-2 | P0 · HUY, QUY | `controllers/CinemaController.php:17–127` và `models/Cinema.php:15–173` → repository phòng/ghế/suất và service lịch. | Chốt API nội bộ đọc suất/sơ đồ và khóa phòng cho Booking. Soát đệm đúng 15 phút, đổi phòng khóa theo ID và trạng thái DRAFT/OPEN/CLOSED/CANCELLED. Chấp nhận tạo lịch/sửa/hủy qua kiểm hold & lịch sử của QUY. |
| H-3 | P0 · HUY, QUY | `controllers/CinemaController.php:129–171` và `models/Cinema.php:175–200` → review service và view/controller Movies. | GET chỉ projection công khai. POST nhận actor Auth, nội dung/điểm và tham chiếu đơn, đối chiếu đúng chủ/phim và vé. Không chọn đơn chỉ vì ID hợp lệ. HUY insert DANH_GIA, QUY link DON_DAT_VE trong một transaction và cùng PDO, rollback cả hai khi có lỗi. |
| H-4 | P1 · HUY | `app/Views/movies/index.php`, `app/Views/movies/show.php`, `app/Views/movies/showtimes.php`, `app/Views/partials/movie-card.php` → view theo dữ liệu đã map. | Link film/suất ID thật, ngày UTC → giờ địa phương, trạng thái/giá, empty state có ý nghĩa và escape media/review. Test keyboard/responsive và route không lệch contract Auth/Booking. |

## QUY · đặt, ưu đãi, thanh toán và vé

| Bước | Mức, chủ trì | Từ và đến | Điều kiện nhận |
| --- | --- | --- | --- |
| Q-1 | P1 · QUY | `controllers/CinemaController.php:174–253`, `models/Cinema.php:202–254` → admin Booking và repository `COMBO/MA_GIAM_GIA`. | QUY là owner duy nhất có quyền ghi. Tạo projection combo đang bán và xác minh mã theo ngữ cảnh báo giá/giữ. Admin sửa trạng thái/giá/quota không cập nhật snapshot cũ. |
| Q-2 | P0 · QUY, HUY | `controllers/BookingController.php:14–84` và `models/Booking.php:15–211` → `app/Controllers/Booking/`, `app/Services/Booking/`, `app/Models/Booking/`. | ID actor từ Auth, giữ đúng một suất, khóa theo hợp đồng, TTL/cutoff chuẩn, hold/hủy/hết hạn không xóa lịch sử, quota và snapshot tiền nguyên. Sau lock kiểm SHOW OPEN, room/seat FKs và cạnh tranh. GET snapshot và HUY sửa lịch dùng projection read của QUY. |
| Q-3 | P0 · QUY, PHUONG | `models/Booking.php:196–232` → module payment/ticket trong Booking. | Tách attempt khỏi mã đơn, dev/test MOCK và INTERNAL cho 0 đồng. Replay/late/review/refund đúng state. Chuyển đơn và ghế, cấp vé trong cùng transaction. Owner-only QR, admin soát/refund với update có điều kiện. |
| Q-4 | P1 · QUY, PHUONG | `VietCinema/pages/chon-suat.php` → giới thiệu/lịch từ `/showtimes` và entry `/booking`. `VietCinema/pages/chon-ghe.php` → view ghế. `VietCinema/pages/chon-combo.php` → upsell/checkout. `VietCinema/pages/ket-qua.php` → view đơn/vé. | Dùng `app/Views/booking/`, layout hiện có và JS frontend chỉ cho tương tác. Hiển thị giá theo DB, hết hạn theo mốc server và thông báo đồng thời. QR thật chỉ ở trang riêng tư theo quyền. Không dùng link tới file `.php` để giả lập hoàn tất. |

## Ranh giới viết giữa HUY và QUY

- **Lịch và chiếm chỗ.** HUY ghi `PHONG_CHIEU/GHE/SUAT_CHIEU`. QUY đọc hình học phòng/suất từ HUY và ghi `DON_DAT_VE/CHI_TIET_GHE`. HUY lấy snapshot hoặc lịch sử cần thiết từ QUY, không nhận PII, payment hoặc QR. Với chỉnh lịch/giữ, cả hai khóa phòng trước suất. Cùng một PDO ở mọi read/write liên module trong transaction. Bằng chứng lệch lock hiện tại ở `models/Cinema.php:114–170` và `models/Booking.php:17–55`. **P0**.
- **Mã, combo và ticket.** Đưa thao tác được đặt trong Cinema vào service Booking. QUY sở hữu combo, mã và quota. HUY không suy giá hoặc tạo payment/ticket. PHUONG gắn quản trị/quyền, service QUY xử lý nghiệp vụ. Bằng chứng `models/Cinema.php:202–254` và D-06/D-07. **P0**.
- **Đánh giá đã xem.** HUY ghi review. QUY kiểm các dòng đơn/ghế/vé theo thứ tự lock và gắn ID review. HUY và QUY cùng xác minh actor/phim và dựa vào Auth PHUONG. Bằng chứng `models/Cinema.php:187–200` và hợp đồng D-08. **P0**.
- **Thứ tự lock.** Phòng → suất → tài khoản cần kiểm → mã → combo → đơn → chi tiết ghế/combo → thanh toán → vé → đánh giá, cùng nhóm khóa theo PK. Lấy một thời điểm UTC từ DB sau lock cho quyết định. Rollback toàn bộ khi lỗi, giới hạn retry tối đa 3 tổng, xác minh kết quả đã commit theo định danh khi kết quả không rõ. [Ràng buộc DB](../DATABASE_CONSTRAINTS.md)

## Chốt phiên bản và ngừng phục vụ legacy

1. Chốt bảng route, dữ liệu sở hữu và quyết định chuyển dữ liệu. Tạo PR nhỏ theo owner, review chéo đường transaction và PHUONG review ranh giới HTTP/Auth. So sánh manifest checksum mỗi PR có SQL.
2. Trước tích hợp end-to-end, chạy DB/Auth trên instance mới, ghi bằng chứng test theo commit. Chạy MVC và Git portable trên clone sạch, bảo đảm route legacy/private bị chặn trong cấu hình thực tế và không có credential theo dõi.
3. Chạy dry-run cho dữ liệu legacy nếu đã duyệt. Chốt đối soát, thử lại và kế hoạch backup/khôi phục biệt lập. DB phát triển đang có không bị thay bởi fixture hay quy trình thử.
4. Chuyển traffic chỉ tới route canonical sau duyệt. Giữ khả năng quay về bản canonical ổn định và gỡ/tắt module mới ở cấu hình phát hành nếu gate thất bại. Phương án quay lui không bật lại API root và không hạ schema. Nếu module đã ghi đơn, dùng đối soát thay vì xóa dữ liệu.
5. Duyệt retire legacy sau khi route inventory không còn consumer cần file cũ, tất cả gate P0/P1 của luồng đạt, người sở hữu ký và có tag/revision để truy xuất. Xóa file trong PR dọn riêng sau cutover, kiểm dependency bằng Git grep và lặp lại test. [Task board và tiêu chí nghiệm thu](INTEGRATION_TASK_BOARD.md)
