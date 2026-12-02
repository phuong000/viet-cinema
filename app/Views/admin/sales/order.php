<?php
use App\Core\Csrf;
use App\Core\View;
$code = View::escape($order['ma_dat_ve']);
$start = (new DateTimeImmutable($order['gio_bat_dau'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
?>
<section class="page-heading">
    <p><a href="/admin/bookings">Đơn đặt vé</a></p>
    <h1><?= View::escape($order['ten_phim']) ?></h1>
    <p><?= $code ?> · <?= View::escape($order['trang_thai']) ?></p>
</section>
<div class="stat-grid">
    <section class="panel">
        <h2>Đơn hàng</h2>
        <p><?= View::escape($order['ten_phong']) ?> · Suất <?= $start->format('d/m/Y H:i') ?></p>
        <p>Tài khoản đặt vé <?= View::escape($order['ho_ten']) ?></p>
        <?= View::render('partials/order-contact', compact('order')) ?>
        <p>Giảm <?= number_format((int) $order['tien_giam'], 0, ',', '.') ?> ₫ · Tổng <?= number_format((int) $order['tong_tien'], 0, ',', '.') ?> ₫</p>
        <?php foreach ($seats as $seat) : ?>
            <p>Ghế <?= View::escape($seat['hang_ghe'] . $seat['so_ghe']) ?> · <?= View::escape($seat['trang_thai']) ?></p>
        <?php endforeach; ?>
        <?= View::render('partials/order-combos', compact('combos')) ?>
        <?php if ($order['trang_thai'] === 'HELD') : ?>
            <form method="post" action="/admin/bookings/<?= $code ?>">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <button class="button button-outline">Hủy đơn giữ ghế</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="panel"><h2>Thanh toán</h2>
        <?= View::render('partials/order-payments', compact('payments')) ?>
    </section>
    <section class="panel"><h2>Vé</h2>
        <?php if ($tickets === []) : ?><p>Chưa phát hành vé.</p><?php endif; ?>
        <?php foreach ($tickets as $ticket) : ?>
            <?php $seat = View::escape($ticket['hang_ghe'] . $ticket['so_ghe']); ?>
            <p><a href="/admin/tickets/<?= View::escape($ticket['ma_ve']) ?>">Ghế <?= $seat ?></a>
                · <?= View::escape($ticket['trang_thai']) ?></p>
            <?php if ($order['trang_thai'] === 'CONFIRMED' && in_array($ticket['trang_thai'], ['ISSUED', 'USED'], true)) : ?>
                <img class="order-qr" src="/admin/tickets/<?= View::escape($ticket['ma_ve']) ?>/qr"
                    alt="Mã QR vé ghế <?= $seat ?>" width="128" height="128" loading="lazy">
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
</div>
