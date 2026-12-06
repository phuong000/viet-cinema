<?php
use App\Core\Csrf;
use App\Core\View;
use App\Services\Admin\TableCell;
$code = View::escape($ticket['ma_ve']);
$end = gmdate('Y-m-d H:i:s') . '.999999';
?>
<section class="page-heading"><p><a href="<?= View::escape($back) ?>">Quay lại danh sách vé</a></p><h1>Kiểm tra vé</h1></section>
<section class="panel form-stack">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <h2><?= View::escape($ticket['ten_phim']) ?></h2>
    <p>Mã vé <?= $code ?></p>
    <p><?= View::escape($ticket['ten_phong']) ?> · Ghế <?= View::escape($ticket['hang_ghe'] . $ticket['so_ghe']) ?></p>
    <p>Suất chiếu <?= TableCell::text('gio_bat_dau', 'datetime', $ticket) ?></p>
    <p>Trạng thái <?= View::render('partials/status', ['status' => $ticket['trang_thai']]) ?></p>
    <p><a href="/admin/bookings/<?= View::escape($ticket['ma_dat_ve']) ?>">Xem đơn đặt vé</a></p>
    <?php if ($ticket['trang_thai'] === 'ISSUED' && $ticket['order_status'] === 'CONFIRMED' && $ticket['gio_ket_thuc'] > $end) : ?>
        <form method="post" action="<?= View::escape($action) ?>" data-admin-confirm="Ghi nhận vé này đã được sử dụng?">
            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
            <button class="button">Xác nhận sử dụng vé</button>
        </form>
    <?php endif; ?>
</section>
