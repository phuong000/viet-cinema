# Từ điển dữ liệu Viet Cinema

**Viet Cinema VC-009 · 15 bảng, 113 cột.** Kế thừa ERD Baseline v1.0, trạng thái phòng theo migration 007, thông tin người đặt theo migration 008 và đối soát thanh toán theo migration 009. [Disposition 3.1C](ERD_RECONCILIATION.md) · [ERD thanh toán](erd/payment-009.md) · [Schema](../database/schema.sql) · [Quy tắc transaction](DATABASE_CONSTRAINTS.md)

## Quy ước vật lý

- InnoDB, charset bảng `utf8mb4`, collation mặc định `utf8mb4_0900_ai_ci`. Trạng thái và phương thức dùng `utf8mb4_0900_bin` để so khớp chính xác. Một số mã và hash dùng `ascii_bin`. Token QR lưu byte. Dùng đúng tên 15 bảng trong truy vấn và kiểm `lower_case_table_names` của môi trường test/production.
- ID số đều `BIGINT UNSIGNED`. Kiểu và dấu của mỗi FK khớp khóa đích. PDO/JSON chuyển ID lớn dạng chuỗi thập phân. Các cột VND `DECIMAL(14,0)`; tỷ lệ/giá trị mã `DECIMAL(16,2)`. PHP 64-bit kiểm tràn khi nhân và cộng.
- Mốc nghiệp vụ `DATETIME(6)` lưu UTC. Cấu hình timezone phiên PDO `+00:00` khi sử dụng `CURRENT_TIMESTAMP(6)`. Hiển thị theo `Asia/Ho_Chi_Minh`. Trường `DATE` ở lịch địa phương không có timezone.
- PK, UK và index hỗ trợ FK được ghi theo thứ tự cột vật lý. Có 15 PK, 19 FK, 13 UK, 36 CHECK và 15 index thường khai báo tường minh, ngoài PK/UK. FK mặc định `ON DELETE RESTRICT ON UPDATE RESTRICT`. Hai FK phân loại phim dùng `ON DELETE CASCADE` và giữ `ON UPDATE RESTRICT`.
- FK tùy chọn duy nhất theo nullability là mã giảm và đánh giá của đơn. Quan hệ từ dòng ghế sang vé có tối đa một vé nhờ UK vé; service phát đúng một vé khi dòng ghế được bán. Các FK còn lại đảm bảo đúng một cha cho mỗi con, với số con phụ thuộc nghiệp vụ.
- Số con tối thiểu kiểm tại service trước khi commit giữ ghế, công bố phim hoặc mở bán suất. Cụ thể, một đơn phải có ít nhất một ghế, phim công bố có thể loại và phòng mở bán có ghế.
- “—” ở cột mặc định nghĩa là không khai báo default tường minh. Cột nullable kiểu `TEXT` nhận `NULL` khi bỏ qua giá trị. Cột GENERATED STORED do MySQL tính, không ghi bằng service. `AUTO_INCREMENT` chỉ dùng khi ghi trong kiểu cột.

## 1. `NGUOI_DUNG` · PHUONG

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_nguoi_dung` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh tài khoản |
| `ho_ten` | `VARCHAR(150)` | Không | — | Tên hiển thị |
| `email` | `VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin` | Không | — | Email ASCII đã trim và lowercase. Auth kiểm cú pháp trước khi ghi. |
| `so_dien_thoai` | `VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin` | Có | `NULL` | Số điện thoại liên hệ, giữ được tiền tố và số 0. |
| `ngay_sinh` | `DATE` | Có | `NULL` | Ngày sinh theo lịch địa phương. |
| `mat_khau_ma_hoa` | `VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin` | Không | — | Chuỗi hash PHP, giữ tên cột của ERD. |
| `vai_tro` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'CUSTOMER'` | Vai trò ADMIN hoặc CUSTOMER. |
| `bi_khoa` | `TINYINT UNSIGNED` | Không | `0` | 1 khi tài khoản bị khóa, 0 khi hoạt động. |

