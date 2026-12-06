# Đối chiếu ERD Viet Cinema

**Chốt 3.1C · ERD Baseline v1.0 ngày 28/11/2026 · 15/15 bảng.** Phần số liệu và quan hệ bên dưới đối chiếu ERD với dự thảo 3.1 để truy vết. Phần disposition ghi schema được chốt theo phê duyệt D-01 đến D-09. Ảnh JPEG `2048 × 900` có SHA-256 `f93d3cda9d5b32dc5dd40ad1909c0f2d0b2fb0f9bfe601a46f08db12b5a758e3`. [ERD Baseline v1.0](erd/viet-cinema-erd-baseline.jpg)

## Số liệu đối chiếu

| Phạm vi | ERD | Dự thảo 3.1 |
| --- | ---: | ---: |
| Bảng | 15 | 15 |
| Thuộc tính | **89** | **106** |
| PK theo bảng | 15 | 15 |
| PK ghép | 3 | 2 |
| FK ghi trên cột hoặc khai báo | 18 | 18 |
| UK ghi riêng, ngoài PK | 4 | 19 |

Cách đếm thuộc tính theo tên vật lý và vai trò khóa chính. `MATCH` là 22 cột giữ tên và không đổi vai trò PK đã ghi trong ảnh; trạng thái này chỉ xác nhận phần ảnh thể hiện. `CONFLICT` là 51 cặp ánh xạ cùng vai trò gần nhất nhưng khác tên hoặc vai trò PK, gồm **50 cặp khác tên và 1 cột cùng tên `VE_XEM_PHIM.ma_ve` đổi vai trò khóa**. Các khác biệt về khóa/quan hệ được theo dõi riêng để tránh đếm hai lần. `MISSING` là 16 cột chỉ có trong ERD. `PROPOSED` là 33 cột chỉ có trong dự thảo và cần duyệt nếu bổ sung. Danh sách 73 cặp ghép được gồm 22 `MATCH` và 51 `CONFLICT`. Công thức kiểm là **89 − 16 + 33 = 106**.

Ảnh cho đọc được cả 89 tên cột. Kiểu, độ dài, mặc định, auto increment, hành động FK và CHECK **không được thể hiện**, nên các đặc tính này là `UNVERIFIED` khi so với ERD. Cardinality dưới đây chỉ dựa vào ký hiệu nhìn thấy. Kiểu ở bảng chi tiết do [từ điển dự thảo](DATA_DICTIONARY.md) đề xuất, gồm `ID` = `BIGINT UNSIGNED`, `AI` = `AUTO_INCREMENT`, `UTC` = `DATETIME(6)`, `TIỀN` = `DECIMAL(14,0)`.

| Bảng | Cột ERD | Cột dự thảo | MATCH | PROPOSED | MISSING | CONFLICT |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| `NGUOI_DUNG` | 8 | 7 | 3 | 1 | 2 | 3 |
| `PHIM` | 12 | 8 | 4 | 0 | 4 | 4 |
| `THE_LOAI` | 2 | 2 | 1 | 0 | 0 | 1 |
| `PHIM_THE_LOAI` | 2 | 2 | 0 | 0 | 0 | 2 |
| `DANH_GIA` | 6 | 8 | 0 | 2 | 0 | 6 |
| `PHONG_CHIEU` | 4 | 3 | 1 | 1 | 2 | 1 |
| `GHE` | 5 | 5 | 2 | 1 | 1 | 2 |
| `SUAT_CHIEU` | 8 | 7 | 2 | 0 | 1 | 5 |
| `DON_DAT_VE` | 9 | 14 | 1 | 7 | 2 | 6 |
| `CHI_TIET_GHE` | 4 | 8 | 0 | 4 | 0 | 4 |
| `COMBO` | 6 | 5 | 2 | 0 | 1 | 3 |
| `CHI_TIET_COMBO` | 4 | 5 | 1 | 1 | 0 | 3 |
| `MA_GIAM_GIA` | 7 | 11 | 1 | 4 | 0 | 6 |
| `THANH_TOAN` | 6 | 13 | 2 | 9 | 2 | 2 |
| `VE_XEM_PHIM` | 6 | 8 | 2 | 3 | 1 | 3 |
| **Tổng** | **89** | **106** | **22** | **33** | **16** | **51** |

## Khác biệt đã ghi nhận ở 3.1B

