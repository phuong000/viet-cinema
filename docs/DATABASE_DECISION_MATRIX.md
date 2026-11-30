# Quyết định database Viet Cinema

**3.1C · 28/11/2026 · 9/9 quyết định APPROVED.** Chủ dự án phê duyệt các quy tắc dưới đây. Phạm vi 15 bảng nghiệp vụ, 89 cột ERD giữ nguyên tên và 10 cột bổ sung có căn cứ. [Disposition từng cột](ERD_RECONCILIATION.md#disposition-chốt-31c) · [Từ điển cuối](DATA_DICTIONARY.md)

| Mã | Vấn đề | Quyết định được áp dụng | Cột hoặc bảng bị ảnh hưởng | Trạng thái |
| --- | --- | --- | --- | --- |
| D-01 | ERD và khóa | Giữ tên 15 bảng và 89 cột ERD v1.0, PK ghép chi tiết ghế, PK mã vé, UK QR và mã đặt, FK vé–đơn và FK đơn–đánh giá nullable. Chủ dự án xác nhận ba đích FK chưa rõ trên ảnh. | Tất cả bảng. 24 cột đề xuất cũ bị REJECT riêng; 9 cột đề xuất được dùng, thêm `VE_XEM_PHIM.ma_ghe` theo D-08. | APPROVED |
| D-02 | Runtime | MySQL 8.0.30, InnoDB, utf8mb4, PDO prepared statements với PHP 8.1.10. FK số đồng nhất. Mốc UTC, hiển thị Asia/Ho_Chi_Minh. VND DECIMAL, kiểm lại runtime trước production. | Tất cả bảng và cấu hình phiên kết nối. | APPROVED |
| D-03 | Người dùng và quyền | ADMIN/CUSTOMER, UK email chuẩn hóa, hash PHP, chặn tài khoản khóa. Auth kiểm quyền thao tác quản lý/soát, hạn chế xóa cứng lịch sử. | `NGUOI_DUNG`, FK lịch sử. | APPROVED |
| D-04 | Phòng và lịch | Một địa điểm. UK vị trí ghế, kiểm giờ kết thúc > bắt đầu. Khóa phòng trước kiểm giao lịch và đệm 15 phút. Bảo vệ lịch có đơn. | `PHONG_CHIEU`, `GHE`, `SUAT_CHIEU`. | APPROVED |
| D-05 | Giữ ghế | TTL server 10 phút, cập nhật và nhả dưới khóa; FK ghép kiểm đơn/suất/phòng/ghế và UK cột sinh nullable chống chiếm trùng. Retry deadlock có giới hạn. | `DON_DAT_VE.giu_den`, `CHI_TIET_GHE.ma_phong`/`trang_thai`/`khoa_ghe` và khóa đích. | APPROVED |
| D-06 | Giá và ưu đãi | Snapshot giá VND trong hai cột `gia`. Một mã giảm trên subtotal vé, fixed hoặc percent, half-up, trần tại subtotal vé, quota tổng tính cả hold hiệu lực và trả quota khi hết hạn/hủy/hoàn hợp lệ. | `CHI_TIET_GHE`, `CHI_TIET_COMBO`, `DON_DAT_VE.tien_giam`/`tong_tien`, `MA_GIAM_GIA`. | APPROVED |
| D-07 | Thanh toán | Mock dev/test. Nhiều lần thử mỗi đơn, replay theo PK, tối đa một lần được chấp nhận. Kết quả muộn/sai tiền đi đối soát. ADMIN hoàn toàn bộ trước giờ chiếu, khi chưa soát vé, đồng bộ ghế/vé/quota. | `THANH_TOAN`, `DON_DAT_VE`, `CHI_TIET_GHE`, `VE_XEM_PHIM`, `MA_GIAM_GIA`. | APPROVED |
| D-08 | Vé và đánh giá | Vé PK `ma_ve`, UK QR, một vé mỗi dòng ghế; soát nguyên tử theo quyền. Một đánh giá mỗi người/phim, yêu cầu vé hợp lệ và hết suất, cho phép vé chưa soát. Giữ FK đánh giá nullable, service kiểm đúng người/phim. | `VE_XEM_PHIM.ma_ghe`, FK/UK đơn–ghế, `DANH_GIA`, `DON_DAT_VE.ma_danh_gia`. | APPROVED |
| D-09 | Migration và đối soát | Migration theo manifest/checksum, nhật ký ngoài DB, seed giả, đối soát và concurrency ở DB test biệt lập. | Thư mục `database/`. 15 bảng nghiệp vụ. | APPROVED |

**GO 3.2** theo phê duyệt trên. Thực thi và xác minh ở MySQL biệt lập là mốc 3.3 sau nghiệm thu.
