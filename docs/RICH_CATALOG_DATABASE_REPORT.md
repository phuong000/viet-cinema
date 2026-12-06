# Viet Cinema Rich Catalog

Dữ liệu hư cấu được cài trên schema biệt lập `viet_cinema_rich_demo`.

## Phân bố phim

| Thể loại chính | Đang chiếu | Sắp chiếu | Đã kết thúc | Tổng |
| --- | ---: | ---: | ---: | ---: |
| Hành động | 10 | 4 | 6 | 20 |
| Phiêu lưu | 10 | 4 | 6 | 20 |
| Kinh dị | 10 | 4 | 6 | 20 |
| Tình cảm | 10 | 4 | 6 | 20 |
| Hài hước | 10 | 4 | 6 | 20 |
| Hoạt hình | 10 | 4 | 6 | 20 |
| Khoa học viễn tưởng | 10 | 4 | 6 | 20 |
| Tâm lý | 10 | 4 | 6 | 20 |
| Giật gân | 10 | 4 | 6 | 20 |
| Gia đình | 10 | 4 | 6 | 20 |
| Tội phạm | 10 | 4 | 6 | 20 |
| Thần thoại và kỳ ảo | 10 | 4 | 6 | 20 |
| **Tổng** | **120** | **48** | **72** | **240** |

Mỗi phim có một thể loại chính, tên và mô tả riêng, đạo diễn và diễn viên hư cấu, độ tuổi, thời lượng và hai mốc công chiếu. Toàn bộ phim demo được công khai bằng trạng thái `PUBLISHED`. Phim hết thời gian công chiếu vẫn xuất hiện trong danh mục đã kết thúc. Không gắn trailer demo vì chưa có video được xác minh và cấp quyền sử dụng. [Dữ liệu phim](../database/seeds/rich/content.json)

## Lịch, giao dịch và đánh giá

- Lượt nghiệm thu ngày 03/12/2026 theo `Asia/Ho_Chi_Minh` tạo 624 suất tương lai và 168 suất quá khứ. Thuật toán xếp lịch theo bốn khung giờ trong cửa sổ 14 ngày, chỉ tạo suất tương lai còn hợp lệ tại thời điểm chạy. Lịch yêu cầu tối thiểu 20 phút chuẩn bị giữa hai suất cùng phòng. Suất dùng 2D hoặc 3D và ghế dùng STANDARD hoặc VIP.
- 120 phim đang chiếu và 48 phim sắp chiếu đều có suất trong khoảng thời gian công chiếu. Suất của phim sắp chiếu bắt đầu vào hoặc sau ngày công chiếu. Luồng hiện có cho phép đặt trước một suất hợp lệ trong tương lai. 72 phim đã kết thúc chỉ có suất quá khứ và không thể tạo lượt giữ ghế mới.
- 200 khách và một quản trị viên demo dùng email `example.test`. Mật khẩu do người cài đặt chọn hoặc cung cấp qua biến môi trường. Mỗi mật khẩu lưu bằng hash riêng. PHP preview Rich dùng cookie và thư mục phiên khác với bản đang dùng.
- 1.500 đơn gồm 1.450 xác nhận, 20 đang giữ ghế khi vừa nạp, 15 hết hạn, 10 đã hủy và 5 hoàn tiền. Mỗi đơn có snapshot VC-008. Thanh toán đều mô phỏng. Seeder kiểm tổng tiền, số ghế, tài khoản và quan hệ thanh toán.
- Tất cả 1.200 đánh giá dùng cùng hàm nghiệp vụ với khách hàng. Kiểm tra chủ đơn, ghế bán, vé hợp lệ, thời điểm kết thúc chiếu và một đánh giá mỗi cặp khách/phim. Điểm từ 1 đến 5 sao lần lượt có 75, 75, 151, 374 và 525 lượt. Top phim đếm vé hợp lệ trong 30 ngày qua từ schema demo, theo quy tắc Premium hiện có.

## Tài nguyên hình ảnh

240 poster 320 × 480 và 240 backdrop 640 × 360, mỗi tệp có SHA-256 riêng. Trong đó có 18 cặp tạo từ các cảnh ImageGen mới, 2 cặp lấy từ artwork ImageGen gốc của đợt Premium trước, và 220 cặp minh họa bằng trình dựng riêng của dự án. Có 20 biến thể Hero 1280 × 720 và 20 ảnh combo. 18 Hero mới được cắt từ hai contact sheet và phóng theo tỷ lệ, nên chi tiết gốc phụ thuộc độ phân giải mỗi ô. Bản Hero dùng ảnh ngang, còn poster dùng bố cục dọc hoặc crop giữ tỷ lệ. Định dạng WebP, tải trễ trên carousel và `srcset` cho Hero có cỡ tương ứng. 520 tệp ảnh dùng cho web có tổng khoảng 6,28 MiB trên đĩa. Website tải ảnh cần hiển thị theo từng màn hình.

Tất cả ảnh được tạo riêng cho dữ liệu hư cấu Viet Cinema. Bộ dựng ảnh dùng font Plus Jakarta Sans có giấy phép OFL trong repo. Các contact sheet được tạo bằng ImageGen tích hợp và lưu dưới dạng WebP. [Manifest nguồn và checksum](../database/seeds/rich/artwork.json) · [Prompt ImageGen](../database/seeds/rich/sources/prompts.json) · [Thư mục ảnh WebP](../public/assets/images/rich/) · [Giấy phép font](../public/assets/fonts/OFL-Plus-Jakarta-Sans.txt)

## Cài đặt cho thành viên

Chạy từ workspace chính, dùng PHP 8.1 với PDO MySQL và MySQL Community 8.0.30. Chọn các cổng loopback đang trống. Mật khẩu demo nhập qua prompt bảo mật. `VC_DEMO_PASSWORD` và `VC_DEV_DB_PASSWORD` cũng có thể được cấp riêng cho tiến trình tích hợp.

```powershell
$vcMysql = 'C:/duong-dan/mysql-8.0.30/bin'
$vcPhp = 'C:/duong-dan/php/php.exe'

./setup.ps1 -Profile Rich -Action DryRun -Php $vcPhp
./setup.ps1 -Profile Rich -Action Check -Php $vcPhp
./setup.ps1 -Profile Rich -Action Install -MySqlBin $vcMysql -Php $vcPhp -MySqlPort 33630 -WebPort 8004

./setup.ps1 -Profile Demo -Action Install -MySqlBin $vcMysql -Php $vcPhp -MySqlPort 33631
./setup.ps1 -Action AuditCurrent -Php $vcPhp
```

`DryRun` báo số lượng trước khi kết nối. `Check` xác thực 10 checksum schema/migration, phim và tài nguyên local. `Install` tạo instance MySQL riêng, xác minh PID, cổng và data directory, sau đó nạp dữ liệu trong một transaction. Lần gọi lại seeder trên cùng schema trả `already_installed` và giữ nguyên số bản ghi. Schema có dữ liệu một phần hoặc bộ dữ liệu khác sẽ bị từ chối. `-WebPort 8004` mở preview từ workspace chính tại `http://127.0.0.1:8004`. Nhấn Enter ở phiên cài đặt để tắt tiến trình demo. Admin demo là `rich-admin@example.test`, khách mẫu từ `rich-guest-001@example.test` đến `rich-guest-200@example.test`. Kết quả dry-run · Kết quả kiểm tra trước khi nạp

Kết quả nghiệm thu bản v1.0.0 nằm trong [báo cáo phát hành](FINAL_RELEASE_REPORT.md).
