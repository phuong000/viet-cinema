# Database Release Staging 3.5

**Kết luận GO cho commit Database Foundation.** Nhánh `feature/database-foundation` tại `548763073b1d8e1ab886e42e3096abc0edb56e69`. Remote `origin` có URL fetch và push `https://github.com/phuong000/viet-cinema.git`. Đích PR là `develop`. Ref cục bộ `develop` và ref theo dõi `origin/develop` cùng trỏ tới base tại thời điểm kiểm tra.

## Phạm vi staged

**32 file staged**, gồm 30 file mới và 2 file sửa. Tổng dung lượng **358361 byte**, tính theo nội dung chưa nén của các blob trong Git index và gồm cả báo cáo này. [Manifest đường dẫn](DATABASE_RELEASE_FILES.txt)

| Nhóm | Đường dẫn |
| --- | --- |
| Schema SQL | `database/schema.sql` |
| Migration | `database/migrations/001_auth.sql`, `database/migrations/002_catalog.sql`, `database/migrations/003_exhibition.sql`, `database/migrations/004_booking_catalog.sql`, `database/migrations/005_booking.sql`, `database/migrations/006_payment_ticket.sql` |
| Manifest | `database/manifest.json`, `docs/DATABASE_RELEASE_FILES.txt` |
| Seed source | `database/seeds/demo.php` |
| Database launcher | `tests/Integration/Database/run.ps1` |
| Test source | `tests/Integration/Database/concurrency.php`, `tests/Integration/Database/constraints.php`, `tests/Integration/Database/protocols.php`, `tests/Integration/Database/run.php`, `tests/Integration/Database/suite.php`, `tests/Integration/Database/worker.php` |
| Tài liệu triển khai và thiết kế | `docs/DATABASE_CONSTRAINTS.md`, `docs/DATABASE_DECISION_MATRIX.md`, `docs/DATABASE_DESIGN_REPORT.md`, `docs/DATABASE_IMPLEMENTATION_REPORT.md`, `docs/DATABASE_REVIEW.md`, `docs/DATA_DICTIONARY.md`, `docs/ERD_RECONCILIATION.md`, `docs/MODULE_DEPENDENCIES.md` |
| README và setup | `database/README.md`, `database/seeds/README.md`, `docs/DATABASE_SETUP_GUIDE.md` |
| ERD baseline | `docs/erd/viet-cinema-erd-baseline.jpg` |
| Báo cáo và bằng chứng tóm tắt | `docs/DATABASE_RUNTIME_REPORT.md`, `docs/DATABASE_TEST_REPORT.md`, `docs/DATABASE_RELEASE_REPORT.md` |

## File loại khỏi staging

| Nhóm | Đường dẫn hoặc mẫu |
| --- | --- |
| Bằng chứng giao diện ngoài phạm vi | 45 JSON tại `docs/evidence/acceptance/final/`. Mỗi thư mục `1366x768`, `1920x1080`, `360x800`, `390x844`, `768x1024` có `admin-demo.json`, `booking.json`, `error.json`, `home.json`, `login.json`, `movie.json`, `movies.json`, `register.json`, `showtimes.json`. |
| Cache, file tạm và file sinh tự động | `storage/cache/acceptance/`, `storage/cache/release-clone-fixture/`, `storage/cache/sessions/`, `storage/cache/build-release-report.cjs`, `storage/cache/release-audit.cjs`, `storage/cache/release-audit.json`, `storage/cache/release-baseline192.json`, `storage/cache/release-portable-check.txt`, `storage/cache/release-staging-audit.json`, `storage/cache/staging-audit.cjs`, `storage/cache/staging-preflight.json`, các bản sao và công cụ kiểm tạm ngoài repo. |
| Runtime và log | `%TEMP%/mysql-test-*/` gồm `data/`, `mysql.log`, metadata MySQL, file đồng bộ worker và PID hoặc file khởi tạo tạm nếu có. `storage/logs/application.log`, `storage/logs/http-fixture.log`, `storage/logs/http-server.log`, `storage/logs/unit-test.log`. Binary MySQL thuộc bản cài cục bộ. |
| File nhạy cảm | `.env`, cấu hình cục bộ chứa credential, credential runtime, dump có dữ liệu cá nhân và log nhạy cảm nằm ngoài danh sách cho phép. |

