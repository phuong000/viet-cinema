# Viet Cinema v1.0.0 — Báo cáo phát hành

Ngày 05/12/2026, giờ Việt Nam. **PAYMENT ACCEPTED · CODE FREEZE.**

## Quyết định cho push

**GO kỹ thuật. NO-GO cho thao tác push và công bố cho đến khi chủ dự án phê duyệt.** Bản bàn giao được chuẩn bị dưới dạng một commit và tag annotated cục bộ. Mọi thay đổi nghiệp vụ trong release đến từ RC đã nghiệm thu.

## Git và nguồn phát hành

| Ref | SHA tại lúc kiểm tra |
| --- | --- |
| HEAD workspace · `integration/viet-cinema-deployment` | `7bbaeb4c338a7ee7a21f5cfeb17af1174d50d8b6` |
| Remote HEAD · `origin/main` | `43e2da762b666083d358349ff47038eb33f7d60d` |
| `origin/PHUONG` | `a27868883445cafedad53d20f22f95aa51565e0a` |
| `origin/HUY` | `460dd23124cd7bdb8ba9e73cedf19f9cb01a6a89` |
| `origin/QUY` | `dcff8cc592122aac9a876ad66a800fdf14360ba1` |
| `origin/develop` | `a189b938a2a05edf673f050530e2e6f8832af09b` |
| `origin/integration/team-v1` | `f9115c52b1b0d6d3a1914a702e70a7bcceb4ffa3` |

Remote là `phuong000/viet-cinema`. Fetch cập nhật `main` và `QUY`. PR #7 làm `origin/main` tiến tới commit mới có cùng cây mã với `origin/PHUONG`. `origin/PHUONG` là tổ tiên của `origin/main`. HEAD triển khai cũ phân kỳ với remote main.

Commit `release: Viet Cinema v1.0.0` được tạo trong clone độc lập trên `release/v1.0.0`, với cha trực tiếp là `43e2da7`. Cả `main` và `PHUONG` có thể fast-forward từ các SHA đã kiểm tra. Chỉ một commit mới nằm ngoài lịch sử của `origin/main`. Các nhánh thành viên, `develop`, `integration/team-v1` và workspace gốc giữ nguyên lịch sử. Phạm vi release gồm 883 đường dẫn thay đổi và 992 tệp trong cây cuối. Xem [danh sách từng tệp chuẩn bị commit](FINAL_RELEASE_FILES.txt) và chạy `git rev-parse v1.0.0^{commit}` để lấy SHA phát hành.

## Đối chiếu RC và kiểm tra bảo mật

- Gói `viet-cinema-v1.0.0-rc.1.zip` có **1.074 tệp**, **49.850.643 byte**. Kiểm tra ZIP và SHA-256 đạt. Mọi tệp trong RC khớp từng byte với workspace ở đầu phiên.
- SHA-256 của RC là `2620a54b7e815777d80951de6fefba5fdad981b045ffdf8845a5786033e4798a`.
- Bản phát hành giữ nguyên mã ứng dụng, route, Composer lockfile, cài đặt, schema, migration, seed và tài nguyên chạy. Thay đổi sau RC gồm tài liệu, chú thích cấu hình mẫu và bốn tệp kiểm thử trình duyệt. Các bài test dùng đường dẫn ảnh Rich hiện hành, chờ CSS và trang vé sẵn sàng, và kiểm tra mở menu Admin bằng bàn phím.
- Giữ riêng 90 tệp RC gồm báo cáo vận hành, ảnh và JSON bằng chứng, ảnh tham chiếu thiết kế và hai điểm vào áp dụng dữ liệu một lần. Chúng vẫn có trong ứng viên RC cục bộ. Bản phát hành giữ manifest nguồn ảnh và ba giấy phép font, giống từng byte với RC.
- Kiểm tra staged diff và cây commit bao gồm đường dẫn bị cấm, định dạng dump, mẫu khóa/token, URL có credential, đường dẫn máy riêng, giá trị nhạy cảm đủ dài trong cấu hình cục bộ, số tài khoản riêng và SHA-256 của tệp cấu hình/QR/backup. Kết quả **0 phát hiện** trong nội dung chuẩn bị push. Phân phối Git loại `.env`, hồ sơ và QR ngân hàng, hồ sơ thanh toán thật, backup, dữ liệu khách, log/session, ZIP tạm và phụ thuộc cục bộ.
- Bốn tệp nhập gốc gồm hai bản logo SVG và hai giấy phép OFL có khoảng trắng cuối dòng. So sánh từng byte xác nhận chúng giữ nguyên. `git diff --check` đạt ngoài bốn tệp đó.
- Hồ sơ trước đây ghi gate credential lịch sử ở `15974e9` đã đóng. Commit đó đã nằm trong lịch sử remote main và PHUONG. Đợt phát hành kiểm tra cây chuẩn bị push và commit mới.

## Team Deployment và kiểm thử

Clone độc lập được cài với PHP 8.1.10, Composer 2.4.1, MySQL Community 8.0.30, Node.js 24.21.0 và Chrome 158.0.8127.108 trên Windows. `composer install` từ lockfile cài `endroid/qr-code 5.1.0`, `bacon/bacon-qr-code v3.1.1` và `dasprid/enum 1.0.7`. Composer xác thực lockfile và yêu cầu nền tảng. Composer validate có lưu ý về trường license của chính dự án. Tệp giấy phép bên thứ ba và metadata khóa phụ thuộc được giữ nguyên.