- **Tên và dữ liệu gốc.** Khuyến nghị giữ tên chuẩn từ ERD và phục hồi 16 trường còn thiếu, trừ trường được chủ dự án duyệt thay thế hoặc bỏ. Trong số đó, giữ riêng UK `DON_DAT_VE.ma_dat_ve`, `THANH_TOAN.phuong_thuc` và `THANH_TOAN.ngay_thanh_toan`. Khóa idempotency, namespace cổng và mốc tạo/cập nhật lần thử có chức năng khác. Không coi `loai_ghe` là trạng thái ghế.
- **Đánh giá phim.** Ảnh đánh dấu `DON_DAT_VE.ma_danh_gia` là FK và nối một đánh giá tới nhiều đơn tùy chọn. Đầu đánh giá thể hiện `1` cho một đơn, nên nếu áp bắt buộc sẽ xung đột với trình tự mua trước, đánh giá sau suất. Khuyến nghị duyệt bỏ FK trực tiếp và kiểm vé qua service. Nếu giữ, cần duyệt cho phép đơn chưa có đánh giá và quy tắc liên kết sau suất.
- **Chi tiết ghế và vé.** Ảnh dùng PK ghép `CHI_TIET_GHE(ma_don, ma_ghe)`, PK `VE_XEM_PHIM.ma_ve` và FK vé → đơn. Dự thảo chuyển hai PK sang khóa số và chuyển vé → chi tiết ghế. Khuyến nghị xem xét giữ các PK gốc và phê duyệt riêng cách liên kết một vé với một dòng ghế. FK ghép đúng phòng/suất và UK ghế đang chiếm là thay đổi cần duyệt.
- **Giá và mã giảm.** ERD đã có `gia` trong cả hai bảng chi tiết và `han_su_dung`, `so_lan_toi_da` ở mã giảm. Tận dụng để chốt giá và kiểm quota. Cần duyệt ngữ nghĩa `tong_tien`, biên hiệu lực, hoàn quota và các trường ưu đãi mở rộng.
- **Bổ sung cho transaction.** Nhóm 33 cột gồm mốc/trạng thái giữ ghế, cột mang phòng và khóa sinh, khóa yêu cầu, tổng tiền, dữ liệu đối soát và liên kết vé. Đề xuất chỉ giữ các cột chứng minh được nhu cầu của dev/test. Bảng metadata migration và bảng sự kiện thanh toán là lựa chọn vận hành ngoài 15 bảng, chưa duyệt. [Ma trận quyết định](DATABASE_DECISION_MATRIX.md)

## PK, FK, UK và cardinality của ảnh và dự thảo 3.1

Mỗi cạnh đọc theo **cha : con**. Ví dụ `1 : 0..N` cho biết mỗi hàng con tham chiếu đúng một cha, mỗi hàng cha có thể có từ không đến nhiều con. Cột kết quả so sánh cấu trúc sau khi ánh xạ tên; đổi tên vẫn được đếm trong bảng thuộc tính.

