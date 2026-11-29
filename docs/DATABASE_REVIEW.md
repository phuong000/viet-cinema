# Database review và biên bản phê duyệt

**28/11/2026 · Chốt 3.1C · GO 3.2.** Chủ dự án phê duyệt D-01 đến D-09 theo yêu cầu triển khai. ERD Baseline v1.0 có 15 bảng và 89 cột, được dùng làm nguồn tên. [ERD nguồn](erd/viet-cinema-erd-baseline.jpg) · [Đối chiếu và disposition](ERD_RECONCILIATION.md)

| Mã | Phạm vi phê duyệt | Trạng thái |
| --- | --- | --- |
| D-01 | ERD và khóa | APPROVED |
| D-02 | Runtime | APPROVED |
| D-03 | Người dùng và quyền | APPROVED |
| D-04 | Phòng và lịch | APPROVED |
| D-05 | Giữ ghế | APPROVED |
| D-06 | Giá và ưu đãi | APPROVED |
| D-07 | Thanh toán | APPROVED |
| D-08 | Vé và đánh giá | APPROVED |
| D-09 | Migration và đối soát | APPROVED |

## Kết quả duyệt thay đổi

- Giữ cả 89 cột gốc. 23 KEEP, 16 RESTORE, 50 RENAME về tên gốc, 10 ADD và 24 REJECT. Số cột toàn schema là 99. 10 cột thêm phục vụ giữ ghế, snapshot giảm giá, an toàn thanh toán và liên kết một vé với một dòng ghế. [Disposition 3.1C](ERD_RECONCILIATION.md)
- Giữ PK ghép của chi tiết ghế và PK `ma_ve`; giữ UK email, mã ưu đãi, mã đặt vé và QR. Giữ FK vé→đơn và đơn→đánh giá (nullable). Ba FK được chủ dự án chốt bổ sung lần lượt là tác giả đánh giá→người dùng, thanh toán→đơn và chi tiết combo→đơn. Đây là bằng chứng phê duyệt, phần ảnh vẫn được ghi nhận riêng.
- Chỉ 15 bảng nghiệp vụ. `schema_migrations` và bảng sự kiện thanh toán thuộc các phương án bị loại khỏi baseline. Các cột dành cho cổng thật, quota riêng, thêm trường booking retry và PK số thay thế được ghi REJECT theo từng cột.
- Việc kiểm trùng lịch, quota, tổng tiền, hợp lệ đánh giá và các đường chuyển trạng thái liên bảng nằm ở hợp đồng service. [Ràng buộc và transaction](DATABASE_CONSTRAINTS.md)

## Nghiệm thu

3.2 phát hành DDL và manifest để review. Bằng chứng kiểm MySQL runtime, lỗi chuyển trạng thái và concurrency thuộc 3.3 trên instance biệt lập. [Ma trận phê duyệt](DATABASE_DECISION_MATRIX.md) · [Báo cáo triển khai](DATABASE_IMPLEMENTATION_REPORT.md)
