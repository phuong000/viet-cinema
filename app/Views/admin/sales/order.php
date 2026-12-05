<?php
use App\Core\Csrf;
use App\Core\View;
use App\Services\Admin\TableCell;
$code = View::escape($order['ma_dat_ve']);
$start = (new DateTimeImmutable($order['gio_bat_dau'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
?>
<section class="page-heading">
    <p><a href="<?= View::escape($back) ?>">Quay lại đơn đặt vé</a></p>
    <h1><?= View::escape($order['ten_phim']) ?></h1>
    <p><?= $code ?> · <?= View::render('partials/status', ['status' => $order['trang_thai']]) ?></p>
</section>
<div class="stat-grid">
    <section class="panel">
        <h2>Đơn hàng</h2>
        <p><?= View::escape($order['ten_phong']) ?> · Suất #<?= View::escape((string) $order['ma_suat']) ?> · <?= $start->format('d/m/Y H:i') ?></p>
        <p>Thời gian đặt <?= TableCell::text('ngay_tao', 'datetime', $order) ?></p>
        <p>Tài khoản đặt vé <?= View::escape($order['ho_ten']) ?></p>
        <?= View::render('partials/order-contact', compact('order')) ?>
        <p>Mã giảm giá <?= View::escape($order['discount_code'] ?? '—') ?> · Giảm <?= TableCell::text('tien_giam', 'money', $order) ?> · Tổng <?= TableCell::text('tong_tien', 'money', $order) ?></p>
        <?php foreach ($seats as $seat) : ?>
            <p>Ghế <?= View::escape($seat['hang_ghe'] . $seat['so_ghe']) ?> · <?= View::escape(TableCell::text('loai_ghe', 'seat-type', $seat)) ?>
                · <?= TableCell::text('gia', 'money', $seat) ?> · <?= View::render('partials/status', ['status' => $seat['trang_thai']]) ?></p>
        <?php endforeach; ?>
        <?= View::render('partials/order-combos', compact('combos')) ?>
        <?php if ($order['trang_thai'] === 'HELD') : ?>
            <form method="post" action="<?= View::escape($action) ?>" data-admin-confirm="Hủy đơn này và giải phóng các ghế đang giữ?">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <button class="button button-outline">Hủy đơn giữ ghế</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="panel"><h2>Giao dịch thanh toán</h2>
        <?= View::render('partials/order-payments', compact('payments')) ?>
    </section>
    <section class="panel"><h2>Vé</h2>
        <?php if ($tickets === []) : ?><p>Chưa phát hành vé.</p><?php endif; ?>
        <?php foreach ($tickets as $ticket) : ?>
            <?php $seat = View::escape($ticket['hang_ghe'] . $ticket['so_ghe']); ?>
            <p><a href="/admin/tickets/<?= View::escape($ticket['ma_ve']) ?>">Vé <?= View::escape($ticket['ma_ve']) ?> · Ghế <?= $seat ?></a>
                · <?= View::render('partials/status', ['status' => $ticket['trang_thai']]) ?></p>
            <?php if ($order['trang_thai'] === 'CONFIRMED' && in_array($ticket['trang_thai'], ['ISSUED', 'USED'], true)) : ?>
                <img class="order-qr" src="/admin/tickets/<?= View::escape($ticket['ma_ve']) ?>/qr"
                    alt="Mã QR vé ghế <?= $seat ?>" width="128" height="128" loading="lazy">
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
</div>