| Quan hệ và FK trên ảnh | Cardinality trên ảnh | Dự thảo và kết quả |
| --- | --- | --- |
| `PHIM_THE_LOAI.ma_phim → PHIM.ma_phim` | `1 : 1..N` | CONFLICT về số con tối thiểu. Dự thảo FK cho phép phim chưa có phân loại. Duyệt liệu kiểm tối thiểu khi công bố phim. |
| `PHIM_THE_LOAI.ma_the_loai → THE_LOAI.ma_the_loai` | `1 : 0..N` | MATCH sau ánh xạ. PK ghép giữ quan hệ phim–thể loại nhiều–nhiều. |
| `DANH_GIA.ma_nguoi_dung → NGUOI_DUNG.ma_nguoi_dung` | UNVERIFIED. Cột con ghi FK, ảnh không có đường nối riêng giữa hai bảng. | Dự thảo chỉ định đích và `1 : 0..N`. Chủ dự án xác nhận lực lượng. |
| `DANH_GIA.ma_phim → PHIM.ma_phim` | `1 : 0..N` | MATCH sau ánh xạ. Dự thảo thêm UK người/phim. |
| `GHE.ma_phong → PHONG_CHIEU.ma_phong` | `1 : 1..N` | CONFLICT về số con tối thiểu. Dự thảo FK cho phép phòng chưa có ghế. Duyệt kiểm khi mở bán/phòng hoạt động. |
| `SUAT_CHIEU.ma_phim → PHIM.ma_phim` | `1 : 0..N` | MATCH sau ánh xạ. |
| `SUAT_CHIEU.ma_phong → PHONG_CHIEU.ma_phong` | `1 : 0..N` | MATCH sau ánh xạ. |
| `DON_DAT_VE.ma_nguoi_dung → NGUOI_DUNG.ma_nguoi_dung` | `1 : 0..N` | MATCH sau ánh xạ. |
| `DON_DAT_VE.ma_suat → SUAT_CHIEU.ma_suat` | `1 : 0..N` | MATCH sau ánh xạ, một suất/đơn. |
| `DON_DAT_VE.ma_giam_gia → MA_GIAM_GIA.ma_giam_gia` | `0..1 : 0..N` | MATCH sau ánh xạ, tối đa một mã/đơn, có thể không có. |
| `DON_DAT_VE.ma_danh_gia → DANH_GIA.ma_danh_gia` | `1 : 0..N` | MISSING ở dự thảo. Nét đến cạnh đơn nằm ngang hàng dòng giảm giá nhưng phía đối diện đường mã giảm. Ký hiệu và nhãn FK cho thấy quan hệ với đánh giá. Duyệt tính bắt buộc hoặc bỏ FK. |
| `CHI_TIET_GHE.ma_don → DON_DAT_VE.ma_don` | `1 : 1..N` | CONFLICT vật lý. FK ghép đơn/suất trong dự thảo. Transaction phải tạo ít nhất một ghế để giữ đúng số con tối thiểu. |
| `CHI_TIET_GHE.ma_ghe → GHE.ma_ghe` | `1 : 0..N` | CONFLICT vật lý. Thêm phòng vào FK ghép và UK vị trí/khóa ghế. |
| `CHI_TIET_GHE.ma_suat → SUAT_CHIEU.ma_suat` | `1 : 0..N` | CONFLICT vật lý. Thêm phòng vào FK ghép. |
| `CHI_TIET_COMBO.ma_don → DON_DAT_VE.ma_don` | Đầu chi tiết `0..N`. Đầu đơn UNVERIFIED do nét dọc đi qua đường đơn–vé và không có ký hiệu đầu cha riêng. | Cùng cột FK sau ánh xạ. Dự thảo chọn `1 : 0..N`, chờ xác nhận đầu cha. |
| `CHI_TIET_COMBO.ma_combo → COMBO.ma_combo` | `1 : 0..N` | MATCH sau ánh xạ. PK ghép giữ một dòng combo theo đơn. |
| `THANH_TOAN.ma_don → DON_DAT_VE.ma_don` | Đầu thanh toán `0..N`. Đầu đơn UNVERIFIED do cùng nét dọc đi qua đường đơn–vé, không có ký hiệu đầu cha riêng. | Cùng cột FK sau ánh xạ. Dự thảo chọn `1 : 0..N`, chờ xác nhận đầu cha. |
| `VE_XEM_PHIM.ma_don → DON_DAT_VE.ma_don` | `1 : 0..N` | MISSING FK trực tiếp. Dự thảo đi qua dòng ghế để truy ra đơn. |
| `VE_XEM_PHIM.id_chi_tiet_ghe → CHI_TIET_GHE.id_chi_tiet_ghe` | — | PROPOSED `1 : 0..1`, PK–UK giúp một vé mỗi dòng ghế. |
| `VE_XEM_PHIM.id_nguoi_soat → NGUOI_DUNG.id_nguoi_dung` | — | PROPOSED `0..1 : 0..N` để ghi nhận nhân viên soát. |

Có 15 quan hệ đọc được lực lượng ở hai đầu. Ba quan hệ cần xác nhận các đầu chưa thấy hoặc không tách rõ ở bảng trên. Bản dự thảo và ERD cùng có 18 FK nhưng bỏ hai FK và đề xuất hai FK khác, đồng thời thay ba FK chi tiết ghế bằng khóa ghép.

