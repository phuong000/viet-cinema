# Hợp đồng Authentication và Authorization

PHUONG cung cấp identity đã xác thực cho HUY và QUY. Controller và service dùng `App\Services\Auth\SessionAccess`. Route dùng `App\Middleware\RequireAccess`. [Sở hữu dữ liệu](MODULE_DEPENDENCIES.md)

## API dùng chung

| Namespace và lớp | Thành phần public | Mục đích |
| --- | --- | --- |
| `App\Services\Auth\AccessPolicy` | `authenticated(): bool`, `allows(string $permission): bool` | Interface middleware đã có. |
| `App\Services\Auth\SessionAccess` | `currentUser(): ?User`, `currentUserId(): ?string`, `authenticated(): bool`, `hasRole(Role $role): bool`, `isAdmin(): bool` | Đọc identity hoạt động và quyền từ session cùng MySQL. |
| `App\Services\Auth\SessionAccess` | `check(string $permission): AccessStatus`, `allows(string $permission): bool` | Kiểm `SessionAccess::SIGNED_IN` hoặc `SessionAccess::ADMIN`. Quyền ngoài danh sách bị từ chối. |
| `App\Models\Auth\User` | `id`, `role`, `locked` | Projection bất biến cho code gọi. ID là chuỗi chữ số chứa đầy đủ giá trị BIGINT UNSIGNED. |
| `App\Models\Auth\Role` | `Role::Admin`, `Role::Customer` | Enum có giá trị vật lý `ADMIN`, `CUSTOMER`. |
| `App\Middleware\RequireAccess` | `RequireAccess::login()`, `RequireAccess::admin()` | Middleware cho route đăng nhập bắt buộc hoặc route quản trị. Constructor cũ nhận `AccessPolicy` và tên permission. |
| `App\Core\Csrf` | `Csrf::token(): string` | Token của phiên hiện tại để dùng trong biểu mẫu. |

Dùng `(new SessionAccess())->currentUserId()` để lấy `ma_nguoi_dung`. Giá trị `null` nghĩa là hiện không có identity hoạt động. Truyền ID có nguồn gốc này vào tham số PDO và giữ nguyên kiểu chuỗi. Lấy `currentUser()` khi cần cả ID và vai trò trong cùng một lần đọc. Tác giả đánh giá, chủ đơn, người soát vé và người yêu cầu hoàn vé đều lấy identity từ server. Kiểm quyền sở hữu đơn, vé, đánh giá và điều kiện transaction tại service nghiệp vụ.

`App\Services\Auth\AuthService`, `App\Models\Auth\UserRepository` và `SessionAccess::signIn()` phục vụ luồng do PHUONG quản lý. Lookup public của repository trả `User`. Credential lookup và cập nhật hash chỉ dùng nội bộ Auth. Projection chia sẻ gồm ID, vai trò và trạng thái khóa.

## Phiên và lỗi truy cập

- Cookie `viet_cinema_session` dùng session file riêng, strict mode, HttpOnly, SameSite=Lax và Secure khi có HTTPS hoặc `SESSION_SECURE=true`. Identity nội bộ `_auth` chỉ chứa ID, thời điểm cấp và hoạt động gần nhất. Các module đọc qua `SessionAccess`.
- Phiên có hạn 30 phút không hoạt động và tối đa 8 giờ. Login hợp lệ đổi session ID, hủy ID cũ và đổi token CSRF. Đăng xuất dùng POST `/logout`, hủy phiên và hết hạn cookie.
- Policy đọc lại trạng thái và vai trò từ MySQL khi kiểm quyền. Tài khoản khóa, bị xóa hoặc có phiên sai định dạng bị thu hồi quyền. Phiên đã bị thu hồi do khóa cần đăng nhập lại sau khi mở khóa.
- Guest, hết hạn và không hợp lệ trả HTTP 401 với thông báo riêng và đường dẫn đăng nhập. Tài khoản khóa hoặc thiếu quyền trả 403 với thông báo riêng. Lỗi hạ tầng đi qua xử lý lỗi MVC và vẫn chặn handler.
- `Application` tự gắn `VerifyCsrf` trước middleware route. Dùng `<input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">` trong form. Token gửi trong body. CSRF sai trả 403. Render form qua MVC hiện có.

## Ví dụ tích hợp

Các ví dụ dùng handler tương lai do từng module sở hữu.

**Movies của HUY.** Giữ routes đọc công khai. Gắn middleware đăng nhập cho viết đánh giá và ADMIN cho quản lý phim.

```php
use App\Middleware\RequireAccess;

$router->add('POST', '/movies/{id}/reviews', [$reviews, 'create'], [RequireAccess::login()]);
$router->add('POST', '/admin/movies', [$movieAdmin, 'create'], [RequireAccess::admin()]);
```

Trong handler đánh giá, lấy `(new SessionAccess())->currentUserId()` làm tác giả và xác minh quyền đánh giá theo hợp đồng Movies–Booking.

**Booking của QUY.** Gắn đăng nhập cho thao tác tạo đơn và ADMIN cho thao tác quản lý.

```php
use App\Middleware\RequireAccess;

$router->add('POST', '/booking/orders', [$booking, 'create'], [RequireAccess::login()]);
$router->add('POST', '/admin/bookings/{id}/refund', [$refunds, 'create'], [RequireAccess::admin()]);
```

Trong handler tạo đơn, lấy `ma_nguoi_dung` từ `SessionAccess`. Kiểm chủ đơn từ identity đó khi đọc hoặc hủy. Khi hoàn vé, thực hiện các điều kiện D-07 cùng transaction. Mỗi route thay đổi dữ liệu dùng CSRF của `Application`.

## Sở hữu

- PHUONG phụ trách `app/Models/Auth/`, `app/Services/Auth/`, `app/Controllers/Auth/`, `app/Controllers/Admin/`, `app/Views/auth/`, `app/Views/admin/`, `routes/auth.php`, `routes/admin.php`, middleware Auth/CSRF, phiên và phần điều hướng dùng chung.
- HUY và QUY dùng các API đọc của `SessionAccess`, `RequireAccess`, `AccessPolicy`, `Role`, `User` và `Csrf` theo bảng trên. Cả hai dùng chung login, session và authorization.

[Hợp đồng tích hợp Auth, Catalog và Booking · P-INT-03](integration/INTER_MODULE_CONTRACT.md)
