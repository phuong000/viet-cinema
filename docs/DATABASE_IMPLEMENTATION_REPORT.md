# Báo cáo triển khai database Viet Cinema

**28/11/2026 · 3.1C APPROVED · 3.2 hoàn thành ở mức kiểm tra tĩnh.** Workspace `E:\viet-cinema`, nhánh `feature/database-foundation`, base `5487630`. Nguồn chuẩn là ERD Baseline v1.0 đã xác nhận ngày 28/11/2026. [ERD nguồn](erd/viet-cinema-erd-baseline.jpg) · [Chi tiết disposition](ERD_RECONCILIATION.md)

## 1. Trạng thái quyết định

| Mã | Phạm vi đã duyệt và đưa vào đặc tả | Trạng thái |
| --- | --- | --- |
| D-01 | Tên ERD, PK/UK/FK gốc đã duyệt và disposition theo từng cột. | APPROVED |
| D-02 | MySQL 8.0.30, PDO/PHP 8.1.10, UTC, InnoDB, utf8mb4, VND theo DECIMAL. | APPROVED |
| D-03 | ADMIN/CUSTOMER, email chuẩn, hash, khóa tài khoản và bảo vệ lịch sử. | APPROVED |
| D-04 | Một địa điểm, UK vị trí ghế, khóa phòng và đệm lịch 15 phút. | APPROVED |
| D-05 | Hold 10 phút, FK ghép, UK marker, nhả lịch sử và giới hạn retry. | APPROVED |
| D-06 | Snapshot giá, mã giảm riêng tiền vé, half-up, quota tổng. | APPROVED |
| D-07 | Mock, replay theo lần thử, đối soát muộn, hoàn toàn bộ theo quyền ADMIN. | APPROVED |
| D-08 | PK vé, UK QR và dòng ghế, soát một lần, đánh giá sau suất, FK đánh giá nullable. | APPROVED |
| D-09 | Migration có thứ tự và checksum, nhật ký ngoài DB, fixture giả và kế hoạch concurrency. | APPROVED |

D-01 đến D-09 là phê duyệt thiết kế. Đối chiếu tĩnh của 3.2 và xác minh runtime 3.3 là hai mốc riêng. [Ma trận đầy đủ](DATABASE_DECISION_MATRIX.md)

## 2. Thay đổi so với ERD

- Giữ cả **89 cột ERD** và 15 bảng. Disposition bao gồm **23 KEEP, 16 RESTORE, 50 RENAME** về tên ERD, **10 ADD, 24 REJECT**. Trong 33 cột từng đề xuất, chọn 9. Cột `VE_XEM_PHIM.ma_ghe` phát sinh trực tiếp từ yêu cầu liên kết vé với chi tiết ghế đã được duyệt ở D-08.
- Giữ 15 PK, gồm PK ghép `CHI_TIET_GHE(ma_don, ma_ghe)` và PK `VE_XEM_PHIM.ma_ve`. Giữ bốn UK gốc cho email, mã đặt vé, mã giảm và QR. Ba FK đơn cột của chi tiết ghế được dùng dưới dạng FK ghép để giữ đồng thời ba quan hệ gốc và kiểm đúng phòng/suất.
- Giữ FK vé→đơn. Thêm FK/UK `(ma_don, ma_ghe)` cho vé→chi tiết ghế. Giữ FK đơn→đánh giá ở dạng nullable. Ba đích FK tác giả đánh giá→người dùng, thanh toán→đơn, chi tiết combo→đơn dựa trên phê duyệt của chủ dự án, còn bằng chứng ảnh được ghi riêng.
- Thêm UK vị trí ghế, ba UK đích FK ghép, UK chiếm ghế, UK đánh giá theo người/phim, hai UK thanh toán và UK vé trên dòng ghế. Lựa chọn RESTRICT giữ lịch sử. Cascade chỉ áp dụng hàng liên kết phim–thể loại.

| Bảng | Cột thêm | Căn cứ | Công dụng |
| --- | --- | --- | --- |
| `DON_DAT_VE` | `giu_den`, `tien_giam` | D-05/D-06 | Hạn giữ và số giảm đã chốt. |
| `CHI_TIET_GHE` | `ma_phong`, `trang_thai`, `khoa_ghe` | D-05/D-07 | Khóa ghép đúng phòng, chiếm chỗ và nhả khi hết hạn/hủy/hoàn. |
| `THANH_TOAN` | `so_tien_nhan`, `cap_nhat_luc`, `khoa_dang_xu_ly`, `khoa_thanh_cong` | D-07/D-09 | Đối soát tiền nhận, tìm trạng thái treo và chặn ghi nhận lần hai. |
| `VE_XEM_PHIM` | `ma_ghe` | D-08 | Ghép với mã đơn để ràng buộc một vé đúng dòng ghế. |