**UK.** Ảnh đánh dấu bốn UK `NGUOI_DUNG.email`, `DON_DAT_VE.ma_dat_ve`, `MA_GIAM_GIA.ma_code` và `VE_XEM_PHIM.ma_qr`. Dự thảo giữ email và QR, giữ tính duy nhất của mã giảm dưới tên `ma`, thiếu UK mã đặt vé. 16 UK dự thảo còn lại gồm 14 ràng buộc duy nhất mới và hai UK kế thừa tính duy nhất của PK gốc dưới vai trò khóa khác (`CHI_TIET_GHE` đơn/ghế và `VE_XEM_PHIM.ma_ve`). Các cặp UK của từng bảng có ở phần dưới.

## Disposition chốt 3.1C

`KEEP` giữ tên/cột gốc, `RESTORE` khôi phục trường bị thiếu trong dự thảo, `RENAME` dùng lại tên ERD khi ánh xạ cùng vai trò, `ADD` thêm dữ liệu cần cho quyết định nghiệp vụ và `REJECT` loại đề xuất khỏi baseline. **23 KEEP + 16 RESTORE + 50 RENAME + 10 ADD = 99 cột.** Trong 33 cột dự thảo ngoài ERD có 9 ADD và 24 REJECT. Cột ADD thứ 10 là `VE_XEM_PHIM.ma_ghe` để dùng đúng PK ghép gốc theo D-08. Cả 89 cột ERD đều có mặt. `ma_ve` thuộc KEEP vì schema giữ vai trò PK của ERD.

- Chủ dự án xác nhận `DANH_GIA.ma_nguoi_dung → NGUOI_DUNG`, `THANH_TOAN.ma_don → DON_DAT_VE` và `CHI_TIET_COMBO.ma_don → DON_DAT_VE`. Đây là căn cứ phê duyệt bổ sung. Phần đối chiếu ảnh ở trên vẫn ghi chính xác đầu nối chưa đọc rõ.
- `DON_DAT_VE.ma_danh_gia` là FK nullable theo D-08, nên có 0..1 đánh giá/đơn và 0..N đơn/đánh giá. Service chỉ gắn đánh giá hợp lệ của đúng khách và phim sau suất. FK giữ liên kết, service kiểm điều kiện xuyên bảng.
- FK vé–đơn được giữ nguyên. FK vé–dòng ghế dùng `(ma_don, ma_ghe)` và UK cùng cặp để mỗi dòng ghế có tối đa một vé. PK vé `ma_ve` và UK `ma_qr` giữ nguyên. PK `CHI_TIET_GHE(ma_don, ma_ghe)` giữ nguyên, ba FK tương ứng của chi tiết ghế dùng khóa ghép phục vụ D-05.
- UK vị trí ghế, người/phim, hai UK thanh toán và UK ghế đang chiếm bổ sung theo D-04 đến D-08. Kiểu, CHECK, index, FK actions và cardinality triển khai nằm ở [từ điển đã chốt](DATA_DICTIONARY.md).

Các khuyến nghị và trạng thái của phần 3.1B phía trên là lịch sử. Bảng sau là căn cứ đặt tên và thành phần triển khai.

## Chi tiết từng bảng và thuộc tính

### 1. `NGUOI_DUNG`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_nguoi_dung` | `id_nguoi_dung` | CONFLICT | RENAME | `ma_nguoi_dung` | Khôi phục tên theo D-01. |
| `ho_ten` | `ho_ten` | MATCH | KEEP | `ho_ten` | Giữ tên ERD. |
| `email` | `email` | MATCH | KEEP | `email` | Giữ tên ERD. |
| `so_dien_thoai` | — | MISSING | RESTORE | `so_dien_thoai` | Khôi phục trường liên hệ. |
| `ngay_sinh` | — | MISSING | RESTORE | `ngay_sinh` | Giữ trường ngày sinh, cho phép chưa cung cấp. |
| `mat_khau_ma_hoa` | `mat_khau_hash` | CONFLICT | RENAME | `mat_khau_ma_hoa` | D-03 lưu hash PHP dưới tên ERD. |
| `vai_tro` | `vai_tro` | MATCH | KEEP | `vai_tro` | Giữ tên ERD. |
| `bi_khoa` | `trang_thai` | CONFLICT | RENAME | `bi_khoa` | D-03 giữ cờ khóa gốc. |
| — | `tao_luc` | PROPOSED | REJECT | — | ERD không cần mốc tạo tài khoản để thực hiện D-03. |

