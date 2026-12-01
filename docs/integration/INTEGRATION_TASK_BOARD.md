# Bảng công việc tích hợp

**Baseline `bd06359`. GO nghiệm thu local 20/20. Staging được cấp quyền có kiểm soát. HOLD commit, push và merge vào `main`. NO-GO production.** Các mục P0 chặn việc bật route liên quan. [Tổng quan audit](POST_MERGE_AUDIT.md) · [Báo cáo baseline](BASELINE_TEST_REPORT.md)

## Hồ sơ INT-01 đến INT-05

| Hạng mục audit | Chủ trì tiếp nhận | Bằng chứng bàn giao |
| --- | --- | --- |
| INT-01 · Inventory và phạm vi | PHUONG | [220 đường dẫn, loại và owner](FILE_INVENTORY.md) |
| INT-02 · Chuyển đổi schema và câu SQL | HUY, QUY | [11 bảng legacy, 15 bảng canonical, 41 điểm gọi](SCHEMA_MAPPING.md) |
| INT-03 · Route, module, assets | PHUONG, HUY, QUY | [Route đích](ROUTE_MAPPING.md), [Kế hoạch module](MODULE_MIGRATION_PLAN.md) |
| INT-04 · Security, config, baseline | PHUONG | [Phát hiện bảo mật](SECURITY_REVIEW.md), [Kết quả chạy](BASELINE_TEST_REPORT.md) |
| INT-05 · Trình tự và phê duyệt | PHUONG điều phối | Task triển khai và gate bên dưới. |

## Trạng thái final staging

| Task | Trạng thái hiện tại | Bằng chứng hoặc điều kiện còn lại |
| --- | --- | --- |
| P-INT-01 · Cô lập entry point | **Đạt local** | `public/` là DocumentRoot. Root, controller/model và view legacy có guard 404 dùng chung. Ca legacy trực tiếp 19/19 và HTTP 77/77 đạt. |
| P-INT-02 · Config và PDO | **Đã chuyển bốn dependency** | Bốn model legacy dùng PDO canonical sau guard. File local giữ nguyên, đã bỏ tracking. Portable Git Audit **32/32 PASS**, kiểm đủ 255 file ứng viên. Credential lịch sử `15974e9` vẫn là **SECURITY BLOCKER** do PHUONG và HUY xác minh riêng. |
| P-INT-04 · Gate test và release | **GO local, HOLD commit/push/merge** | Đã chạy lại Database 58/58, Auth 45/45, Catalog 39/39, Chrome Catalog 46/46 và Apache 48/48 trên snapshot release. Production **NO-GO**. |
| H-INT-01, H-INT-04 · Catalog và giao diện | **Đạt phạm vi 20 yêu cầu** | CRUD phim/thể loại, poster, tìm/lọc/phân trang và view dùng MySQL đã có bằng chứng HTTP/MySQL/Chrome. |
| P-INT-03, H-INT-02/03, Q-INT-01 đến 04 | **Chờ phê duyệt nghiệp vụ** | Chốt contract phòng/suất và quyền trước giữ ghế. Lịch, đánh giá có chứng cứ, booking, ưu đãi, payment, vé và lịch sử chưa được nghiệm thu toàn luồng. |
| X-INT-01/02 | **Chờ giai đoạn sau** | Chuyển dữ liệu cần quyết định riêng. Nghiệm thu catalog đến vé, tái kiểm security/TLS và retire legacy sau khi các module được duyệt. |

[Báo cáo final staging](FINAL_STAGING_REPORT.md) · [Ma trận và cổng phát hành](REQUIREMENT_RELEASE_REPORT.md) · [Nghiệm thu chức năng](../REQUIREMENT_COMPLIANCE_REPORT.md)

## Backlog triển khai