- PK `(ma_nguoi_dung)`.
- UK `uq_nguoi_dung_email` `(email)`.
- CHECK `ck_nguoi_dung_email` `OCTET_LENGTH(email) > 0 AND CAST(email AS BINARY) = CAST(LOWER(TRIM(email)) AS BINARY)`.
- CHECK `ck_nguoi_dung_vai_tro` `vai_tro IN ('ADMIN', 'CUSTOMER')`.
- CHECK `ck_nguoi_dung_bi_khoa` `bi_khoa IN (0, 1)`.

## 2. `PHIM` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_phim` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh phim |
| `ten_phim` | `VARCHAR(200)` | Không | — | Tựa phim |
| `thoi_luong` | `SMALLINT UNSIGNED` | Không | — | Thời lượng phim theo phút |
| `ngay_khoi_chieu` | `DATE` | Có | `NULL` | Ngày khởi chiếu theo lịch địa phương. |
| `gioi_han_tuoi` | `TINYINT UNSIGNED` | Có | `NULL` | Tuổi tối thiểu theo năm. NULL nếu chưa phân loại. |
| `dao_dien` | `VARCHAR(255)` | Có | `NULL` | Thông tin đạo diễn. |
| `dien_vien` | `TEXT` | Có | — | Thông tin diễn viên. |
| `mo_ta` | `TEXT` | Có | — | Mô tả phim. |
| `poster` | `VARCHAR(2048)` | Có | `NULL` | Đường dẫn poster. |
| `trailer` | `VARCHAR(2048)` | Có | `NULL` | Đường dẫn trailer. |
| `trang_thai` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'DRAFT'` | DRAFT, PUBLISHED hoặc ARCHIVED. |
| `ngay_ket_thuc` | `DATE` | Có | `NULL` | Ngày kết thúc công chiếu theo lịch địa phương. |

- PK `(ma_phim)`.
- INDEX `ix_phim_hien_thi` `(trang_thai, ngay_khoi_chieu, ma_phim)`.
- CHECK `ck_phim_thoi_luong` `thoi_luong > 0`.
- CHECK `ck_phim_ngay` `ngay_khoi_chieu IS NULL OR ngay_ket_thuc IS NULL OR ngay_ket_thuc >= ngay_khoi_chieu`.
- CHECK `ck_phim_trang_thai` `trang_thai IN ('DRAFT', 'PUBLISHED', 'ARCHIVED')`.

## 3. `THE_LOAI` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_the_loai` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh thể loại |
| `ten_the_loai` | `VARCHAR(100)` | Không | — | Tên thể loại |

- PK `(ma_the_loai)`.

## 4. `PHIM_THE_LOAI` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_phim` | `BIGINT UNSIGNED` | Không | — | Phim được phân loại |
| `ma_the_loai` | `BIGINT UNSIGNED` | Không | — | Thể loại của phim |

- PK `(ma_phim, ma_the_loai)`.
- INDEX `ix_phim_the_loai_the_loai` `(ma_the_loai, ma_phim)`.
- FK `fk_phim_the_loai_phim` `(ma_phim)` → `PHIM` `(ma_phim)`. Cha : con `1 : 0..N`. Xóa cha dùng CASCADE.
- FK `fk_phim_the_loai_the_loai` `(ma_the_loai)` → `THE_LOAI` `(ma_the_loai)`. Cha : con `1 : 0..N`. Xóa cha dùng CASCADE.

## 5. `DANH_GIA` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_danh_gia` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh lượt đánh giá |
| `ma_nguoi_dung` | `BIGINT UNSIGNED` | Không | — | Tác giả đã xác thực |
| `ma_phim` | `BIGINT UNSIGNED` | Không | — | Phim được đánh giá |
| `so_sao` | `TINYINT UNSIGNED` | Không | — | Số sao 1 đến 5 |
| `binh_luan` | `VARCHAR(2000)` | Có | `NULL` | Nội dung đánh giá. |
| `ngay_tao` | `DATETIME(6)` | Không | `CURRENT_TIMESTAMP(6)` | Thời điểm tạo |