## 3. Thống kê schema

| Hạng mục | Số lượng |
| --- | ---: |
| Bảng | **15** |
| Cột | **99** |
| PK | 15 |
| FK | 19 |
| UK | 13 |
| CHECK | 34 |
| Index thường khai báo tường minh, ngoài PK và UK | 15 |

Mỗi FK có sẵn index tiền tố ở bên con, PK/UK tương ứng ở bên cha và hai đầu cùng kiểu. [Từ điển vật lý](DATA_DICTIONARY.md) · [Schema](../database/schema.sql)

## 4. Migrations đã tạo

| ID | Migration | Bảng |
| --- | --- | --- |
| `001` | [001_auth.sql](../database/migrations/001_auth.sql) | `NGUOI_DUNG` |
| `002` | [002_catalog.sql](../database/migrations/002_catalog.sql) | `PHIM`, `THE_LOAI`, `PHIM_THE_LOAI`, `DANH_GIA` |
| `003` | [003_exhibition.sql](../database/migrations/003_exhibition.sql) | `PHONG_CHIEU`, `GHE`, `SUAT_CHIEU` |
| `004` | [004_booking_catalog.sql](../database/migrations/004_booking_catalog.sql) | `COMBO`, `MA_GIAM_GIA` |
| `005` | [005_booking.sql](../database/migrations/005_booking.sql) | `DON_DAT_VE`, `CHI_TIET_GHE`, `CHI_TIET_COMBO` |
| `006` | [006_payment_ticket.sql](../database/migrations/006_payment_ticket.sql) | `THANH_TOAN`, `VE_XEM_PHIM` |

`schema.sql` chứa cùng 15 câu CREATE TABLE theo thứ tự migration. Đã đọc và kiểm SHA-256 của snapshot và sáu file migration theo [manifest](../database/manifest.json).

## 5. Kiểm tra tĩnh

| Kiểm tra | Kết quả |
| --- | --- |
| Phân tích DDL từ file thực tế | PASS tĩnh. Đủ 15 CREATE TABLE, 99 cột, 15 PK, 19 FK, 13 UK, 34 CHECK, 15 index thường. |
| Tên và thứ tự | PASS tĩnh. Cả 89 tên cột ERD tồn tại đúng bảng, 19 FK chỉ tới bảng đã tạo. |
| PK/FK/UK/CHECK/index | PASS tĩnh. Hai đầu FK khớp kiểu và số cột, khóa cha là PK/UK, khóa con có index đúng tiền tố. Không phát hiện CHECK trùng cột con dùng hành động FK, tham chiếu AI hoặc biểu thức thời gian động. |
| Giữ ghế và đúng phòng | PASS tĩnh. Ba FK ghép, PK gốc, marker sinh 1 cho HELD/SOLD và NULL cho RELEASED, UK dùng suất/ghế/marker. |
| Giá/quota/soát và đánh giá | PASS tĩnh cho DECIMAL, miền giá trị, UK người/phim, UNIQUE QR/dòng ghế và CHECK mốc soát. Phép cộng nhiều dòng, half-up, đếm lượt, phân quyền, điều kiện đánh giá và transition thuộc hợp đồng service. |
| Thanh toán | PASS tĩnh. PK lần thử, UK PENDING và UK theo mốc chấp nhận, kể cả sau hoàn đơn. CHECK phân biệt kết quả hợp lệ và đối soát sai tiền. |
| Tính nhất quán và phạm vi | PASS tĩnh. DDL trong snapshot và migration giống nhau, 7/7 checksum đúng, cột/khóa khớp từ điển, disposition đủ và Git diff check sạch. |
| MySQL thực thi DDL, PDO và concurrency | **NOT RUN**. Giai đoạn này chưa kết nối MySQL, chưa thực thi SQL hoặc migration. |

