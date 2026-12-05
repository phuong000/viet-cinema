# Đề xuất quản trị nội dung Premium và sử dụng dữ liệu mẫu

## Giữ schema 008 trong phiên bản hiện tại

Danh mục công khai tiếp tục dùng trạng thái công bố, ngày khởi chiếu và ngày kết thúc của `PHIM`. Trailer dùng `PHIM.trailer` đã có và kiểm tra URL bằng `TrailerUrl`. Quy tắc của Admin Management Pro và VC-008 vẫn áp dụng.

`PremiumArtwork` quản lý ảnh ngang, ảnh dọc và hai ảnh Hero ưu tiên từ các tệp WebP nội bộ. `PremiumCollections` tạo bộ sưu tập theo nhãn thể loại hiện có. Hero lấy tối đa bảy phim công khai hợp lệ. Trang chủ chỉ hiển thị bộ sưu tập có phim và giữ các ưu đãi đang áp dụng được. Thay đổi thứ tự hoặc thêm ảnh trong giai đoạn này cần cập nhật mã nguồn hoặc manifest trong repo.

## Thay đổi schema đề xuất

| Nhu cầu | Đề xuất |
| --- | --- |
| Backdrop từng phim | Bổ sung `PHIM.backdrop_ref` nullable. Dùng mã tệp nội bộ được xác thực, giữ ảnh cũ làm nguồn dự phòng. |
| Phân nhóm phim Việt Nam | Dùng bảng quốc gia sản xuất và bảng liên kết phim, nếu cần hỗ trợ đồng sản xuất. |
| Banner và phim nổi bật | Bảng banner có khóa phim hoặc nội dung quảng bá, mã ảnh ngang, thứ tự, thời điểm bắt đầu/kết thúc và trạng thái. Lấy phim qua điều kiện công bố hiện có, tính thời gian hiển thị theo giờ Việt Nam. |
| Bộ sưu tập tuyển chọn | Bảng bộ sưu tập có slug duy nhất và bảng liên kết phim có thứ tự. `(collection_id, movie_id)` duy nhất. |
| Yêu thích | Bảng theo tài khoản và phim. Khóa duy nhất trên cặp này, có kiểm tra quyền sở hữu và CSRF. |
| Lịch sử chỉnh sửa | Nếu cần, ghi người thay đổi, thời điểm, nguồn và dữ liệu trước/sau sau khi thống nhất chính sách lưu trữ. |

Sau khi chủ dự án duyệt, chuẩn bị migration riêng có thử nghiệm nâng cấp và quay lui trên bản sao schema 008. Kiểm tra quyền chỉnh sửa, ràng buộc khóa ngoại, trạng thái công bố và trường hợp tài nguyên chưa có. Phiên bản này dùng manifest và schema hiện tại.

## Trình diễn với database riêng

Từ workspace chính, dùng `tests/Integration/Database/run.ps1 -Premium` với đường dẫn tới thư mục bin của MySQL 8.0.30, PHP và cổng loopback trống khác 3306. Đặt `VC_DEV_DB_PASSWORD` và `VC_DEMO_PASSWORD` ngẫu nhiên cho lần chạy. Runner tạo thư mục MySQL mới và chỉ seed `viet_cinema_premium_demo`. Lệnh báo thống kê và đợi Enter để tắt MySQL. `tests/Integration/Auth/local.cjs --premium` tự tạo toàn bộ môi trường tạm và tự đóng sau khi chạy kiểm thử.

Để xem demo tương tác trong một phiên riêng, mở PHP từ workspace chính với `DB_DSN` chỉ định đúng cổng và schema demo, `DB_USERNAME=vc_app`, mật khẩu ứng dụng đã đặt ở bước trên và cổng HTTP khác 8003. Giữ các biến cấu hình trong phiên chạy riêng.

## Quy trình nhập bổ sung vào database local sau khi được duyệt

1. Chủ dự án duyệt danh sách bản ghi mẫu được nhập và thời gian thực hiện. Mặc định đề xuất chỉ nhập phim, thể loại, ảnh và combo được chọn. Đơn giả lập, người dùng, vé, đánh giá và số liệu giao dịch tiếp tục nằm trong database demo.
2. Dùng tài khoản sao lưu chỉ có quyền đọc cần thiết. Tạo dump nhất quán bằng `mysqldump --single-transaction --routines --events --triggers`, lưu tệp ngoài thư mục web, tính SHA-256 và kiểm thử phục hồi trên MySQL riêng trước khi đổi dữ liệu local.
3. Chạy đối chiếu chỉ đọc. Lập manifest ID nguồn theo namespace demo, ánh xạ theo khóa đã xác minh và xuất danh sách trùng tên, mã, ngày hoặc quan hệ. Giữ bản ghi đang dùng, chỉ nối dữ liệu được chủ dự án chấp thuận. Đối chiếu dấu và dạng Unicode của tên phim/thể loại.
4. Thử importer riêng trên bản khôi phục. Áp dụng khóa duy nhất hiện có hoặc khóa nhập và ánh xạ manifest đã lưu. Giữ thao tác idempotent khi chạy lại. Kiểm tra tài nguyên tồn tại, mốc công chiếu và trùng lịch phòng trước khi ghi. Ghi danh sách ID vừa tạo để có thể quay lui.
5. Khi chủ dự án duyệt kết quả mô phỏng, thực hiện các thao tác DML trong transaction, đối chiếu số bản ghi trước và sau khi commit. Lỗi kiểm tra thì rollback. Nếu cần khôi phục sau commit, ưu tiên các ID import được xác minh không phát sinh quan hệ mới và giữ bản sao lưu đã thử khôi phục.

Seeder hiện tại chỉ mở trên MySQL loopback được runner xác minh, yêu cầu tên schema demo cố định và từ chối schema đã có bản ghi. Quy trình nhập vào dữ liệu hiện tại vẫn ở trạng thái đề xuất.