- PK `(ma_danh_gia)`.
- UK `uq_danh_gia_nguoi_phim` `(ma_nguoi_dung, ma_phim)`.
- INDEX `ix_danh_gia_phim` `(ma_phim, ngay_tao, ma_danh_gia)`.
- FK `fk_danh_gia_nguoi_dung` `(ma_nguoi_dung)` → `NGUOI_DUNG` `(ma_nguoi_dung)`. Cha : con `1 : 0..N`.
- FK `fk_danh_gia_phim` `(ma_phim)` → `PHIM` `(ma_phim)`. Cha : con `1 : 0..N`.
- CHECK `ck_danh_gia_so_sao` `so_sao BETWEEN 1 AND 5`.

## 6. `PHONG_CHIEU` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_phong` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh phòng trong một địa điểm |
| `ten_phong` | `VARCHAR(100)` | Không | — | Tên hiển thị của phòng |
| `so_hang` | `SMALLINT UNSIGNED` | Không | — | Số hàng thiết kế của sơ đồ phòng |
| `so_ghe_moi_hang` | `SMALLINT UNSIGNED` | Không | — | Số ghế thiết kế mỗi hàng. Sơ đồ ghế bán lấy từ GHE. |
| `trang_thai` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'ACTIVE'` | `ACTIVE` cho phép tạo suất và giữ ghế. `INACTIVE` và `MAINTENANCE` tạm dừng bán. |

- PK `(ma_phong)`.
- CHECK `ck_phong_chieu_kich_thuoc` `so_hang > 0 AND so_ghe_moi_hang > 0`.
- CHECK `ck_phong_chieu_trang_thai` `trang_thai IN ('ACTIVE', 'INACTIVE', 'MAINTENANCE')`.
- Migration 007 gán mặc định `ACTIVE` cho các phòng cũ. Trạng thái phòng độc lập với `SUAT_CHIEU.trang_thai`. Đổi trạng thái phòng bảo toàn suất, giữ ghế hiện có, đơn, thanh toán và vé.

## 7. `GHE` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_ghe` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh ghế |
| `ma_phong` | `BIGINT UNSIGNED` | Không | — | Phòng sở hữu ghế |
| `hang_ghe` | `VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin` | Không | — | Nhãn hàng ghế chuẩn hóa ở service |
| `so_ghe` | `SMALLINT UNSIGNED` | Không | — | Số ghế trong hàng |
| `loai_ghe` | `VARCHAR(40)` | Không | — | Nhãn loại ghế. Giá bán lấy từ suất. |

- PK `(ma_ghe)`.
- UK `uq_ghe_vi_tri` `(ma_phong, hang_ghe, so_ghe)`, `uq_ghe_phong` `(ma_ghe, ma_phong)`.
- FK `fk_ghe_phong` `(ma_phong)` → `PHONG_CHIEU` `(ma_phong)`. Cha : con `1 : 0..N`.
- CHECK `ck_ghe_so_ghe` `so_ghe > 0`.
- CHECK `ck_ghe_hang` `OCTET_LENGTH(hang_ghe) > 0 AND CAST(hang_ghe AS BINARY) = CAST(UPPER(TRIM(hang_ghe)) AS BINARY)`.