### 2. `PHIM`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_phim` | `id_phim` | CONFLICT | RENAME | `ma_phim` | Khôi phục tên theo D-01. |
| `ten_phim` | `ten_phim` | MATCH | KEEP | `ten_phim` | Giữ tên ERD. |
| `thoi_luong` | `thoi_luong_phut` | CONFLICT | RENAME | `thoi_luong` | Khôi phục tên theo D-01. |
| `ngay_khoi_chieu` | `ngay_khoi_chieu` | MATCH | KEEP | `ngay_khoi_chieu` | Giữ tên ERD. |
| `gioi_han_tuoi` | `phan_loai` | CONFLICT | RENAME | `gioi_han_tuoi` | Khôi phục tên theo D-01. |
| `dao_dien` | — | MISSING | RESTORE | `dao_dien` | Khôi phục thông tin Catalog. |
| `dien_vien` | — | MISSING | RESTORE | `dien_vien` | Khôi phục thông tin Catalog. |
| `mo_ta` | `mo_ta` | MATCH | KEEP | `mo_ta` | Giữ tên ERD. |
| `poster` | `poster_url` | CONFLICT | RENAME | `poster` | Khôi phục tên theo D-01. |
| `trailer` | — | MISSING | RESTORE | `trailer` | Khôi phục đường dẫn trailer. |
| `trang_thai` | `trang_thai` | MATCH | KEEP | `trang_thai` | Giữ tên ERD. |
| `ngay_ket_thuc` | — | MISSING | RESTORE | `ngay_ket_thuc` | Giữ mốc kết thúc cấp phim. |

### 3. `THE_LOAI`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_the_loai` | `id_the_loai` | CONFLICT | RENAME | `ma_the_loai` | Khôi phục tên theo D-01. |
| `ten_the_loai` | `ten_the_loai` | MATCH | KEEP | `ten_the_loai` | Giữ tên ERD. |

### 4. `PHIM_THE_LOAI`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_phim` | `id_phim` | CONFLICT | RENAME | `ma_phim` | Khôi phục tên theo D-01. |
| `ma_the_loai` | `id_the_loai` | CONFLICT | RENAME | `ma_the_loai` | Khôi phục tên theo D-01. |

### 5. `DANH_GIA`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_danh_gia` | `id_danh_gia` | CONFLICT | RENAME | `ma_danh_gia` | Khôi phục tên theo D-01. |
| `ma_nguoi_dung` | `id_nguoi_dung` | CONFLICT | RENAME | `ma_nguoi_dung` | Khôi phục tên theo D-01. |
| `ma_phim` | `id_phim` | CONFLICT | RENAME | `ma_phim` | Khôi phục tên theo D-01. |
| `so_sao` | `diem` | CONFLICT | RENAME | `so_sao` | Khôi phục tên theo D-01. |
| `binh_luan` | `noi_dung` | CONFLICT | RENAME | `binh_luan` | Khôi phục tên theo D-01. |
| `ngay_tao` | `tao_luc` | CONFLICT | RENAME | `ngay_tao` | Khôi phục tên theo D-01. |
| — | `trang_thai` | PROPOSED | REJECT | — | D-08 yêu cầu đánh giá hợp lệ, chưa có yêu cầu kiểm duyệt theo trạng thái. |
| — | `sua_luc` | PROPOSED | REJECT | — | Không cần mốc chỉnh sửa cho quy tắc đánh giá MVP. |

### 6. `PHONG_CHIEU`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_phong` | `id_phong_chieu` | CONFLICT | RENAME | `ma_phong` | Khôi phục tên theo D-01. |
| `ten_phong` | `ten_phong` | MATCH | KEEP | `ten_phong` | Giữ tên ERD. |
| `so_hang` | — | MISSING | RESTORE | `so_hang` | Giữ thông tin sơ đồ thiết kế. |
| `so_ghe_moi_hang` | — | MISSING | RESTORE | `so_ghe_moi_hang` | Giữ thông tin sơ đồ thiết kế. |
| — | `trang_thai` | PROPOSED | REJECT | — | D-04 dùng khóa dòng phòng và trạng thái suất. |

