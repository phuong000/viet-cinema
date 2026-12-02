# Ràng buộc và giao dịch database

**3.1C APPROVED · SQL 3.2.** Tài liệu đặc tả SQL và hợp đồng service cho các chức năng triển khai sau. Áp dụng đúng tên cột của [từ điển](DATA_DICTIONARY.md). Nhóm đã chốt [D-01 đến D-09](DATABASE_DECISION_MATRIX.md).

| Bất biến | Schema MySQL | Service và transaction |
| --- | --- | --- |
| Identity và phân quyền | UK email, CHECK email chuẩn, vai trò và cờ khóa | Auth trim/lowercase, kiểm cú pháp và `password_hash`/`password_verify`. Tài khoản khóa bị từ chối đăng nhập/thao tác. Chỉ ADMIN hoặc quyền cụ thể đã cấp được quản lý/soát. |
| Lịch và phòng | FK phòng/phim, UK vị trí ghế, CHECK thứ tự giờ | HUY khóa phòng trước khi kiểm giao lịch và đệm 15 phút. |
| Ghế và giữ chỗ | Ba FK ghép kiểm đơn/suất/phòng/ghế. UK marker chiếm chỗ theo suất/ghế. | QUY kiểm hết hạn dưới khóa. Chuyển trạng thái toàn đơn và toàn bộ ghế cùng transaction. |
| Snapshot và quota | Cột `gia` chi tiết, `tien_giam`/`tong_tien` của đơn, CHECK miền tiền và quota | Tính tiền VND phía server, giảm riêng subtotal vé, giữ quota dưới khóa mã. |
| Thanh toán | PK lần thử, UK marker pending/đã chấp nhận và CHECK kết quả | Dùng tham chiếu bền vững, kiểm số tiền/đơn, tạo vé hoặc đối soát trong transaction. |
| Vé | PK mã vé, UK QR và dòng ghế, CHECK mốc sử dụng, FK trực tiếp đơn và FK ghép chi tiết ghế | Phát đúng một vé mỗi ghế đã bán. Soát có điều kiện. Hoàn hợp lệ vô hiệu tất cả vé chưa sử dụng. |
| Đánh giá | UK người/phim, CHECK 1–5, FK đánh giá nullable ở đơn | Xác minh chủ đơn, phim, giờ kết thúc, vé còn hợp lệ rồi gắn đánh giá cùng transaction. |
| Lịch sử | FK RESTRICT, cascade chỉ bảng liên kết phân loại | Ưu tiên khóa tài khoản và cập nhật trạng thái. Không xóa tự động đơn, vé, lần thanh toán hoặc suất có đơn. |

## Quy tắc khóa và mốc giờ

1. Dùng PDO prepared statements, một PDO chung cho mọi model trong cùng transaction. Với đường ghi đồng thời dùng `READ COMMITTED` và locking reads tại các điểm kiểm, session UTC. Controller chuyển identity tin cậy, service điều phối transaction.
2. Thứ tự khóa chung là phòng → suất → tài khoản cần kiểm → mã giảm → combo → đơn → chi tiết ghế/combo → thanh toán → vé → đánh giá. Bỏ qua nhóm không cần dùng. Khi có nhiều hàng cùng nhóm, khóa theo PK tăng dần. Đọc sơ bộ chỉ để nhận diện khóa, sau đó đọc lại điều kiện dưới khóa. HUY và QUY dùng cùng điểm đồng bộ phòng.
3. Lấy mốc UTC từ DB sau khi lấy các khóa liên quan, dùng cùng mốc trong một quyết định và các ghi đi kèm. Tại đúng deadline giữ ghế, suất bắt đầu hoặc thời hạn mã, mốc giới hạn đã tới. Khi giao dịch thất bại, rollback toàn bộ. Retry tối đa ba lần tổng cộng với backoff/jitter sau deadlock hoặc lock timeout đã được rollback. Với kết quả commit chưa rõ, đọc lại theo định danh đã biết trước khi quyết định retry.
4. Ghi log mã lỗi, định danh kỹ thuật cần thiết và trạng thái. Loại mật khẩu/hash, credential, email, token QR và nội dung người dùng. Giữ lock đến commit và để thao tác ngoài transaction sau commit.

## Lịch chiếu, phòng và ghế