## 8. `SUAT_CHIEU` · HUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_suat` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh suất |
| `ma_phim` | `BIGINT UNSIGNED` | Không | — | Phim trình chiếu |
| `ma_phong` | `BIGINT UNSIGNED` | Không | — | Phòng của suất |
| `gio_bat_dau` | `DATETIME(6)` | Không | — | Thời điểm bắt đầu |
| `gio_ket_thuc` | `DATETIME(6)` | Không | — | Thời điểm kết thúc nội dung. Đệm 15 phút áp dụng khi xếp lịch. |
| `dinh_dang` | `VARCHAR(40)` | Không | — | Định dạng trình chiếu |
| `gia_ve` | `DECIMAL(14,0)` | Không | — | Giá niêm yết một ghế, VND |
| `trang_thai` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'DRAFT'` | DRAFT, OPEN, CLOSED hoặc CANCELLED. |

- PK `(ma_suat)`.
- UK `uq_suat_chieu_phong` `(ma_suat, ma_phong)`.
- INDEX `ix_suat_chieu_lich_phong` `(ma_phong, gio_bat_dau, gio_ket_thuc)`, `ix_suat_chieu_phim` `(ma_phim, trang_thai, gio_bat_dau)`.
- FK `fk_suat_chieu_phim` `(ma_phim)` → `PHIM` `(ma_phim)`. Cha : con `1 : 0..N`.
- FK `fk_suat_chieu_phong` `(ma_phong)` → `PHONG_CHIEU` `(ma_phong)`. Cha : con `1 : 0..N`.
- CHECK `ck_suat_chieu_gio` `gio_ket_thuc > gio_bat_dau`.
- CHECK `ck_suat_chieu_gia` `gia_ve >= 0`.
- CHECK `ck_suat_chieu_trang_thai` `trang_thai IN ('DRAFT', 'OPEN', 'CLOSED', 'CANCELLED')`.

## 9. `COMBO` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_combo` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh combo |
| `ten_combo` | `VARCHAR(150)` | Không | — | Tên combo |
| `mo_ta` | `VARCHAR(1000)` | Có | `NULL` | Mô tả combo. |
| `gia` | `DECIMAL(14,0)` | Không | — | Giá niêm yết, VND |
| `hinh_anh` | `VARCHAR(2048)` | Có | `NULL` | Đường dẫn ảnh combo. |
| `hoat_dong` | `TINYINT UNSIGNED` | Không | `1` | 1 khi còn bán. |

- PK `(ma_combo)`.
- CHECK `ck_combo_gia` `gia >= 0`.
- CHECK `ck_combo_hoat_dong` `hoat_dong IN (0, 1)`.

## 10. `MA_GIAM_GIA` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_giam_gia` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh mã giảm |
| `ma_code` | `VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin` | Không | — | Mã nhập đã trim và chuẩn hóa chữ in hoa |
| `loai_giam` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | — | PERCENT hoặc FIXED |
| `gia_tri_giam` | `DECIMAL(16,2)` | Không | — | Phần trăm có tối đa hai số lẻ hoặc VND nguyên |
| `han_su_dung` | `DATETIME(6)` | Không | — | Hết hiệu lực tại đúng mốc này |
| `so_lan_toi_da` | `INT UNSIGNED` | Không | — | Quota tổng dương |
| `hoat_dong` | `TINYINT UNSIGNED` | Không | `0` | 1 khi cho phép nhận hold mới. |

- PK `(ma_giam_gia)`.
- UK `uq_ma_giam_gia_code` `(ma_code)`.
- CHECK `ck_ma_giam_gia_tri` `(loai_giam = 'FIXED' AND gia_tri_giam > 0 AND gia_tri_giam = TRUNCATE(gia_tri_giam, 0)) OR (loai_giam = 'PERCENT' AND gia_tri_giam > 0 AND gia_tri_giam <= 100)`.
- CHECK `ck_ma_giam_gia_quota` `so_lan_toi_da > 0`.
- CHECK `ck_ma_giam_gia_hoat_dong` `hoat_dong IN (0, 1)`.
- CHECK `ck_ma_giam_gia_code` `OCTET_LENGTH(ma_code) > 0 AND CAST(ma_code AS BINARY) = CAST(UPPER(TRIM(ma_code)) AS BINARY)`.