### 7. `GHE`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_ghe` | `id_ghe` | CONFLICT | RENAME | `ma_ghe` | Khôi phục tên theo D-01. |
| `ma_phong` | `id_phong_chieu` | CONFLICT | RENAME | `ma_phong` | Khôi phục tên theo D-01. |
| `hang_ghe` | `hang_ghe` | MATCH | KEEP | `hang_ghe` | Giữ tên ERD. |
| `so_ghe` | `so_ghe` | MATCH | KEEP | `so_ghe` | Giữ tên ERD. |
| `loai_ghe` | — | MISSING | RESTORE | `loai_ghe` | Giữ loại ghế, dùng giá suất để bán MVP. |
| — | `trang_thai` | PROPOSED | REJECT | — | D-04/D-05 dùng sơ đồ GHE và trạng thái chiếm chỗ ở chi tiết. |

### 8. `SUAT_CHIEU`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_suat` | `id_suat_chieu` | CONFLICT | RENAME | `ma_suat` | Khôi phục tên theo D-01. |
| `ma_phim` | `id_phim` | CONFLICT | RENAME | `ma_phim` | Khôi phục tên theo D-01. |
| `ma_phong` | `id_phong_chieu` | CONFLICT | RENAME | `ma_phong` | Khôi phục tên theo D-01. |
| `gio_bat_dau` | `bat_dau` | CONFLICT | RENAME | `gio_bat_dau` | Khôi phục tên theo D-01. |
| `gio_ket_thuc` | `ket_thuc` | CONFLICT | RENAME | `gio_ket_thuc` | Khôi phục tên theo D-01. |
| `dinh_dang` | — | MISSING | RESTORE | `dinh_dang` | Giữ định dạng suất. |
| `gia_ve` | `gia_ve` | MATCH | KEEP | `gia_ve` | Giữ tên ERD. |
| `trang_thai` | `trang_thai` | MATCH | KEEP | `trang_thai` | Giữ tên ERD. |

### 9. `DON_DAT_VE`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_don` | `id_don_dat_ve` | CONFLICT | RENAME | `ma_don` | Khôi phục tên theo D-01. |
| `ma_nguoi_dung` | `id_nguoi_dung` | CONFLICT | RENAME | `ma_nguoi_dung` | Khôi phục tên theo D-01. |
| `ma_suat` | `id_suat_chieu` | CONFLICT | RENAME | `ma_suat` | Khôi phục tên theo D-01. |
| `ma_giam_gia` | `id_ma_giam_gia` | CONFLICT | RENAME | `ma_giam_gia` | Khôi phục tên theo D-01. |
| `ma_danh_gia` | — | MISSING | RESTORE | `ma_danh_gia` | D-08 giữ nullable, cùng chủ đơn/phim và sau suất. |
| `ma_dat_ve` | — | MISSING | RESTORE | `ma_dat_ve` | D-01 giữ mã đặt vé và UK. |
| `tong_tien` | `tong_thanh_toan` | CONFLICT | RENAME | `tong_tien` | D-06 chốt tổng ròng sau giảm giá vé. |
| `trang_thai` | `trang_thai` | MATCH | KEEP | `trang_thai` | Giữ tên ERD. |
| `ngay_tao` | `tao_luc` | CONFLICT | RENAME | `ngay_tao` | Khôi phục tên theo D-01. |
| — | `khoa_yeu_cau` | PROPOSED | REJECT | — | D-05 cần retry có giới hạn cho deadlock đã rollback. Không yêu cầu một khóa booking riêng. |
| — | `hash_yeu_cau` | PROPOSED | REJECT | — | Không chọn cặp khóa/hash idempotency booking của dự thảo. |
| — | `tong_tien_ve` | PROPOSED | REJECT | — | Subtotal vé tính từ snapshot CHI_TIET_GHE.gia. |
| — | `tong_tien_combo` | PROPOSED | REJECT | — | Subtotal combo tính từ snapshot CHI_TIET_COMBO.gia × so_luong. |
| — | `tien_giam` | PROPOSED | ADD | `tien_giam` | D-06 chốt số giảm tiền vé để kiểm tổng và lưu lịch sử độc lập cấu hình mã. |
| — | `giu_den` | PROPOSED | ADD | `giu_den` | D-05 giữ mốc hết hạn phía server để nhả ghế và đếm quota đang giữ. |
| — | `xac_nhan_luc` | PROPOSED | REJECT | — | D-07 dùng mốc ngay_thanh_toan của lần thử được chấp nhận. |