| Task | Mức | Chủ trì và review | Phụ thuộc | Bằng chứng và kết quả bàn giao |
| --- | --- | --- | --- | --- |
| P-INT-01 · Cô lập entry point | P0 | PHUONG · HUY, QUY review | — | A-01/S-01. `index.php:4–17` và `.htaccess`. Kiểm cấu hình dev/staging `public/` duy nhất, chặn root API, docs/SQL, config, storage và UI legacy. Chạy HTTP/Apache và xác nhận không có consumer còn truy cập đường ghi cũ. |
| P-INT-02 · Loại cấu hình bị track | P0 | PHUONG · HUY review | P-INT-01 | A-02/S-02/S-08. `config/database.php:6–33` và bốn model import. Bỏ runtime dependency, thống nhất env, review lịch sử ở kênh hạn chế, bỏ tracking theo PR, Git portable PASS trên fresh clone. |
| P-INT-03 · Chốt contract đội | P0 | PHUONG · HUY, QUY ký | — | A-06/A-07/A-10. `docs/MODULE_DEPENDENCIES.md`, `docs/DATABASE_CONSTRAINTS.md`, `docs/AUTH_MODULE_CONTRACT.md`. Chốt route map, scope dữ liệu, ownership, DTO, error/CSRF, PDO/timezone và lock contract. Kiểm quyền theo role/chủ. |
| P-INT-04 · Gate test và release | P1 | PHUONG · HUY, QUY review | P-INT-01/02/03 | A-09/T-01/T-02. CI 87 PHP hiện có theo tracked, Node syntax, Auth, UI, DB checksums và security routes. Kiểm TLS ở staging, topology proxy/session/throttle, không dùng DB phát triển. |
| H-INT-01 · Catalog | P1 | HUY · PHUONG review | P-INT-03 | `models/Movie.php:18–116`, `models/Category.php:18–84`, D-M01/02. MVC repositories/services, projection public, ADMIN quản lý và trạng thái publish/archive. Unit + HTTP + MySQL fixtures cho M:N. |
| H-INT-02 · Phòng, ghế, suất | P0 | HUY · QUY review | P-INT-03, H-INT-01 | `models/Cinema.php:15–173`, D-M03–05. Quyền admin, timezone/đệm 15 phút, chung lock phòng, projection/snapshot. Test 2 session với QUY cho tranh chấp lịch và giữ. |
| H-INT-03 · Review đã xác minh | P0 | HUY · QUY và PHUONG review | H-INT-01/02, Q-INT-03 | `controllers/CinemaController.php:139–171`, D-M06. Một review mỗi người/phim, đúng vé/giờ/phim/chủ. QUY cập nhật link đơn cùng transaction và kiểm rollback/duplicate. |
| H-INT-04 · View catalog | P1 | HUY · PHUONG review | H-INT-01/02 | `app/Views/movies/` và `app/Views/partials/movie-card.php`. Routes hiển thị ID thật, source từ DTO, UTC/giờ địa phương và escape. Cập nhật seed-backed browser fixture, giữ regression responsive. |
| Q-INT-01 · Combo và mã giảm | P1 | QUY · HUY review | P-INT-03 | `models/Cinema.php:202–254`, D-M07/08. Chuyển sở hữu, ADMIN + CSRF, kiểm VND, expiry và quota. Không liệt kê mã public. |
| Q-INT-02 · Giữ/nhả và lịch sử | P0 | QUY · HUY review | P-INT-03, H-INT-02 contract khóa, Q-INT-01 | `models/Booking.php:17–211`, D-M09–11. Tính snapshot/TTL từ nguồn server, kiểm chủ, giữ/nhả nguyên tử, release history, quota. Test concurrent, retry và bắt buộc đúng room. |
| Q-INT-03 · Thanh toán, vé, hoàn và soát | P0 | QUY · PHUONG và HUY review | Q-INT-02 | `models/Booking.php:196–234`, D-M13/14. Attempts, INTERNAL/MOCK, replay, đúng tiền, đối soát, cấp vé, owner QR, double scan và race scan/refund. |
| Q-INT-04 · UI đặt vé | P1 | QUY · PHUONG review | H-INT-04, Q-INT-02/03 | `VietCinema/pages/*` và stylesheet. Chuyển các bước vào view MVC, server là nguồn giá/trạng thái, responsive/keyboard và kiểm checkout thất bại/phiên hết hạn. |
| X-INT-01 · Quyết định dữ liệu | P0 nếu có nhập | PHUONG · HUY và QUY phê duyệt | P-INT-03 | `database.sql:2–48` và D-M01–14. Nếu cần chuyển, phê duyệt nguồn, múi giờ, trạng thái theo mốc, identity và chứng từ, dry-run riêng và đối soát kết quả. Không sửa schema hoặc chạm DB phát triển trong test. |
| X-INT-02 · Nghiệm thu và dọn legacy | P0 | PHUONG · cả nhóm ký | P-INT-04, H-INT-03/04, Q-INT-04, X-INT-01 nếu áp dụng | A-01–A-10. Chạy từ catalog đến vé và review trên test instance. Legacy route không phục vụ. Sau cutover và xác nhận consumer, triage file rồi mới có PR retire riêng. |

H-INT-02 có thể bàn giao hợp đồng khóa phòng và API read trước. QUY dùng interface đó để phát triển giữ chỗ/song song. HUY và QUY ký kiểm write xuyên module trước bật lịch tương tác với booking. Không cần H-INT-02 hoàn tất UI trước Q-INT-02.

## Cổng nghiệm thu

1. **Nền.** `public/` là DocumentRoot duy nhất. Git portable đạt. Config/runtime/credential không bị track, cache/session/log nằm ngoài public. Baseline test chạy lại theo commit. Không dùng instance `3306` cho test.
2. **Catalog và lịch.** Route đọc chỉ trả projection, ghi quản trị ADMIN + CSRF. M:N, lịch có đệm, lịch sử và phòng/ghế nhất quán dưới lock. Đủ fixture để QUY đọc và khóa.
3. **Booking và review.** Hai account fixture chứng minh kiểm owner, concurrency ghế/quota và snapshot. Mock chỉ dev/test. Xác nhận tiền, replay, vé, soát/refund và review theo thứ tự lock, rollback khi lỗi. Kiểm role hạ/tài khoản khóa, request thiếu token và lỗi không rò thông tin.
4. **Cutover.** Chạy E2E backend + browser với dữ liệu test, chưa có thay đổi DDL ngoài phê duyệt. Chủ dự án duyệt danh sách route, việc chuyển dữ liệu (nếu có), phương án quay lui, TLS thử thật và PR retire. [Chi tiết kiểm thử](BASELINE_TEST_REPORT.md)

## Danh sách theo người

- **PHUONG** mở P-INT-01/02, chủ trì P-INT-03/04, duyệt policy Auth/Admin, kiểm Git và điều phối X-INT-01/02.
- **HUY** chạy H-INT-01 đến H-INT-04, bàn giao catalog/lịch/ghế, chủ trì đánh giá và review khả dụng/lock với QUY.
- **QUY** chạy Q-INT-01 đến Q-INT-04, chuyển combo/mã về Booking, bàn giao quy trình giữ/nhả, thanh toán, vé, hoàn, soát và dữ liệu chứng minh đã xem.