## 11. `DON_DAT_VE` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_don` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh đơn |
| `ma_nguoi_dung` | `BIGINT UNSIGNED` | Không | — | Chủ đơn đã xác thực |
| `ma_suat` | `BIGINT UNSIGNED` | Không | — | Một suất chiếu của toàn đơn |
| `ma_giam_gia` | `BIGINT UNSIGNED` | Có | `NULL` | Mã giảm của đơn nếu áp dụng. |
| `ma_danh_gia` | `BIGINT UNSIGNED` | Có | `NULL` | Đánh giá hợp lệ được gắn sau suất chiếu. |
| `ma_dat_ve` | `VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin` | Không | — | Mã đặt vé công khai duy nhất, sinh 32 ký tự hex in hoa. |
| `tong_tien` | `DECIMAL(14,0)` | Không | — | Tổng phải trả ròng đã chốt, VND |
| `trang_thai` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'HELD'` | HELD, CONFIRMED, EXPIRED, CANCELLED hoặc REFUNDED. |
| `ngay_tao` | `DATETIME(6)` | Không | `CURRENT_TIMESTAMP(6)` | Thời điểm tạo đơn |
| `giu_den` | `DATETIME(6)` | Không | — | Deadline giữ ghế độc quyền, tính phía server. |
| `tien_giam` | `DECIMAL(14,0)` | Không | `0` | Số tiền giảm riêng trên subtotal vé, VND. |
| `nguoi_dat_ho_ten` | `VARCHAR(150)` | Có | `NULL` | Họ tên UTF-8 do khách xác nhận tại checkout. |
| `nguoi_dat_email` | `VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci` | Có | `NULL` | Email của đơn, đã qua kiểm tra định dạng. |
| `nguoi_dat_so_dien_thoai` | `VARCHAR(24) CHARACTER SET ascii COLLATE ascii_general_ci` | Có | `NULL` | Số điện thoại của đơn, gồm 8–15 chữ số và có thể có dấu phân cách. |
| `nguoi_dat_ghi_chu` | `VARCHAR(1000)` | Có | `NULL` | Văn bản tùy chọn, chỉ hiển thị cho chủ đơn và Admin. |

- PK `(ma_don)`.
- UK `uq_don_dat_ve_ma_dat_ve` `(ma_dat_ve)`, `uq_don_dat_ve_suat` `(ma_don, ma_suat)`.
- INDEX `ix_don_dat_ve_chu` `(ma_nguoi_dung, trang_thai, ngay_tao)`, `ix_don_dat_ve_suat` `(ma_suat, trang_thai)`, `ix_don_dat_ve_ma_giam` `(ma_giam_gia, trang_thai, giu_den)`, `ix_don_dat_ve_danh_gia` `(ma_danh_gia)`, `ix_don_dat_ve_het_han` `(trang_thai, giu_den, ma_don)`.
- FK `fk_don_dat_ve_nguoi_dung` `(ma_nguoi_dung)` → `NGUOI_DUNG` `(ma_nguoi_dung)`. Cha : con `1 : 0..N`.
- FK `fk_don_dat_ve_suat` `(ma_suat)` → `SUAT_CHIEU` `(ma_suat)`. Cha : con `1 : 0..N`.
- FK `fk_don_dat_ve_ma_giam` `(ma_giam_gia)` → `MA_GIAM_GIA` `(ma_giam_gia)`. Cha : con `0..1 : 0..N`.
- FK `fk_don_dat_ve_danh_gia` `(ma_danh_gia)` → `DANH_GIA` `(ma_danh_gia)`. Cha : con `0..1 : 0..N`.
- CHECK `ck_don_dat_ve_tien` `tong_tien >= 0 AND tien_giam >= 0`.
- CHECK `ck_don_dat_ve_giu_den` `giu_den > ngay_tao`.
- CHECK `ck_don_dat_ve_trang_thai` `trang_thai IN ('HELD', 'CONFIRMED', 'EXPIRED', 'CANCELLED', 'REFUNDED')`.
- CHECK `ck_don_dat_ve_ma_dat_ve` `OCTET_LENGTH(ma_dat_ve) = 32`.
- CHECK `ck_don_dat_ve_nguoi_dat` yêu cầu cả bốn cột là `NULL` khi chưa có snapshot, hoặc họ tên, email và số điện thoại đều có giá trị. Migration 008 giữ `NULL` cho đơn cũ trước khi khách tự lưu thông tin. Sau khi xác nhận thanh toán, nghiệp vụ không sửa snapshot.

## 12. `CHI_TIET_GHE` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_don` | `BIGINT UNSIGNED` | Không | — | Đơn sở hữu dòng ghế |
| `ma_ghe` | `BIGINT UNSIGNED` | Không | — | Ghế vật lý |
| `ma_suat` | `BIGINT UNSIGNED` | Không | — | Suất của đơn, đồng thời là phạm vi khóa chỗ |
| `gia` | `DECIMAL(14,0)` | Không | — | Giá vé của ghế lúc đặt, VND |
| `ma_phong` | `BIGINT UNSIGNED` | Không | — | Phòng chung của ghế và suất, dùng trong hai FK ghép. |
| `trang_thai` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'HELD'` | HELD, SOLD hoặc RELEASED. |
| `khoa_ghe` | `TINYINT UNSIGNED GENERATED STORED` | Có | Sinh | 1 khi giữ/bán, NULL khi nhả để giữ lịch sử. |

- PK `(ma_don, ma_ghe)`.
- UK `uq_chi_tiet_ghe_dang_chiem` `(ma_suat, ma_ghe, khoa_ghe)`.
- INDEX `ix_chi_tiet_ghe_don_suat` `(ma_don, ma_suat)`, `ix_chi_tiet_ghe_suat_phong` `(ma_suat, ma_phong)`, `ix_chi_tiet_ghe_ghe_phong` `(ma_ghe, ma_phong)`.
- FK `fk_chi_tiet_ghe_don_suat` `(ma_don, ma_suat)` → `DON_DAT_VE` `(ma_don, ma_suat)`. Cha : con `1 : 0..N`.
- FK `fk_chi_tiet_ghe_suat_phong` `(ma_suat, ma_phong)` → `SUAT_CHIEU` `(ma_suat, ma_phong)`. Cha : con `1 : 0..N`.
- FK `fk_chi_tiet_ghe_ghe_phong` `(ma_ghe, ma_phong)` → `GHE` `(ma_ghe, ma_phong)`. Cha : con `1 : 0..N`.
- CHECK `ck_chi_tiet_ghe_gia` `gia >= 0`.
- CHECK `ck_chi_tiet_ghe_trang_thai` `trang_thai IN ('HELD', 'SOLD', 'RELEASED')`.
- Cột sinh `khoa_ghe` theo biểu thức `CASE WHEN trang_thai IN ('HELD', 'SOLD') THEN 1 ELSE NULL END`.

## 13. `CHI_TIET_COMBO` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_don` | `BIGINT UNSIGNED` | Không | — | Đơn mua combo |
| `ma_combo` | `BIGINT UNSIGNED` | Không | — | Combo được mua |
| `so_luong` | `SMALLINT UNSIGNED` | Không | — | Số lượng combo dương |
| `gia` | `DECIMAL(14,0)` | Không | — | Đơn giá combo lúc đặt, VND |