Dữ liệu, log, cache và bằng chứng gốc được giữ trên máy.

## Kết quả kiểm Git index

| Kiểm tra | Kết quả |
| --- | --- |
| `git diff --cached --stat` | PASS. 32 file trong phạm vi Database Foundation. |
| `git diff --cached --check` | PASS. Không có lỗi whitespace. |
| `git diff --cached --name-status` | PASS. 30 `A`, 2 `M` là `database/README.md` và `docs/DATABASE_REVIEW.md`. Tập đường dẫn khớp manifest. |
| Quét secret trên staged blobs | PASS. Đọc từng blob bằng `git cat-file blob :<path>` và rà soát mẫu private key, token nhà cung cấp, JWT, thông tin xác thực trong URL và header, mật khẩu gán trực tiếp, hash mật khẩu, credential MySQL và tiêu đề dump. 0 phát hiện theo bộ mẫu đã dùng. Ảnh ERD được kiểm nội dung và metadata JFIF/ICC. Tài khoản mẫu dùng `example.test`, mật khẩu được cấp hoặc sinh lúc chạy. |
| Manifest và SQL | PASS. SHA-256 7/7 trên blob staged. Sáu migration đúng thứ tự `001`–`006`. Sau khi bỏ chú thích, 15 câu `CREATE TABLE` trong snapshot trùng tuần tự với migration. Đếm được 15 bảng, 99 cột, 15 PK, 19 FK, 13 UK, 34 CHECK và 15 index thường. |
| Phạm vi và công việc nhóm | PASS. Không có thay đổi staged ngoài manifest. Worktree của các file trong manifest khớp blob staged. HUY và QUY giữ nguyên nhánh và file ngoài phạm vi staging. |

## Trạng thái nghiệm thu

| Hạng mục | Trạng thái |
| --- | --- |
| D-01 đến D-09 | **APPROVED** |
| MySQL runtime 8.0.30 | **PASS** theo nghiệm thu. Log nghiệm thu có mốc `Shutdown complete`. Không thấy cổng 33630 hoặc 33636 lắng nghe khi kiểm staging. |
| Database integration | **58 PASS** theo nghiệm thu. Seed phủ 15 bảng. Concurrency, rollback và deadlock retry PASS. |
| MVC regression | **209 PASS** theo nghiệm thu. |
| Application Service | **NOT RUN** |
| Kiểm tra bổ sung ở 3.5 | **PASS**. Lint 7 file PHP và parse launcher PowerShell. Kiểm `run.php` với PDO giả lập cho snapshot, sáu migration, từ chối SHA-256 sai trước khi gửi DDL, chuẩn hóa đường dẫn, từ chối PID sai và FK checks bị tắt. Hai bản metadata đã lưu khớp nhau và qua validation của runner. |

Bản sao hồi quy cũ có `run.php` và launcher từ trước lượt MySQL đã nghiệm thu. Kết quả 58 và 209 được dẫn từ báo cáo nghiệm thu. Lượt staging dùng PDO giả lập và metadata đã lưu cho kiểm tra bổ sung, giữ instance MySQL ở trạng thái tắt. [Báo cáo runtime](DATABASE_RUNTIME_REPORT.md) · [Báo cáo kiểm thử](DATABASE_TEST_REPORT.md)

## Lệnh chủ dự án thực hiện

Chạy từ `E:\viet-cinema` trên nhánh `feature/database-foundation`. Sau khi push, mở PR từ `feature/database-foundation` vào `develop`.

```powershell
git commit -m "feat(database): add MySQL database foundation"
git push --set-upstream origin feature/database-foundation
```
