<?php
use App\Core\View;

$labels = [
    'HELD' => ['Đang giữ', 'warning'], 'CONFIRMED' => ['Đã xác nhận', 'good'],
    'EXPIRED' => ['Đã hết hạn', 'warning'], 'CANCELLED' => ['Đã hủy', 'danger'],
    'REFUNDED' => ['Đã hoàn tiền', 'warning'], 'PENDING' => ['Đang chờ', 'warning'],
    'SUCCESS' => ['Thành công', 'good'], 'FAILED' => ['Thất bại', 'danger'],
    'REVIEW_REQUIRED' => ['Cần kiểm tra', 'warning'], 'ISSUED' => ['Đã phát hành', 'good'],
    'USED' => ['Đã sử dụng', 'good'], 'VOID' => ['Đã vô hiệu', 'danger'],
    'OPEN' => ['Đang mở bán', 'good'], 'CLOSED' => ['Đã đóng bán', 'warning'],
    'DRAFT' => ['Bản nháp', 'warning'], 'PUBLISHED' => ['Đã công bố', 'good'],
    'ARCHIVED' => ['Đã lưu trữ', 'warning'], 'ACTIVE' => ['Hoạt động', 'good'],
    'INACTIVE' => ['Ngừng hoạt động', 'danger'], 'MAINTENANCE' => ['Bảo trì', 'warning'],
    'LOCKED' => ['Đã khóa', 'danger'],
    'SOLD' => ['Đã bán', 'good'], 'RELEASED' => ['Đã giải phóng', 'warning'],
];
[$label, $intent] = $labels[$status] ?? [$status, 'neutral'];
?>
<span class="status-badge status-<?= $intent ?>"><?= View::escape($label) ?></span>