- PK `(ma_don, ma_combo)`.
- INDEX `ix_chi_tiet_combo_combo` `(ma_combo, ma_don)`.
- FK `fk_chi_tiet_combo_don` `(ma_don)` → `DON_DAT_VE` `(ma_don)`. Cha : con `1 : 0..N`.
- FK `fk_chi_tiet_combo_combo` `(ma_combo)` → `COMBO` `(ma_combo)`. Cha : con `1 : 0..N`.
- CHECK `ck_chi_tiet_combo_so_luong` `so_luong > 0`.
- CHECK `ck_chi_tiet_combo_gia` `gia >= 0`.

## 14. `THANH_TOAN` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_thanh_toan` | `BIGINT UNSIGNED AUTO_INCREMENT` | Không | — | Định danh lần thử và khóa replay mô phỏng |
| `ma_don` | `BIGINT UNSIGNED` | Không | — | Đơn thanh toán |
| `phuong_thuc` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | — | BANK_QR, CASH, MOCK và INTERNAL |
| `so_tien` | `DECIMAL(14,0)` | Không | — | Số VND kỳ vọng theo tổng tiền đơn |
| `trang_thai` | `VARCHAR(24) COLLATE utf8mb4_0900_bin` | Không | `'PENDING'` | PENDING, SUCCESS, FAILED, REVIEW_REQUIRED hoặc REFUNDED. |
| `ngay_thanh_toan` | `DATETIME(6)` | Có | `NULL` | Mốc một lần thử được chấp nhận cho đơn. Giữ mốc nếu hoàn toàn bộ đơn. |
| `so_tien_nhan` | `DECIMAL(14,0)` | Có | `NULL` | Số VND đã ghi nhận, kể cả khi sai số tiền hoặc đến muộn. |
| `cap_nhat_luc` | `DATETIME(6)` | Không | `CURRENT_TIMESTAMP(6)` | Mốc cập nhật trạng thái gần nhất, do service cập nhật |
| `khoa_dang_xu_ly` | `TINYINT UNSIGNED GENERATED STORED` | Có | Sinh | 1 khi PENDING, NULL ở các trạng thái khác. |
| `khoa_thanh_cong` | `TINYINT UNSIGNED GENERATED STORED` | Có | Sinh | 1 khi từng được chấp nhận. Vẫn là 1 nếu sau đó hoàn đơn. |
| `tao_luc` | `DATETIME(6)` | Có | `NULL` | Thời điểm tạo giao dịch thủ công |
| `phien_cau_hinh` | `CHAR(64) ASCII` | Có | `NULL` | SHA-256 hồ sơ cấu hình gắn với giao dịch |
| `bao_chuyen_khoan_luc` | `DATETIME(6)` | Có | `NULL` | Mốc khách gửi yêu cầu đối soát |
| `ma_giao_dich_ngan_hang` | `VARCHAR(96) ASCII` | Có | `NULL` | Mã ngân hàng duy nhất, lưu sau khi đối soát |
| `nguoi_xac_nhan` | `BIGINT UNSIGNED` | Có | `NULL` | FK đến tài khoản Admin đối soát |
| `doi_soat_luc` | `DATETIME(6)` | Có | `NULL` | Thời điểm ghi nhận đối soát |
| `ghi_chu_doi_soat` | `VARCHAR(500)` | Có | `NULL` | Ghi chú sao kê hoặc biên nhận quầy |
| `ly_do_doi_soat` | `VARCHAR(32) ASCII` | Có | `NULL` | Lý do giao dịch cần xử lý |
| `khoa_thu_cong` | `TINYINT UNSIGNED GENERATED STORED` | Có | Sinh | 1 với BANK_QR hoặc CASH |

