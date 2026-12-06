# Sở hữu dữ liệu và hợp đồng giữa các module

**3.1C APPROVED · SQL 3.2.** Dùng tên vật lý trong [từ điển](DATA_DICTIONARY.md) và dùng đúng chiều FK, tránh tạo schema riêng ở từng nhánh. Hợp đồng dưới đây nằm trong MVC Foundation hiện có. [Kiến trúc](ARCHITECTURE.md) · [Quy trình nhóm](TEAM_WORKFLOW.md)

| Chủ sở hữu | Bảng có quyền ghi | Trách nhiệm và dữ liệu cung cấp |
| --- | --- | --- |
| **PHUONG** | `NGUOI_DUNG` | Auth, Admin, quyền, khóa tài khoản, quản lý migration/manifest và tích hợp. Projection Auth chỉ gồm `ma_nguoi_dung`, trạng thái tài khoản và quyền cần cho yêu cầu. |
| **HUY** | `PHIM`, `THE_LOAI`, `PHIM_THE_LOAI`, `DANH_GIA`, `PHONG_CHIEU`, `GHE`, `SUAT_CHIEU` | Catalog, lịch và quản lý phòng. Cung cấp `ma_suat`, `ma_phong`, `ma_phim`, giờ UTC, `gia_ve`, trạng thái; sơ đồ ghế gồm `ma_ghe`, `ma_phong`, hàng/số và loại. |
| **QUY** | `DON_DAT_VE`, `CHI_TIET_GHE`, `COMBO`, `CHI_TIET_COMBO`, `MA_GIAM_GIA`, `THANH_TOAN`, `VE_XEM_PHIM` | Snapshot, giữ ghế, quota, mô phỏng, đối soát, vé và lịch sử. Cung cấp dữ liệu đơn của suất, trạng thái ghế và bằng chứng đơn/ghế/vé cho đánh giá. |

## Hợp đồng và chiều phụ thuộc

| Bên gọi → bên cung cấp | Hợp đồng |
| --- | --- |
| HUY/QUY → PHUONG | Identity đã xác thực và quyền. Tác giả, chủ đơn và người soát lấy từ Auth. ADMIN hoặc quyền cấp rõ ràng cho quản lý/soát. Hoàn đơn chỉ ADMIN. Hash, email và QR không nằm trong projection liên module. |
| QUY → HUY | Đọc hoặc khóa suất/phòng/ghế theo `ma_suat`. Dùng cùng PDO trong đường ghi. FK ghép của chi tiết ghế dựa vào các khóa `(ma_suat, ma_phong)` và `(ma_ghe, ma_phong)`. |
| HUY → QUY | Đọc chiếm ghế hiện tại và lịch sử đơn để kiểm sửa/hủy suất, sau khi đã lấy khóa chung nếu đang ghi. Chỉ đọc thông tin cần cho nghiệp vụ, bỏ thông tin khách và thanh toán khỏi dữ liệu lịch. |
| HUY → QUY khi đánh giá | HUY xác thực người và phim, QUY kiểm chứng đơn `CONFIRMED`, ghế `SOLD`, vé hợp lệ của đơn và suất đã hết. HUY ghi `DANH_GIA`, QUY cập nhật liên kết `DON_DAT_VE.ma_danh_gia` bằng cùng PDO. Cả hai xác minh cùng khách/phim. |
| QUY → HUY ở FK đơn–đánh giá | `DON_DAT_VE.ma_danh_gia` tùy chọn để đơn có thể tạo trước lượt đánh giá. Chỉ cập nhật khi đủ bằng chứng. HUY giữ FK tác giả và phim, nên phụ thuộc đọc hai chiều ở service vẫn không tạo vòng FK trong schema. |
| Admin → HUY/QUY | Gửi lệnh nghiệp vụ tới service chủ sở hữu để kiểm quyền, transaction và trạng thái. Đường soát phải thực hiện cập nhật có điều kiện, đường hoàn kiểm chính sách ADMIN và trạng thái từng vé. |

Module chủ sở hữu ghi dữ liệu, gồm cả thao tác phát từ Administration. Service điều phối mở/commit/rollback, service phụ truyền cùng PDO và tuân [thứ tự khóa](DATABASE_CONSTRAINTS.md#quy-tắc-khóa-và-mốc-giờ). ID số truyền dưới dạng chuỗi, giá VND theo đơn vị đồng, UTC API theo ISO 8601 và giao diện đổi sang `Asia/Ho_Chi_Minh`. Hợp đồng đọc khả dụng trả ảnh chụp. Giữ ghế luôn đọc lại dưới khóa.

PHUONG giữ manifest/checksum và điều phối 3.3. HUY xác thực đệm lịch, ghế và điều kiện đánh giá. QUY kiểm deadlock/retry, quota, thanh toán và vé. Thay đổi tên, trạng thái hoặc khóa có ảnh hưởng xuyên module cập nhật từ điển, migration và test cùng phiên bản.

[Hợp đồng tích hợp Auth, Catalog và Booking · P-INT-03](integration/INTER_MODULE_CONTRACT.md)