- Mỗi lần tạo hoặc sửa lịch, khóa dòng `PHONG_CHIEU` bằng `FOR UPDATE` trước khi kiểm. Chuyển phòng khóa cả phòng cũ/mới theo thứ tự từ điển của ID dạng chuỗi. Đọc lại suất và bỏ chính suất cũ khỏi kiểm giao nhau. Tạo suất, chuyển sang phòng mới hoặc lưu suất ở `OPEN` yêu cầu phòng đích `ACTIVE`.
- Đổi trạng thái phòng dùng cùng khóa với tạo suất và giữ ghế. Phòng `INACTIVE` hoặc `MAINTENANCE` ẩn các suất khỏi lịch công khai và chặn hold mới. Suất và lịch sử giữ nguyên. Hold còn hạn tiếp tục checkout theo quy tắc cũ. Khi phòng về `ACTIVE`, các suất tương lai còn `OPEN` có thể tiếp tục bán.
- Dùng khoảng `[gio_bat_dau, gio_ket_thuc + 15 phút)`. Hai suất cùng phòng xung đột khi đầu khoảng cũ bé hơn cuối khoảng mới và đầu khoảng mới bé hơn cuối khoảng cũ. Đúng 15 phút đệm được phép. Những bản ghi khác `CANCELLED` chiếm lịch, kể cả `DRAFT` đã có phòng và hai mốc giờ.
- HUY giữ nguyên phim/phòng/giờ nếu có hold hiệu lực hoặc đã có giao dịch xác nhận/hoàn lịch sử. FK ghép tiếp tục bảo vệ phòng của suất và ghế khi đã có dòng chi tiết, kể cả lịch sử đã nhả. Không hủy lịch có hold hiệu lực hoặc vé đã bán còn hiệu lực. `CLOSED` dừng hold mới, hold hiện hữu có thể được xác nhận hợp lệ trước deadline. Lịch với bất kỳ đơn nào được giữ để truy vết.
- Service kiểm phim công bố có ít nhất một thể loại, phòng mở bán có ít nhất một ghế, và một đơn giữ có ít nhất một dòng ghế. Kiểm vị trí ghế bằng UK `(ma_phong, hang_ghe, so_ghe)` sau chuẩn hóa hàng ghế. Lớp hiển thị chuyển UTC sang `Asia/Ho_Chi_Minh`.

## Giữ, nhả và đặt lại