| Kiểm tra | Kết quả |
| --- | --- |
| MVC và lint | 63 ca MVC, 77 ca HTTP, 165 tệp PHP và 24 tệp JavaScript đạt kiểm tra cú pháp |
| Tính di động | Bản trích xuất trên ổ khác, trong thư mục có dấu cách, cài lại Composer từ lockfile và dựng schema 009 thành công |
| Cài sạch schema 009 | 10/10 SHA-256. SQL canonical và chuỗi 001–009 khớp 15 bảng, 113 cột, 20 FK, 15 UNIQUE, 37 CHECK |
| Database suite | 58 ca đạt, gồm PDO, seed, ràng buộc, transaction và cạnh tranh đồng thời |
| UpgradeCheck | 006 → 007 → 008 → 009 bảo toàn dữ liệu demo. 366 dòng ban đầu khớp qua 15 bảng ở bước 007. Các trường đối soát lịch sử ở bước 009 giữ `NULL` |
| Cài và chạy Rich | 240 phim, 480 poster/backdrop, 816 suất ở lần thử, 20 combo, 201 tài khoản demo. `setup.ps1 -Action Install -WebPort` tạo MySQL loopback mới rồi khởi động PHP preview |
| Chạy lại seed | Cùng schema Rich trả `already_installed` với số dòng 15 bảng giữ nguyên. Suite Demo từ chối import lại và giữ dữ liệu cũ |
| Chrome Rich | Trang chủ, ảnh phân phối, tìm phim, lịch 14 ngày, chọn suất, combo, đăng nhập Admin demo, quyền khách, lịch sử và CSV đạt |
| Auth và catalog MySQL | 45 ca Auth, 25 ca responsive Auth và 39 ca catalog MySQL/HTTP đạt |
| Chrome catalog | 71 ca đạt ở 360, 390, 768, 1024, 1366, 1440 và 1920 px, gồm bản xem nhanh mobile, nhãn thể loại dài và vòng đời poster |
| Chrome hồi quy đặt vé và Admin | 22 nhóm đạt, gồm 165 màn hình, 1.347 control, 108 liên kết, 33 biểu mẫu và 36 lượt điều hướng menu Admin |
| Chrome thanh toán 009 | 6 nhóm đạt với QR và biên nhận giả. Bao gồm ghi nhận chuyển khoản, tiền mặt, bảy kích thước màn hình, đối soát, xác nhận đồng thời, vé, lịch sử và doanh thu |

Bộ cài hỏi mật khẩu demo, tạo credential MySQL riêng và cấu hình PHP từ môi trường tiến trình. Admin demo dùng `rich-admin@example.test`. Quy trình `setup.ps1 -WebPort` kiêm khởi động dự án. PHP built-in server là đường khởi động được kiểm thử. VirtualHost Apache Laragon được hướng dẫn theo `public/`. Các bài ghi dữ liệu chạy trên database demo mới. Database chính và cấu hình của website vận hành giữ nguyên trong đợt phát hành.

Chẩn đoán catalog cho thấy lần đo tràn ngang trước đó đọc trang thiếu CSS. Bộ kiểm thử đã được đồng bộ với điều hướng và trạng thái tải, đồng thời đi qua hộp xem nhanh trên màn hình nhỏ theo giao diện hiện hành. Lượt audit giao diện đầu tiên hết thời gian khi thao tác menu Admin. Lượt chạy sau xác nhận mở menu bằng bàn phím và đi tới đủ các mục.

## Tài liệu và giới hạn

- [README](../README.md) · [Cài đặt Windows và Laragon](SETUP.md) · [Cài đặt database](DATABASE_SETUP_GUIDE.md)
- [Hướng dẫn khách hàng và đặt vé](CUSTOMER_GUIDE.md) · [Hướng dẫn Admin và phân quyền](ADMIN_GUIDE.md) · [Thanh toán QR và tiền mặt](PAYMENT_GUIDE.md)
- [Kiến trúc PHP MVC](ARCHITECTURE.md) · [ERD VC-009](erd/schema-009.md) · [Từ điển dữ liệu](DATA_DICTIONARY.md)
- [Changelog](../CHANGELOG.md) · [Nội dung GitHub Release v1.0.0](RELEASE_NOTES_v1.0.0.md)

Admin xác nhận chuyển khoản bằng đối soát thủ công. Phiên bản này chưa tích hợp webhook ngân hàng. Cài mới để `VC_PAYMENT_MODE=disabled`. Rich preview dùng thanh toán mô phỏng. Mỗi lần chạy lại `Install` mở instance mới và giữ data directory trước trên đĩa. Phần kiểm thử phát hành này dùng PHP built-in server.

## Lệnh sau khi được phê duyệt

Tại workspace chính, fetch lại và xác thực cả hai refs vẫn là các SHA trong bảng, tag GitHub còn trống và tag local trỏ về commit release đã kiểm tra. Nếu một ref đổi, đánh giá lại phạm vi và fast-forward trước khi tiếp tục. Dùng publish nguyên tử cho hai nhánh và tag để cùng thành công hoặc cùng bị GitHub từ chối.

```powershell
git fetch origin
git ls-remote --symref origin HEAD refs/heads/main refs/heads/PHUONG refs/tags/v1.0.0
git merge-base --is-ancestor origin/main release/v1.0.0
git merge-base --is-ancestor origin/PHUONG release/v1.0.0
git rev-parse 'v1.0.0^{commit}'
git push --atomic origin refs/heads/release/v1.0.0:refs/heads/main refs/heads/release/v1.0.0:refs/heads/PHUONG refs/tags/v1.0.0
```

Sau khi GitHub xác minh tag, mở GitHub Releases, chọn tag `v1.0.0` và tiêu đề **Viet Cinema v1.0.0**, dùng release notes trong repo. Bộ bàn giao cục bộ gồm ZIP nguồn final và tệp `.sha256` đi kèm. ZIP được sinh từ tag để đối chiếu với cây commit và lưu trong cache.
