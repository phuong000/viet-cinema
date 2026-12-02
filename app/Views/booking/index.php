<?php use App\Core\View; ?>
<section class="page-heading booking-heading">
    <div><h1><?= $currentUser === null ? 'Vé của tôi' : 'Lịch sử đặt vé' ?></h1></div>
    <a class="button" href="/showtimes">Chọn suất chiếu</a>
</section>
<?php if ($currentUser === null) : ?>
    <section class="panel empty-state">
        <h2>Đăng nhập để xem vé</h2><p>Xem đơn đặt vé và mở mã QR khi đến rạp.</p>
        <a class="button button-outline" href="/login">Đăng nhập</a>
    </section>
<?php elseif ($bookings === []) : ?>
    <section class="panel empty-state"><h2>Bạn chưa có đơn đặt vé</h2><p>Chọn một suất chiếu để bắt đầu đặt vé.</p></section>
<?php else : ?>
    <div class="booking-history">
        <?php foreach ($bookings as $booking) : ?>
            <?php $showAt = (new DateTimeImmutable($booking['gio_bat_dau'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh')); ?>
            <article class="panel history-card">
                <div>
                    <h2><?= View::escape($booking['ten_phim']) ?></h2>
                    <p class="muted"><?= View::escape($booking['ten_phong']) ?> · <?= $showAt->format('d/m/Y H:i') ?> · <?= (int) $booking['seat_count'] ?> ghế</p>
                    <p class="order-code"><?= View::escape($booking['ma_dat_ve']) ?></p>
                </div>
                <div class="history-end">
                    <?= View::render('partials/status', ['status' => $booking['trang_thai']]) ?>
                    <strong><?= number_format((int) $booking['tong_tien'], 0, ',', '.') ?> ₫</strong>
                    <a class="button button-outline button-small" href="/booking/orders/<?= View::escape($booking['ma_dat_ve']) ?>">Xem đơn</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