Đối chiếu giới hạn CHECK, FK và generated columns theo MySQL 8.0. [CHECK](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html) · [FK](https://dev.mysql.com/doc/refman/8.0/en/create-table-foreign-keys.html) · [Cột sinh](https://dev.mysql.com/doc/refman/8.0/en/create-table-generated-columns.html)

## 6. Rủi ro còn phải kiểm

- Các thao tác qua nhiều bảng phải do service điều phối chung PDO. Khóa phòng bảo vệ lịch, mã giảm bảo vệ quota, HUY/QUY cùng dùng thứ tự khóa. UK/FK bảo vệ từng bất biến bên dưới nhưng không thay quyền ADMIN, công thức nhiều dòng, xác nhận dưới deadline hoặc so sánh tác giả và phim khi cập nhật đánh giá.
- Giá và tiền hoàn ở phạm vi VND và thanh toán giả lập. Cần chứng minh rollback và replay khi kết quả được gửi đồng thời, đến muộn hoặc khi thao tác hoàn tranh với soát.
- Xác minh áp DDL thật trên MySQL 8.0.30, session UTC, collation, sql_mode, `lower_case_table_names` và driver `pdo_mysql` trên instance test. Kiểm lại runtime, phần mở rộng và mức hỗ trợ phiên bản trước production.
- DDL có implicit commit. Dùng nhật ký ngoài DB và xác minh schema đã tạo khi migration bị gián đoạn. [Runbook database](../database/README.md)

Không có chênh lệch schema quan trọng còn chờ phê duyệt trong phạm vi D-01 đến D-09. 3.3 cần nghiệm thu trước khi thực thi.

## 7. Kế hoạch MySQL biệt lập 3.3

1. PHUONG chọn hai database test trống trên instance biệt lập. Dựng một bằng migrations và một bằng snapshot, kiểm manifest/hash, so `SHOW CREATE TABLE`, `information_schema` và số đếm. Mô phỏng file DDL dừng giữa chừng trên bản dùng một lần. Ghi nhật ký schema hoặc áp sửa tiến tới theo runbook.
2. Nạp [fixture giả](../database/seeds/README.md). Dùng ít nhất hai kết nối PDO độc lập và điểm đồng bộ để buộc thứ tự tranh chấp. Mỗi ca dùng fixture riêng hoặc reset bằng cơ chế test đã được cấp quyền.
3. Chạy ca DDL/DML dưới đây. Phép thử dịch vụ dùng harness tối thiểu theo hợp đồng transaction, sau đó kiểm trạng thái DB và số hàng ở mỗi bảng. Báo riêng lỗi SQL và lỗi nghiệp vụ.

| Ca | Cách kiểm và kỳ vọng | Phụ trách |
| --- | --- | --- |
| SQL-01 · Metadata | Kiểm đủ số lượng/DDL. Tạo lại migration đã áp phải báo trùng bảng, dò và ghi chính xác phần đã áp khi lỗi giữa file. | PHUONG |
| SQL-02 · Email/ghế/review | Mã lỗi 1062 cho email chuẩn trùng và cùng vị trí trong một phòng; phòng khác được dùng cùng vị trí. CHECK từ chối email không chuẩn, số sao 0 hoặc 6; UK từ chối hai review của cùng người/phim. | PHUONG + HUY |
| SQL-03 · FK ghép | Chèn ghế của phòng B vào suất phòng A, rồi thử dùng suất khác với suất của đơn. Mỗi thao tác phải bị FK từ chối, không có dòng chi tiết mồ côi. | HUY + QUY |
| SQL-04 · Ghế đang chiếm | A giữ một ghế; B giữ cùng ghế/suất bị UK từ chối, `HELD → SOLD` vẫn chặn B. Khi A nhả hợp lệ, UK cho phép B ghi mà giữ dòng lịch sử của A với marker NULL. Cùng ghế suất khác được phép. | QUY |
| TX-01 · Lịch | Hai kết nối tạo/sửa lịch cùng phòng tại biên giao, chỉ một hợp lệ. Đệm 15 phút đúng biên được phép, thiếu 1 micro giây bị chặn. Phòng khác độc lập. Sửa suất có giao dịch và tranh với hold phải giữ lịch nhất quán. | HUY + QUY |
| TX-02 · Giữ/hết hạn | Tranh hai tập ghế giao nhau chỉ một đơn giữ trọn; không ghi dở. Tại đúng deadline, hủy/hết hạn/callback tranh chấp cho ra một trạng thái hợp lệ. Hai lần dọn cùng ứng viên và lỗi deadlock/timeout kiểm giới hạn retry và idempotency thao tác. | QUY |
| TX-03 · Snapshot/quota | Giá vé 10.001 VND giảm 50% ra 5.001, combo 1.200 VND cho tổng 6.200. Sửa giá nguồn không sửa snapshot. Hai phòng tranh quota cuối, chỉ một giữ; sau hết hạn/hủy/hoàn hợp lệ có thể giữ lại. Kiểm mã hết hạn đúng biên và trạng thái ngừng. | QUY |
| SQL-05/TX-04 · Thanh toán | Một PENDING mỗi đơn. Hai SUCCESS cùng đơn bị UK chặn, kể cả sau khi thành công đã hoàn và giữ mốc chấp nhận. Sai tiền không thành công; replay và kết quả muộn chỉ đối soát, không cấp lại ghế hay phát vé. Giả lập lỗi insert vé để kiểm rollback. | QUY + PHUONG |
| TX-05 · Hoàn toàn bộ | ADMIN trước giờ chiếu, chưa có vé USED: thanh toán/đơn REFUNDED, vé VOID, ghế RELEASED, trả quota cùng commit. Từ chối người thường, giờ chiếu đã bắt đầu, vé đã soát và hoàn một phần. Hai thao tác hoàn/soát cạnh tranh chỉ có một kết quả hợp lệ. | QUY + PHUONG |
| SQL-06/TX-06 · Vé | Hai QR hoặc hai vé cùng dòng ghế bị UK chặn. Hai kết nối soát cùng mã chỉ một cập nhật được hàng. Đơn chưa xác nhận, vé VOID và người thiếu quyền bị từ chối. | QUY + PHUONG |
| TX-07 · Đánh giá | Sau suất, vé hợp lệ chưa soát được chấp nhận. Vé người khác, phim khác, đơn hoàn hoặc suất chưa kết thúc bị từ chối và FK đánh giá của đơn không đổi. Hai review cùng cặp không tạo bản ghi lặp. | HUY + QUY |

### Câu lệnh dự kiến cho các ca SQL

Dùng các biến fixture do harness gán bằng khóa thực tế. Chạy từng ca trong database test đã xác nhận và rollback DML kiểm lỗi khi phù hợp. Truy vấn dưới đây phục vụ 3.3.

```sql
-- SQL-01: so số PK, FK, UK và CHECK theo metadata.
SELECT CONSTRAINT_TYPE, COUNT(*) AS so_luong
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
GROUP BY CONSTRAINT_TYPE;

-- SQL-03: ghế của phòng B trên suất A. Kỳ vọng FK từ chối.
INSERT INTO CHI_TIET_GHE (ma_don, ma_ghe, ma_suat, gia, ma_phong)
VALUES (@don_a, @ghe_phong_b, @suat_a, 10001, @phong_a);

-- SQL-04: khi A còn HELD hoặc SOLD, insert này phải lỗi UK.
-- Lặp sau khi A được service nhả. Kỳ vọng đúng một dòng có marker 1.
INSERT INTO CHI_TIET_GHE (ma_don, ma_ghe, ma_suat, gia, ma_phong)
VALUES (@don_b, @ghe_phong_a, @suat_a, 10001, @phong_a);
SELECT ma_don, trang_thai, khoa_ghe
FROM CHI_TIET_GHE
WHERE ma_suat = @suat_a AND ma_ghe = @ghe_phong_a
ORDER BY ma_don;

-- SQL-05: lần thứ hai đã chấp nhận bị UK chặn kể cả khi lần đầu đã hoàn.
INSERT INTO THANH_TOAN
    (ma_don, phuong_thuc, so_tien, trang_thai, ngay_thanh_toan, so_tien_nhan, cap_nhat_luc)
VALUES (@don_da_hoan, 'MOCK', 10001, 'SUCCESS', @moc_utc, 10001, @moc_utc);

-- SQL-06: sau các bước kiểm quyền/suất/đơn/ghế dưới khóa,
-- hai kết nối cùng chạy cập nhật này. Tổng số hàng đổi kỳ vọng là 1.
UPDATE VE_XEM_PHIM
SET trang_thai = 'USED', ngay_su_dung = @moc_utc
WHERE ma_ve = @ma_ve AND trang_thai = 'ISSUED';
SELECT ROW_COUNT() AS so_hang_doi;
```

## 8. Kết luận

**GO 3.2 đã thực hiện. GO có điều kiện cho 3.3 trên MySQL biệt lập sau khi chủ dự án nghiệm thu.** SQL, migration, manifest và kế hoạch test đã sẵn sàng kiểm chứng. Trạng thái MySQL runtime là **NOT RUN**. Phiên này dừng trước khi thực thi và trước thao tác tích hợp Git.
