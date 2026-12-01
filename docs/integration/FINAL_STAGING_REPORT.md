# Nghiệm thu final release staging

**GO kỹ thuật cho Git index đã stage. HOLD commit, push và merge vào `main`. NO-GO production.** Nghiệm thu local vẫn ở phạm vi 20/20 yêu cầu. Giai đoạn Booking tiếp theo chưa được mở. [Ma trận 20 yêu cầu và hướng dẫn chạy](REQUIREMENT_RELEASE_REPORT.md)

## Git và nguồn

| Hạng mục | Bằng chứng |
| --- | --- |
| Workspace | `E:\viet-cinema-integration`, nhánh `integration/team-v1`, HEAD `485b553e3f0e469956f3a515775095a719cbeab0`. Index ban đầu trống. |
| Remote | `origin` fetch/push `https://github.com/phuong000/viet-cinema.git`. Ref remote `integration/team-v1` là `485b553`. Ref remote `main` là `bd063598beced5d2e9cb28c363a557a5e87d1bff`. Hai HEAD có tree baseline `fb62b04e72c7f1e8f06066dbe3141c63fcb689eb`. |
| Xác minh worktree | `E:\viet-cinema` đang ở `PHUONG`, HEAD `83ad6a9`. `architecture-stabilization` và `unified-integration` dưới `E:\viet-cinema\storage\cache` là hai worktree detached tại `bd06359`. Chúng có index và working tree riêng. Trước lượt này nhánh tích hợp vẫn còn bốn import connector. |
| Chuyển có đối chiếu | Chép chọn lọc 17 file có liên quan từ Unified. 14 file PHP/runner khớp từng byte bản Unified đã dùng kiểm thử. Hai file đã nằm trong manifest cũ là `index.php` và `tests/Integration/http.php`. 37 file runtime/test Core còn lại khớp bản nghiệm thu trước. |
| Biên legacy và PDO | Root, bốn controller, bốn model và các partial header/footer của UI cũ đi qua `legacy/deny-entry-point.php`. Guard trả 404 và dừng trước dispatch, tải config hoặc render. Bốn model `Booking`, `Category`, `Cinema` và `Movie` dùng `App\Core\Database::connection()` sau guard. PDO factory trong `app/Core/Database.php` và đường vào canonical `public/index.php` khớp baseline. |
| Bỏ tracking | Đã chạy `git rm --cached -- config/database.php`. SHA-256 file local giữ nguyên, `git check-ignore` đạt và index có đúng một thao tác D. |

## Phạm vi Git index

Bộ release có **66 file A/M** gồm **36 A** và **30 M**, cộng **1 D** là `config/database.php`. Manifest gốc có 50 đường dẫn. Bổ sung 15 đường dẫn Architecture Stabilization và báo cáo này. Tập A/M là 51 source/test và 15 tài liệu. [Danh sách đầy đủ](REQUIREMENT_RELEASE_FILES.txt)

| Kiểm tra Git index | Kết quả |
| --- | --- |
| `git diff --cached --stat` | **PASS**, đúng 67 đường dẫn thực |
| `git diff --cached --name-status` | **PASS**, 36 A, 30 M, 1 D |
| `git diff --cached --check` | **PASS**, không có lỗi whitespace |
| Portable Git Audit trên workspace tích hợp | **32/32 PASS**, kiểm đủ 255 file ứng viên |
| Quét staged blobs | **PASS**, đọc 66 blob A/M trực tiếp bằng `git cat-file blob :<path>`. 0 chỉ báo chưa xử lý, có rà riêng dữ liệu giả trong runner. |
| Đối chiếu snapshot | **PASS**, 51 blob source/test khớp byte với snapshot chạy lại. 15 blob tài liệu khớp nội dung được review ở workspace. |
| SQL canonical | **PASS 7/7** trên blob trong tree dự kiến. Schema, sáu migration và manifest khớp HEAD. |

Bản dự kiến chỉ xóa tracking connector. File `.env` thực, credential và DPAPI, dump DB, poster runtime, cache/log và bằng chứng test sinh tự động nằm ngoài index. `database/schema.sql` và sáu migration giữ nguyên. Diff schema, UI và báo cáo Local Database Setup của PHUONG nằm ở worktree khác. Các báo cáo tạm của Unified và Architecture dùng để đối chiếu, nằm ngoài manifest này. Hợp đồng `INTER_MODULE_CONTRACT.md` là tài liệu thiết kế, không mở route nghiệp vụ.

## Hồi quy trên snapshot release

| Suite | Thực chạy |
| --- | --- |
| Foundation MVC | **63/63 PASS** |
| HTTP Integration | **77/77 PASS**, gồm từ chối các tuyến legacy và kiểm CSRF trên route ghi Admin |
| PHP lint và JS/CJS | **108/108 PHP**, **5/5 JS/CJS PASS** |
| Direct legacy | **19/19 PASS**, gồm 17 đường dẫn và hai method POST/OPTIONS tại root. Trả 404, body trống, không cấp CORS. |
| Database Integration | **58/58 PASS**, metadata 15 bảng từ schema và migration khớp |
| Auth và Chrome responsive Auth | **45/45** và **25/25 PASS** |
| Catalog và Chrome responsive Catalog | **39/39** và **46/46 PASS** |
| Apache và Chrome responsive nền | **48/48 và 45/45 PASS** |
| TLS end-to-end | **NOT RUN** |

Suite ghi và concurrency chạy bằng MySQL 8.0.30 và thư mục dữ liệu riêng. Database Integration dùng cổng `33718`. Auth/Catalog dùng cổng loopback `58686`. Hai launcher xác nhận shutdown. Các test này không sử dụng MySQL dev cổng `3306`. Snapshot thử không có `.env` hoặc connector legacy.

## Quyết định phát hành

- **Staging** — GO kỹ thuật cho Git index đã stage.
- **Commit** — **NO-GO tại checkpoint này**. Giữ HOLD theo quyết định điều phối. Đề xuất message `feat(catalog): complete PHP MVC requirements and stabilize legacy entry points`.
- **Push và merge main** — **HOLD**, chưa đủ điều kiện GO. **SECURITY BLOCKER CÒN MỞ** ở `15974e9:config/database.php` dòng 9. Giá trị mật khẩu gán cứng đã che. Chưa có bằng chứng về phạm vi sử dụng hoặc thu hồi. PHUONG và HUY xác minh riêng, sau đó thay đổi hoặc thu hồi ở các môi trường liên quan nếu từng sử dụng. Lịch sử giữ nguyên.
- **Production và Booking** — **NO-GO**. TLS end-to-end chưa chạy. Bản release chưa mở các module phòng, ghế, suất, đánh giá hoặc Booking đang chờ. [Task Board](INTEGRATION_TASK_BOARD.md)
