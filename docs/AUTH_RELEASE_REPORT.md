# Release staging Auth P-01 đến P-04

**GO cho commit trên nhánh `PHUONG`.** HEAD và base là `a189b938a2a05edf673f050530e2e6f8832af09b`. Ref cục bộ `origin/PHUONG` và nhánh `PHUONG` trên remote đều trỏ tới commit này tại thời điểm kiểm tra. URL fetch và push của `origin` là `https://github.com/phuong000/viet-cinema.git`. Git index trống trước khi staging.

## Phạm vi release

| Hạng mục | Nội dung |
| --- | --- |
| P-01 | User model, role và repository PDO trên bảng `NGUOI_DUNG`. |
| P-02 | Đăng ký CUSTOMER, xác thực dữ liệu, CSRF và xử lý email trùng. |
| P-03 | Đăng nhập, đăng xuất, giới hạn lần thử, vòng đời session và cookie. |
| P-04 | Kiểm quyền quản trị phía server, điều hướng theo tài khoản và hợp đồng identity cho HUY và QUY. |

Release gồm **37 file** với 20 file sửa và 17 file mới. Trong đó có 26 file source, 5 file test và 6 file tài liệu gồm cả manifest và báo cáo này. Toàn bộ 35 file trước khi staging khớp danh sách trong báo cáo nghiệm thu. SHA-256 của 31 file source và test khớp từng byte với bản sao hồi quy cuối. 26 file source cũng khớp bản app chạy suite HTTP/MySQL. Bốn tài liệu ban đầu được đối chiếu với phạm vi và hợp đồng Auth. Hai bản sao nghiệm thu chỉ lưu source và test thuộc các bộ chạy tương ứng. [Manifest release](AUTH_RELEASE_FILES.txt) · [Báo cáo nghiệm thu](AUTH_IMPLEMENTATION_REPORT.md) · [Hợp đồng Auth](AUTH_MODULE_CONTRACT.md)

Trong index, schema, sáu migration, manifest checksum và seed đều khớp base. Đối chiếu SHA-256 của schema và sáu migration đạt 7/7. Trong lượt staging, Git ghi nhận một dòng trống mới ở đầu `database/schema.sql` trong worktree. Dòng này nằm ngoài index và làm thay đổi checksum của bản làm việc.

Thay đổi truy vấn của ứng dụng chỉ đọc hoặc ghi `NGUOI_DUNG`. Phần tích hợp của HUY và QUY là hợp đồng identity và quyền trong tài liệu. Routes, controllers, models, services và views của Movies và Booking khớp base. [Sở hữu dữ liệu và nghiệp vụ](MODULE_DEPENDENCIES.md)

## Kiểm tra Git index

| Kiểm tra | Kết quả |
| --- | --- |
| `git diff --cached --stat` | PASS · 37 file trong manifest. |
| `git diff --cached --check` | PASS · Không có lỗi whitespace. |
| `git diff --cached --name-status` | PASS · 17 `A`, 20 `M`. Tập đường dẫn khớp manifest. |
| Đối chiếu blob | PASS · Đọc cả 37 blob từ index bằng `git cat-file blob :<path>` và kiểm nội dung khớp worktree theo quy tắc chuẩn hóa của Git. Blob của 31 file source và test khớp bản sao nghiệm thu theo cùng quy tắc. |
| Quét nội dung blob | PASS · Rà soát khóa riêng, token dịch vụ, credential trong URL, header và cấu hình, mật khẩu gán trực tiếp, hash xác thực và dấu hiệu dump hoặc dữ liệu runtime. Không phát hiện credential thực. Hash bcrypt công khai trong `AuthService` dùng cho nhánh email vắng mặt. Giá trị mẫu cố định trong bài hồi quy chỉ dùng làm dữ liệu test. Bộ Auth tạo credential giả khi chạy. |

45 JSON bằng chứng giao diện cũ dưới `docs/evidence/acceptance/final/` vẫn ở ngoài index. Các bản sao nghiệm thu, runtime MySQL, data directory, dump, session, log, cache và credential đều ở ngoài manifest và index.

## Kết quả nghiệm thu và giới hạn

| Bộ kiểm tra | Kết quả nghiệm thu |
| --- | --- |
| Auth HTTP và MySQL 8.0.30 | **45/45 PASS** |
| Database Integration | **58/58 PASS** |
| MVC regression | **221 PASS** |
| Apache | **48/48 PASS** |
| Responsive nền | **45/45 PASS** |
| Responsive Auth | **25/25 PASS** |
| TLS end-to-end | **NOT RUN** |

Kết quả được dẫn từ báo cáo nghiệm thu. Lượt staging đối chiếu phiên bản và kiểm tra Git index. Fixture HTTPS của hồi quy đã kiểm thuộc tính `Secure` trên cookie. [Chi tiết môi trường và cách chạy lại](AUTH_IMPLEMENTATION_REPORT.md)

Bộ đếm đăng nhập lưu file có khóa trong `storage/cache/auth-throttle/` trên máy chủ PHP. Trong 15 phút, ngưỡng là 5 lần sai cho mỗi cặp IP/email và 30 lần sai cho mỗi IP. Các tiến trình dùng chung thư mục thấy cùng bộ đếm. Mỗi máy có lưu trữ riêng sẽ đếm riêng. IP lấy từ `REMOTE_ADDR`. Qua reverse proxy, giá trị này có thể là IP của proxy và cộng dồn nhiều người dùng. Triển khai nhiều máy cần bộ đếm dùng chung. Triển khai sau proxy cần cấu hình nguồn IP tin cậy.

## Lệnh commit và push

Chạy từ `E:\viet-cinema` trên nhánh `PHUONG` khi chủ dự án quyết định commit.

```powershell
git commit -m "feat(auth): release P-01 through P-04"
git push origin PHUONG
```