- PK `(ma_thanh_toan)`.
- UK `uq_thanh_toan_dang_xu_ly` `(ma_don, khoa_dang_xu_ly)`, `uq_thanh_toan_thanh_cong` `(ma_don, khoa_thanh_cong)`.
- INDEX `ix_thanh_toan_doi_soat` `(trang_thai, cap_nhat_luc, ma_thanh_toan)`.
- FK `fk_thanh_toan_don` `(ma_don)` → `DON_DAT_VE` `(ma_don)`. Cha : con `1 : 0..N`.
- CHECK `ck_thanh_toan_phuong_thuc` yêu cầu số tiền dương cho MOCK, BANK_QR và CASH, và 0 ₫ cho INTERNAL. `ck_thanh_toan_thu_cong` áp các trường đối soát theo phương thức và trạng thái.
- UK `uq_thanh_toan_thu_cong` trên `(ma_don, khoa_thu_cong)` và `uq_thanh_toan_gd_ngan_hang` trên mã giao dịch ngân hàng. FK `fk_thanh_toan_nguoi_xac_nhan` hạn chế xóa hoặc đổi khóa tài khoản đối soát. Index `ix_thanh_toan_tao_luc` trên `(tao_luc, ma_thanh_toan)`.
- CHECK `ck_thanh_toan_tien_nhan` `so_tien_nhan IS NULL OR so_tien_nhan >= 0`.
- CHECK `ck_thanh_toan_moc` `ngay_thanh_toan IS NULL OR ngay_thanh_toan <= cap_nhat_luc`.
- CHECK `ck_thanh_toan_ket_qua` `(trang_thai IN ('PENDING', 'FAILED') AND so_tien_nhan IS NULL AND ngay_thanh_toan IS NULL) OR (trang_thai = 'SUCCESS' AND so_tien_nhan IS NOT NULL AND so_tien_nhan = so_tien AND ngay_thanh_toan IS NOT NULL) OR (trang_thai = 'REVIEW_REQUIRED' AND so_tien_nhan IS NOT NULL AND ngay_thanh_toan IS NULL) OR (trang_thai = 'REFUNDED' AND so_tien_nhan IS NOT NULL AND (ngay_thanh_toan IS NULL OR so_tien_nhan = so_tien))`.
- Cột sinh `khoa_dang_xu_ly` theo biểu thức `CASE WHEN trang_thai = 'PENDING' THEN 1 ELSE NULL END`.
- Cột sinh `khoa_thanh_cong` theo biểu thức `CASE WHEN ngay_thanh_toan IS NOT NULL THEN 1 ELSE NULL END`.

