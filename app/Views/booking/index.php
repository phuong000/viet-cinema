<?php
use App\Core\View;
use App\Helpers\CinemaDates;
?>
<section class="page-heading booking-heading">
    <div><h1>Vé của tôi</h1>
        <?php if ($currentUser !== null) : ?><p class="muted">Lịch sử đặt vé và giao dịch của tài khoản.</p><?php endif; ?></div>
    <a class="button" href="/showtimes">Chọn suất chiếu</a>
</section>
<?php if ($currentUser === null) : ?>
    <section class="panel empty-state">
        <h2>Đăng nhập để xem vé</h2><p>Xem đơn đặt vé và mở mã QR khi đến rạp.</p>
        <a class="button button-outline" href="/login">Đăng nhập</a>
    </section>
<?php else : ?>
    <nav class="customer-tabs" aria-label="Nhóm đơn đặt vé">
        <?php foreach (['' => 'Tất cả đơn'] + $tabs as $key => $label) : ?>
            <a href="/booking<?= $key === '' ? '' : '?view=' . $key ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= View::escape($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($bookings === []) : ?>
        <section class="panel empty-state"><h2><?= $tab === '' ? 'Bạn chưa có đơn đặt vé' : 'Chưa có đơn trong nhóm này' ?></h2>
            <a class="button button-outline" href="<?= $tab === '' ? '/showtimes' : '/booking' ?>"><?= $tab === '' ? 'Xem lịch chiếu' : 'Xem tất cả đơn' ?></a></section>
    <?php else : ?>
        <p class="muted" role="status"><?= number_format($total, 0, ',', '.') ?> đơn</p>
        <div class="booking-history">
            <?php foreach ($bookings as $booking) : ?>
                <?php $code = View::escape($booking['ma_dat_ve']); ?>
                <article class="panel customer-history-card">
                    <?= View::render('partials/poster', ['movie' => $booking]) ?>
                    <div class="customer-history-main">
                        <h2><?= View::escape($booking['ten_phim']) ?></h2>
                        <p class="order-code"><?= $code ?></p>
                        <dl>
                            <div><dt>Suất chiếu</dt><dd><?= CinemaDates::local($booking['gio_bat_dau'])->format('d/m/Y H:i') ?> · <?= View::escape($booking['ten_phong']) ?></dd></div>
                            <div><dt>Ghế</dt><dd><?= View::escape($booking['seats'] ?? '—') ?></dd></div>
                            <?php if (!empty($comboNames[$booking['ma_don']])) : ?><div><dt>Combo</dt>
                                <dd><?= View::escape(implode(', ', $comboNames[$booking['ma_don']])) ?></dd></div><?php endif; ?>
                            <div><dt>Đặt lúc</dt><dd><?= CinemaDates::local($booking['ngay_tao'])->format('d/m/Y H:i') ?></dd></div>
                            <div><dt>Thanh toán</dt><dd><?= $booking['payment_status'] === null ? 'Chưa có giao dịch' :
                                View::render('partials/status', ['status' => $booking['payment_status']]) ?></dd></div>
                            <div><dt>Vé</dt><dd>
                                <?php if ((int) $booking['used']) : ?><span><?= (int) $booking['used'] ?> đã sử dụng</span><?php endif; ?>
                                <?php if ((int) $booking['issued']) : ?><span><?= (int) $booking['issued'] ?> <?= $booking['show_ended'] ? 'qua giờ, chưa sử dụng' : 'đã phát hành' ?></span><?php endif; ?>
                                <?php if ((int) $booking['voided']) : ?><span><?= (int) $booking['voided'] ?> đã vô hiệu</span><?php endif; ?>
                                <?php if (!$booking['used'] && !$booking['issued'] && !$booking['voided']) : ?>Chưa phát hành<?php endif; ?>
                            </dd></div>
                        </dl>
                    </div>
                    <div class="customer-history-end">
                        <?= View::render('partials/status', ['status' => $booking['trang_thai']]) ?>
                        <strong><?= number_format((int) $booking['tong_tien'], 0, ',', '.') ?> ₫</strong>
                        <a class="button button-outline button-small" href="/booking/orders/<?= $code ?>">Xem đơn</a>
                        <?php if ($booking['trang_thai'] === 'HELD') : ?>
                            <a class="button button-small" href="/booking/orders/<?= $code ?>/checkout">Thanh toán</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?= View::render('partials/pagination', compact('page', 'pages') + ['base' => '/booking', 'filters' => $tab === '' ? [] : ['view' => $tab]]) ?>
    <?php endif; ?>
<?php endif; ?>
