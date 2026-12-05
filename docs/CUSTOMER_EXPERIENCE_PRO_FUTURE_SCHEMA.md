# Viet Cinema · Đề xuất kỹ thuật cho các tính năng khách hàng mở rộng

Tài liệu này đề xuất phạm vi cần duyệt trước khi phát triển tính năng dùng bảng mới. Luồng giữ ghế, VC-008, thanh toán mô phỏng, vé và đánh giá tiếp tục dùng hợp đồng dữ liệu hiện tại.

## Danh sách yêu thích

- Lưu quan hệ giữa tài khoản và phim, với khóa duy nhất cho mỗi cặp. Ràng buộc khóa ngoại và quy tắc xử lý khi phim được lưu trữ hoặc gỡ khỏi danh mục cần được chốt trong review schema.
- Chỉ chủ tài khoản được thêm, bỏ và đọc danh sách của mình. Giao diện công khai áp dụng cùng điều kiện phim PUBLISHED ở danh mục.
- Kiểm thử chống thao tác lặp, giới hạn truy cập theo chủ tài khoản, CSRF và tình huống phim mất quyền công khai khi đang nằm trong danh sách.

## Thông báo

- Xác định trước những sự kiện có giá trị cho khách, chẳng hạn phát hành vé hoặc thay đổi suất có đơn. Chọn cơ chế giao nhận và thời gian lưu trước khi mở thêm kênh.
- Bản ghi cần xác định người nhận, sự kiện gốc, thời điểm và trạng thái đã đọc. Dùng khóa sự kiện để tạo bản ghi idempotent khi tiến trình được thử lại.
- Quyết định sự đồng ý riêng cho thông báo tiếp thị. Nội dung và liên kết phải tôn trọng quyền sở hữu đơn cùng chính sách lưu thông tin liên hệ.
- Kiểm thử gửi lại, trùng sự kiện, đánh dấu đã đọc từ nhiều thiết bị, phân quyền và xóa dữ liệu theo chính sách đã duyệt.

## Tích điểm

- Định nghĩa sổ giao dịch điểm theo tài khoản và nguồn phát sinh thay vì để giao diện cộng trực tiếp vào số dư. Mỗi đơn chỉ được ghi nhận một lần khi giao dịch đủ điều kiện.
- Chốt việc giao dịch mô phỏng, vé đã dùng, hoàn tiền, hết hạn điểm và khóa tài khoản tác động tới điểm như thế nào. Lưu quyền điều chỉnh và lý do trong bản ghi tương ứng.
- Kiểm thử thanh toán thử lại, hoàn giao dịch, cập nhật đồng thời, tính toán lại số dư và hiển thị lịch sử cho đúng chủ tài khoản.

## Quyết định trước khi tạo migration

Duyệt nghiệp vụ, mô hình dữ liệu, quyền truy cập, lưu trữ và tiêu chí kiểm thử cho từng tính năng. Migration riêng cần có kế hoạch triển khai tương thích với schema 008 và dữ liệu hiện hành.
