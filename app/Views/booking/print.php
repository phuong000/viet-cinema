<?php
use App\Core\View;
use App\Helpers\CinemaDates;
$base = '/booking/orders/' . $booking['ma_dat_ve'];
$start = CinemaDates::local($booking['gio_bat_dau']);
?>
<section class="page-heading ticket-print-header">
    <h1>In vé điện tử</h1>
    <div class="actions">
        <a class="button button-outline" href="<?= View::escape($base) ?>">Quay lại đơn</a>
        <button class="button" type="button" data-print-tickets hidden>In hoặc lưu PDF</button>
    </div>
</section>
<div class="ticket-grid customer-print-grid">
    <?php foreach ($tickets as $ticket) : ?>
        <article class="panel cinema-ticket">
            <img class="ticket-brand-logo" src="/assets/images/brand/viet-cinema-logo-dark.svg" width="640" height="200" alt="Viet Cinema">
            <h2><?= View::escape($booking['ten_phim']) ?></h2>
            <p><?= $start->format('d/m/Y H:i') ?> · <?= View::escape($booking['ten_phong']) ?></p>
            <p>Ghế <strong><?= View::escape($ticket['hang_ghe'] . $ticket['so_ghe']) ?></strong> · <?= View::escape($booking['dinh_dang']) ?></p>
            <img width="220" height="220" src="<?= View::escape($base) ?>/tickets/<?= View::escape($ticket['ma_ve']) ?>/qr" alt="Mã QR vào rạp">
            <p class="order-code">Mã vé <?= View::escape($ticket['ma_ve']) ?></p>
            <p class="order-code">Mã đơn <?= View::escape($booking['ma_dat_ve']) ?></p>
        </article>
    <?php endforeach; ?>
</div>
