<?php
use App\Core\Csrf;
use App\Core\View;
$code = View::escape($order['ma_dat_ve']);
?>
<section class="page-heading">
    <p><a href="/admin/bookings">Đơn đặt vé</a></p>
    <h1><?= View::escape($order['ten_phim']) ?></h1>
    <p><?= $code ?> · <?= View::escape($order['trang_thai']) ?></p>
</section>
<div class="stat-grid">
    <section class="panel">
        <h2>Đơn hàng</h2>
        <p><?= View::escape($order['ho_ten']) ?> · <?= View::escape($order['ten_phong']) ?></p>
        <p>Giảm <?= number_format((int) $order['tien_giam'], 0, ',', '.') ?> ₫ · Tổng <?= number_format((int) $order['tong_tien'], 0, ',', '.') ?> ₫</p>
        <?php foreach ($seats as $seat) : ?>
            <p>Ghế <?= View::escape($seat['hang_ghe'] . $seat['so_ghe']) ?> · <?= View::escape($seat['trang_thai']) ?></p>
        <?php endforeach; ?>
        <?php foreach ($combos as $combo) : ?>
            <p><?= (int) $combo['so_luong'] ?> × <?= View::escape($combo['ten_combo']) ?></p>
        <?php endforeach; ?>
        <?php if ($order['trang_thai'] === 'HELD') : ?>
            <form method="post" action="/admin/bookings/<?= $code ?>">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <button class="button button-outline">Hủy đơn giữ ghế</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="panel"><h2>Thanh toán</h2>
        <?php if ($payments === []) : ?><p>Chưa có giao dịch.</p><?php endif; ?>
        <?php foreach ($payments as $payment) : ?>
            <p>#<?= View::escape((string) $payment['ma_thanh_toan']) ?> · <?= View::escape($payment['phuong_thuc']) ?>
                · <?= View::escape($payment['trang_thai']) ?> · <?= number_format((int) $payment['so_tien'], 0, ',', '.') ?> ₫</p>
        <?php endforeach; ?>
    </section>
    <section class="panel"><h2>Vé</h2>
        <?php if ($tickets === []) : ?><p>Chưa phát hành vé.</p><?php endif; ?>
        <?php foreach ($tickets as $ticket) : ?>
            <p><a href="/admin/tickets/<?= View::escape($ticket['ma_ve']) ?>">Ghế <?= View::escape($ticket['hang_ghe'] . $ticket['so_ghe']) ?></a>
                · <?= View::escape($ticket['trang_thai']) ?></p>
        <?php endforeach; ?>
    </section>
</div>
