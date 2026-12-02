# Viet Cinema · Integration Task Board

| Công việc | Phụ thuộc | Trạng thái |
|---|---|---|
| Baseline và worktree | — | Đã fetch, xác minh commit và checksum, tạo worktree sạch |
| HUY-01 phòng và ghế | Schema canonical | PASS tạo phòng, phân loại ghế, chặn trùng và bảo vệ dữ liệu |
| HUY-02 suất chiếu | Phim, phòng, ghế | PASS tạo/sửa, chặn trùng, lọc và đặt vé |
| HUY-03 đánh giá | Vé, xác thực | PASS điều kiện sau suất, chủ đơn, chống trùng và điểm trung bình |
| QUY-01 chọn suất | HUY-02 | PASS chọn phim/ngày/suất với phòng và giá thật |
| QUY-02 giữ ghế | QUY-01, xác thực | PASS trạng thái ghế, tranh chấp hai worker, hết hạn và giải phóng |
| QUY-03 combo và giảm giá | Schema canonical | PASS CRUD, quota, bảo vệ tham chiếu và tổng tiền server |
| QUY-04 đơn và thanh toán | QUY-02, QUY-03 | PASS thanh toán mô phỏng, lỗi/thử lại, phát lại, hết hạn và hủy |
| QUY-05 vé và QR | QUY-04 | PASS hai vé cho hai ghế, giải mã QR, lịch sử, IDOR và soát vé |
| Admin và doanh thu | HUY, QUY | PASS dashboard, đơn, danh mục, thanh toán và kiểm tra vé |
| Hồi quy và nghiệm thu E2E | Các module | PASS MVC, HTTP, Auth, Catalog, E2E, responsive và Apache |
| Trạng thái phòng độc lập | Migration 007 được duyệt | PASS `ACTIVE / INACTIVE / MAINTENANCE`, chặn giữ ghế/tạo suất, bảo toàn lịch và đơn |
| Diễn tập migration và hồi quy | MySQL biệt lập | PASS checksum 8/8, so sánh 366 hàng cũ, metadata trùng nhau và 58 ca SQL |
| Tranh chấp RC | Hai PHP worker, MySQL | PASS đổi trạng thái và giữ ghế đồng thời, quota khác phòng, thanh toán trùng và thanh toán sau hạn |
| SECURITY BLOCKER OPEN | Bằng chứng thu hồi hoặc xác nhận phạm vi | Chưa có bằng chứng cho commit `15974e9` |

Các lần chạy và lệnh tái lập được ghi trong [FINAL_E2E_TEST_REPORT.md](FINAL_E2E_TEST_REPORT.md).