### 10. `CHI_TIET_GHE`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_don` | `id_don_dat_ve` | CONFLICT | RENAME | `ma_don` | Khôi phục tên theo D-01. |
| `ma_ghe` | `id_ghe` | CONFLICT | RENAME | `ma_ghe` | Giữ thành phần PK ghép gốc. |
| `ma_suat` | `id_suat_chieu` | CONFLICT | RENAME | `ma_suat` | Khôi phục tên theo D-01. |
| `gia` | `don_gia` | CONFLICT | RENAME | `gia` | D-06 giữ giá VND theo vai trò của bảng. |
| — | `id_chi_tiet_ghe` | PROPOSED | REJECT | — | D-01/D-05 giữ PK ghép (ma_don, ma_ghe). |
| — | `id_phong_chieu` | PROPOSED | ADD | `ma_phong` | D-05 thêm dưới tên ma_phong để hai FK ghép kiểm phòng. |
| — | `trang_thai` | PROPOSED | ADD | `trang_thai` | D-05/D-07 giữ lịch sử và nhả chỗ khi hết hạn, hủy hoặc hoàn. |
| — | `khoa_ghe` | PROPOSED | ADD | `khoa_ghe` | D-05 cột sinh giúp UK áp cho HELD/SOLD và cho phép nhiều lịch sử RELEASED. |

### 11. `COMBO`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_combo` | `id_combo` | CONFLICT | RENAME | `ma_combo` | Khôi phục tên theo D-01. |
| `ten_combo` | `ten_combo` | MATCH | KEEP | `ten_combo` | Giữ tên ERD. |
| `mo_ta` | `mo_ta` | MATCH | KEEP | `mo_ta` | Giữ tên ERD. |
| `gia` | `gia_combo` | CONFLICT | RENAME | `gia` | D-06 giữ giá VND theo vai trò của bảng. |
| `hinh_anh` | — | MISSING | RESTORE | `hinh_anh` | Giữ đường dẫn ảnh combo. |
| `hoat_dong` | `trang_thai` | CONFLICT | RENAME | `hoat_dong` | Giữ cờ hoạt động gốc. |

### 12. `CHI_TIET_COMBO`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_don` | `id_don_dat_ve` | CONFLICT | RENAME | `ma_don` | Khôi phục tên theo D-01. |
| `ma_combo` | `id_combo` | CONFLICT | RENAME | `ma_combo` | Khôi phục tên theo D-01. |
| `so_luong` | `so_luong` | MATCH | KEEP | `so_luong` | Giữ tên ERD. |
| `gia` | `don_gia` | CONFLICT | RENAME | `gia` | D-06 giữ giá VND theo vai trò của bảng. |
| — | `ten_combo_luc_dat` | PROPOSED | REJECT | — | D-06 chỉ yêu cầu snapshot giá. Tên có sẵn trong COMBO. |

### 13. `MA_GIAM_GIA`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_giam_gia` | `id_ma_giam_gia` | CONFLICT | RENAME | `ma_giam_gia` | Khôi phục tên theo D-01. |
| `ma_code` | `ma` | CONFLICT | RENAME | `ma_code` | Giữ mã gốc và UK. |
| `loai_giam` | `loai_giam` | MATCH | KEEP | `loai_giam` | Giữ tên ERD. |
| `gia_tri_giam` | `gia_tri` | CONFLICT | RENAME | `gia_tri_giam` | Khôi phục tên theo D-01. |
| `han_su_dung` | `ket_thuc` | CONFLICT | RENAME | `han_su_dung` | D-06 dùng mốc hết hạn UTC, loại trừ đầu mút. |
| `so_lan_toi_da` | `gioi_han_luot` | CONFLICT | RENAME | `so_lan_toi_da` | D-06 dùng hạn mức tổng. |
| `hoat_dong` | `trang_thai` | CONFLICT | RENAME | `hoat_dong` | Giữ cờ hoạt động gốc. |
| — | `giam_toi_da` | PROPOSED | REJECT | — | D-06 giới hạn mức giảm bằng subtotal vé, không có thêm một trần chiến dịch. |
| — | `don_toi_thieu` | PROPOSED | REJECT | — | D-06 không đặt giá trị đơn tối thiểu. |
| — | `bat_dau` | PROPOSED | REJECT | — | D-06 dùng cờ hoạt động và han_su_dung ở ERD. |
| — | `gioi_han_moi_nguoi` | PROPOSED | REJECT | — | D-06 quota là quota tổng. |

### 14. `THANH_TOAN`