1. Đọc khả dụng theo suất: `SOLD` chiếm chỗ, `HELD` chiếm khi đơn còn hạn. Đây là ảnh chụp. QUY khóa phòng/suất và kiểm lại trạng thái, ghế phải cùng phòng.
2. Đơn có đúng một suất. Server tính `giu_den = min(ngay_tao + 10 phút, gio_bat_dau)`, bằng mốc UTC nhất quán, giữ đến trước giá trị đó. Sau khi khóa phòng và suất, xác minh phòng `ACTIVE`, suất `OPEN` chưa bắt đầu, danh sách ghế có ít nhất một ID và các ID phân biệt.
3. Dưới khóa phòng/suất, đọc các hold cũ chạm tới ghế được chọn, gồm cả hold còn hạn trong lúc chờ khóa. Gom các mã giảm của hold liên quan và mã mới rồi khóa theo thứ tự. Khi hold cũ đã đến hạn, đổi đơn `EXPIRED` và toàn bộ chi tiết ghế thành `RELEASED`; thực hiện cùng quy trình dù do hold mới, tác vụ dọn hạn hoặc kết quả thanh toán muộn. Hủy hợp lệ trước hạn chuyển `CANCELLED` và nhả toàn bộ. Tác vụ dọn hạn có thể quét theo index và dùng lại service, đọc lại dưới khóa trước khi chuyển.
4. `CHI_TIET_GHE` giữ PK ghép `(ma_don, ma_ghe)`. FK `(ma_don, ma_suat)` vào đơn, `(ma_suat, ma_phong)` vào suất và `(ma_ghe, ma_phong)` vào ghế chứng minh cả ba đối chiếu cùng lúc. Marker `khoa_ghe = 1` cho `HELD/SOLD`, còn `RELEASED` sinh NULL. UK `(ma_suat, ma_ghe, khoa_ghe)` cho phép lịch sử nhiều đơn đã nhả và giữ tối đa một đơn đang chiếm. Cột sinh cập nhật theo trạng thái, hết thời gian tự thân không đổi trạng thái lưu.
5. Ghi toàn bộ đơn, ghế, combo và snapshot trong một transaction. Ghế có xung đột hoặc dữ liệu đổi thì rollback cả yêu cầu. `ma_dat_ve` là mã công khai duy nhất. Retry deadlock của cùng thao tác tái dùng định danh đã sinh và đánh giá lại dữ liệu. [Index duy nhất và NULL của MySQL](https://dev.mysql.com/doc/refman/8.0/en/create-index.html) · [Locking reads](https://dev.mysql.com/doc/refman/8.0/en/innodb-locking-reads.html)

| Trạng thái đơn | Ghế sau commit | Quota mã |
| --- | --- | --- |
| HELD | HELD | Tính nếu hiện tại trước `giu_den` |
| CONFIRMED | SOLD | Tính một lượt |
| EXPIRED hoặc CANCELLED | RELEASED | Trả lượt |
| REFUNDED | RELEASED | Trả lượt |

## Giá VND và mã giảm

- Với giá ghế nguồn từ suất và combo đang bán, giữ `CHI_TIET_GHE.gia` và `CHI_TIET_COMBO.gia` theo đơn giá lúc đặt. Dữ liệu đầu vào chỉ chứa ID, số lượng và mã. Sau chốt, đổi giá nguồn không sửa dòng cũ. Tính subtotal vé từ tổng giá ghế và subtotal combo từ tổng `gia × so_luong`.
- Mỗi đơn áp tối đa một mã. `FIXED` giảm số VND nguyên, `PERCENT` dùng tỷ lệ tối đa hai chữ số lẻ, làm tròn **half-up** đến đồng trên subtotal vé. Ví dụ vé 10.001 đồng giảm 50% cho 5.001 đồng giảm. Giới hạn số giảm từ 0 đến subtotal vé. `tong_tien = subtotal vé − tien_giam + subtotal combo`. Kiểm phép tính và giới hạn cột trước ghi. Đơn 0 đồng đi qua lần xác nhận `INTERNAL` mang số tiền 0.
- Khóa dòng `MA_GIAM_GIA` trước khi kiểm `hoat_dong = 1`, `now < han_su_dung` và đếm quota tổng. Tính đơn `CONFIRMED` và `HELD` còn hạn với mốc DB chung. Hết hạn, hủy và hoàn hợp lệ giải phóng lượt. Giữ snapshot cho hold vẫn hợp lệ, kể cả giá hoặc cấu hình mã được sửa sau khi giữ. Mọi tác vụ thay đổi quota, gồm đổi hạn mức, dùng cùng khóa dòng mã và đọc lại.
- Hạn mức tiếp tục đếm đơn đã xác nhận dù suất đã qua, đến khi có hoàn hợp lệ. Đơn hết hạn không chiếm quota ngay cả khi tác vụ dọn chưa ghi trạng thái. CHECK chỉ kiểm tiền trên từng hàng, service chịu trách nhiệm công thức từ nhiều dòng và số lượt đồng thời.

## Thanh toán mô phỏng và hoàn toàn bộ

Checkout chỉ ghi thông tin người đặt khi chủ đơn còn giữ ghế hợp lệ. Snapshot, combo và tổng tiền cùng commit trong transaction cập nhật đơn. Thanh toán kiểm tra lại snapshot đã lưu dưới khóa đơn trước khi ghi giao dịch mới. Đơn đã xác nhận vẫn trả kết quả khi gửi lại, kể cả đơn cũ chưa có snapshot.

1. Chỉ dùng `MOCK` trong dev/test hoặc `INTERNAL` xác nhận đơn 0 đồng. Một đơn có nhiều lần thử, PK `ma_thanh_toan` là định danh replay. Dưới khóa đơn, dùng lại lần `PENDING` đang có. Tạo lần mới chỉ khi đơn còn `HELD` hiệu lực, lần cũ không còn khả năng chấp nhận và không có đối soát mở. UK marker giới hạn một lần `PENDING`.
2. Khi nhận kết quả, xác thực kênh mô phỏng do server kiểm soát, đọc lại đúng đơn dưới khóa và đối chiếu số tiền. Cùng lần thử và cùng kết quả trả trạng thái đã lưu, không phát vé lại. Kết quả sai thứ tự không hạ cấp `SUCCESS` hoặc `REFUNDED`. Với thất bại cuối `PENDING → FAILED`. Với khoản mô phỏng đến muộn, sai số tiền, đơn không còn hold hiệu lực hoặc xung đột, ghi `REVIEW_REQUIRED` và `so_tien_nhan`; giữ mốc chấp nhận NULL và không cấp ghế/vé.
3. Trước deadline server, xác nhận chỉ khi đơn `HELD`, còn ghế `HELD`, số tiền bằng snapshot và lần thử đủ điều kiện. Cùng transaction đặt `SUCCESS` và `ngay_thanh_toan`, chuyển đơn `CONFIRMED`, ghế `SOLD`, phát đúng một vé mỗi ghế. Mốc này giữ nguyên sau hoàn. Marker `khoa_thanh_cong` dựa trên mốc đó nên một đơn từng chấp nhận một lần sẽ không chấp nhận lần thứ hai. Lỗi phát hành rollback tất cả.
4. Quét `PENDING` và `REVIEW_REQUIRED` theo trạng thái/mốc cập nhật để đối soát. ADMIN xác nhận kết quả hoàn được mô phỏng trước khi ghi `REFUNDED` trên giao dịch bất thường. Replay trả kết quả đã ghi. Đơn quá hạn tiếp tục ở trạng thái đã hết hạn/hủy, ghế có thể đã được đặt lại.
5. Hoàn toàn bộ đơn đã xác nhận chỉ do ADMIN. Sau khóa và trước `gio_bat_dau`, kiểm đơn `CONFIRMED`, đúng lần thanh toán đã chấp nhận, mọi vé còn `ISSUED` và không vé nào đã sử dụng. Một transaction chuyển thanh toán `REFUNDED` (giữ `ngay_thanh_toan`, `so_tien_nhan`), đơn `REFUNDED`, toàn bộ vé `VOID`, ghế `RELEASED` và trả quota qua trạng thái đơn dưới khóa mã. Kiểm số hàng và rollback nếu một điều kiện đổi. Kết quả hoàn lặp trả trạng thái đã hoàn.
6. Chốt đối soát bằng trạng thái/mốc và PK lần thử. Trạng thái hoàn đại diện hoàn toàn bộ trong mô phỏng. Hỗ trợ hoàn một phần hoặc cổng thật nằm ngoài MVP.

## Soát vé và đánh giá

- Sinh `ma_ve` bằng 16 byte ngẫu nhiên biểu diễn hex in hoa và `ma_qr` bằng 32 byte ngẫu nhiên lưu raw, hiển thị Base64url. Chỉ đúng chủ đơn hoặc quyền nghiệp vụ được phép đọc QR. FK `(ma_don, ma_ghe)` và UK cùng cặp giữ một vé cho mỗi chi tiết ghế, FK trực tiếp giữ liên kết đơn.
- Soát kiểm quyền ADMIN/quyền rõ ràng, đúng suất, đơn `CONFIRMED`, ghế `SOLD` và vé `ISSUED`. Trong transaction, cập nhật điều kiện `WHERE ma_ve = ? AND trang_thai = 'ISSUED'`, ghi `USED` và mốc sử dụng cùng lúc. Chỉ đúng một hàng thay đổi sau commit mới trả thành công. Soát lại hoặc vé `VOID` bị từ chối. Thứ tự khóa chung bảo đảm soát và hoàn không cùng thành công.
- HUY kiểm người dùng hoạt động, đơn sao khớp `ma_nguoi_dung`, suất đúng `ma_phim`, giờ kết thúc đã qua, đơn `CONFIRMED`, ghế `SOLD` và vé `ISSUED` hoặc `USED`. Vé chưa soát là bằng chứng hợp lệ trong MVP. Cùng transaction tạo `DANH_GIA` và gắn `DON_DAT_VE.ma_danh_gia` nullable vào đơn đã kiểm, không lấy tác giả/phim từ request làm căn cứ. Khi gắn lại cũng kiểm cùng người/phim. FK giữ hàng tham chiếu và UK bảo đảm một đánh giá mỗi cặp, còn kiểm điều kiện giữa các bảng dùng service vì cột phim của đơn suy ra qua suất.
