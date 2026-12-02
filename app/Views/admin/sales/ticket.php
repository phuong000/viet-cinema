<?php
use App\Core\Csrf;
use App\Core\View;
$code = View::escape($ticket['ma_ve']);
$end = gmdate('Y-m-d H:i:s') . '.999999';
?>
<section class="page-heading"><p><a href="/admin/tickets">Kiểm tra vé khác</a></p><h1>Kiểm tra vé</h1></section>
<section class="panel form-stack">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <h2><?= View::escape($ticket['ten_phim']) ?></h2>
    <p>Mã vé <?= $code ?></p>
    <p><?= View::escape($ticket['ten_phong']) ?> · Ghế <?= View::escape($ticket['hang_ghe'] . $ticket['so_ghe']) ?></p>
    <p>Trạng thái <?= View::escape($ticket['trang_thai']) ?></p>
    <p><a href="/admin/bookings/<?= View::escape($ticket['ma_dat_ve']) ?>">Xem đơn đặt vé</a></p>
    <?php if ($ticket['trang_thai'] === 'ISSUED' && $ticket['order_status'] === 'CONFIRMED' && $ticket['gio_ket_thuc'] > $end) : ?>
        <form method="post" action="/admin/tickets/<?= $code ?>">
            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
            <button class="button">Xác nhận sử dụng vé</button>
        </form>
    <?php endif; ?>
</section>