## 15. `VE_XEM_PHIM` · QUY

| Cột | Kiểu MySQL | Nullable | Mặc định | Ý nghĩa |
| --- | --- | --- | --- | --- |
| `ma_ve` | `VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin` | Không | — | Mã vé PK, sinh 32 ký tự hex in hoa |
| `ma_don` | `BIGINT UNSIGNED` | Không | — | Đơn chứa vé |
| `ma_qr` | `VARBINARY(32)` | Không | — | 32 byte ngẫu nhiên duy nhất, biểu diễn Base64url khi hiển thị |
| `trang_thai` | `VARCHAR(16) COLLATE utf8mb4_0900_bin` | Không | `'ISSUED'` | ISSUED, USED hoặc VOID. |
| `ngay_phat_hanh` | `DATETIME(6)` | Không | `CURRENT_TIMESTAMP(6)` | Thời điểm phát hành |
| `ngay_su_dung` | `DATETIME(6)` | Có | `NULL` | Thời điểm soát thành công duy nhất. |
| `ma_ghe` | `BIGINT UNSIGNED` | Không | — | Ghế của vé, cùng mã đơn định danh dòng chi tiết. |

- PK `(ma_ve)`.
- UK `uq_ve_xem_phim_qr` `(ma_qr)`, `uq_ve_xem_phim_dong_ghe` `(ma_don, ma_ghe)`.
- FK `fk_ve_xem_phim_don` `(ma_don)` → `DON_DAT_VE` `(ma_don)`. Cha : con `1 : 0..N`.
- FK `fk_ve_xem_phim_dong_ghe` `(ma_don, ma_ghe)` → `CHI_TIET_GHE` `(ma_don, ma_ghe)`. Cha : con `1 : 0..1`.
- CHECK `ck_ve_xem_phim_ma_ve` `OCTET_LENGTH(ma_ve) = 32`.
- CHECK `ck_ve_xem_phim_ma_qr` `OCTET_LENGTH(ma_qr) = 32`.
- CHECK `ck_ve_xem_phim_su_dung` `(trang_thai = 'USED' AND ngay_su_dung IS NOT NULL AND ngay_su_dung >= ngay_phat_hanh) OR (trang_thai IN ('ISSUED', 'VOID') AND ngay_su_dung IS NULL)`.