Phần dưới ghi nhận đối chiếu ERD gốc. Quan hệ và khóa bổ sung cho đối soát thanh toán hiện nằm trong [ERD VC-009](erd/payment-009.md).

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_thanh_toan` | `id_thanh_toan` | CONFLICT | RENAME | `ma_thanh_toan` | Khôi phục tên theo D-01. |
| `ma_don` | `id_don_dat_ve` | CONFLICT | RENAME | `ma_don` | Khôi phục tên theo D-01. |
| `phuong_thuc` | — | MISSING | RESTORE | `phuong_thuc` | D-07 phân biệt MOCK và INTERNAL. |
| `so_tien` | `so_tien` | MATCH | KEEP | `so_tien` | Giữ tên ERD. |
| `trang_thai` | `trang_thai` | MATCH | KEEP | `trang_thai` | Giữ tên ERD. |
| `ngay_thanh_toan` | — | MISSING | RESTORE | `ngay_thanh_toan` | D-07 mốc xác nhận được chấp nhận, giữ khi hoàn. |
| — | `nha_cung_cap` | PROPOSED | REJECT | — | D-07 chỉ mô phỏng, giữ phuong_thuc của ERD. |
| — | `ma_yeu_cau` | PROPOSED | REJECT | — | D-07 dùng ma_thanh_toan hiện có làm định danh lần thử và replay. |
| — | `ma_giao_dich_nha_cung_cap` | PROPOSED | REJECT | — | D-07 chưa tích hợp cổng thật. |
| — | `so_tien_nhan` | PROPOSED | ADD | `so_tien_nhan` | D-07 giữ số tiền kết quả để đối soát sai tiền hoặc đến muộn và hoàn mô phỏng. |
| — | `tien_te_nhan` | PROPOSED | REJECT | — | D-06/D-07 chỉ dùng VND. |
| — | `tao_luc` | PROPOSED | REJECT | — | D-07 dùng cap_nhat_luc để tìm lần thử treo và ngay_thanh_toan cho mốc chấp nhận. |
| — | `cap_nhat_luc` | PROPOSED | ADD | `cap_nhat_luc` | D-07/D-09 cần mốc trạng thái đối soát cho cả PENDING, REVIEW_REQUIRED và REFUNDED. |
| — | `khoa_dang_xu_ly` | PROPOSED | ADD | `khoa_dang_xu_ly` | D-07 giới hạn một lần thử PENDING trên một đơn bằng UK. |
| — | `khoa_thanh_cong` | PROPOSED | ADD | `khoa_thanh_cong` | D-07 ghi nhận chỉ một lần được chấp nhận kể cả sau hoàn toàn bộ. |

### 15. `VE_XEM_PHIM`

| Cột ERD | Cột dự thảo | Đối chiếu 3.1B | Disposition | Cột cuối | Căn cứ |
| --- | --- | --- | --- | --- | --- |
| `ma_ve` | `ma_ve` | CONFLICT | KEEP | `ma_ve` | Giữ vai trò PK gốc theo D-01. |
| `ma_don` | — | MISSING | RESTORE | `ma_don` | D-01 giữ FK riêng đến đơn; D-08 dùng lại trong FK ghép với ghế. |
| `ma_qr` | `ma_qr` | MATCH | KEEP | `ma_qr` | Giữ tên ERD. |
| `trang_thai` | `trang_thai` | MATCH | KEEP | `trang_thai` | Giữ tên ERD. |
| `ngay_phat_hanh` | `phat_hanh_luc` | CONFLICT | RENAME | `ngay_phat_hanh` | Khôi phục tên theo D-01. |
| `ngay_su_dung` | `su_dung_luc` | CONFLICT | RENAME | `ngay_su_dung` | Khôi phục tên theo D-01. |
| — | `id_ve_xem_phim` | PROPOSED | REJECT | — | D-01 giữ PK ma_ve. |
| — | `id_chi_tiet_ghe` | PROPOSED | REJECT | — | D-08 liên kết qua (ma_don, ma_ghe) của PK ghép gốc. |
| — | `id_nguoi_soat` | PROPOSED | REJECT | — | D-03/D-08 áp quyền qua Auth. Dữ liệu cần cho soát một lần là trạng thái và ngày sử dụng. |
| — | — | — | ADD | `ma_ghe` | D-08 ghép với `ma_don` để tham chiếu và khóa duy nhất dòng ghế. |
