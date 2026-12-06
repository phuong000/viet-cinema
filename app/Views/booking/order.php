<?php
use App\Core\Csrf;
use App\Core\View;

$base = '/booking/orders/' . rawurlencode($booking['ma_dat_ve']);
$start = (new DateTimeImmutable($booking['gio_bat_dau'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
$confirmed = $booking['trang_thai'] === 'CONFIRMED';
?>
<?php if ($confirmed || $booking['trang_thai'] === 'HELD') : ?>
    <?= View::render('booking/steps', ['step' => $confirmed ? 5 : 3]) ?>
<?php endif; ?>
<section class="page-heading">
    <p><a class="text-link" href="/booking">Lịch sử đặt vé</a></p>
    <h1><?= $confirmed ? 'Vé đã sẵn sàng' : 'Chi tiết đặt vé' ?></h1>
    <p class="lead"><?= View::escape($booking['ten_phim']) ?> · <?= View::escape($booking['ten_phong']) ?> · <?= $start->format('d/m/Y H:i') ?></p>
    <?php if ($canPrint) : ?>
        <p class="muted">Xuất trình mã QR trên từng vé khi đến rạp.</p>
        <p><a class="button button-outline button-small" href="<?= View::escape($base) ?>/print">In vé điện tử</a></p>
    <?php endif; ?>
</section>
<section class="panel form-stack">
    <div class="order-heading">
        <div><h2>Thông tin đơn</h2><p class="order-code"><?= View::escape($booking['ma_dat_ve']) ?></p></div>
        <?= View::render('partials/status', ['status' => $booking['trang_thai']]) ?>
    </div>
    <p>Ghế <?= View::escape(implode(', ', array_map(static fn ($seat) => $seat['hang_ghe'] . $seat['so_ghe'], $seats))) ?></p>
    <?= View::render('partials/order-contact', ['order' => $booking]) ?>
    <?= View::render('partials/order-combos', compact('combos')) ?>
    <p>Giảm giá <?= number_format((int) $booking['tien_giam'], 0, ',', '.') ?> ₫ · Tổng <?= number_format((int) $booking['tong_tien'], 0, ',', '.') ?> ₫</p>
    <div class="order-customer">
        <h3>Giao dịch thanh toán</h3>
        <?= View::render('partials/order-payments', compact('payments')) ?>
    </div>
    <?php if ($booking['trang_thai'] === 'HELD') : ?>
        <p><a class="button" href="<?= View::escape($base) ?><?= $manualPayment === null ? '/checkout' : '/payment' ?>">Tiếp tục thanh toán</a></p>
    <?php elseif ($manualPayment !== null && !$confirmed) : ?>
        <p><a class="button button-outline" href="<?= View::escape($base) ?>/payment">Xem trạng thái thanh toán</a></p>
    <?php endif; ?>
</section>
<?php if ($tickets !== []) : ?>
    <section class="ticket-grid" aria-label="Vé đã phát hành">
    <?php foreach ($tickets as $ticket) : ?>
        <article class="panel cinema-ticket">
            <img class="ticket-brand-logo" src="/assets/images/brand/viet-cinema-logo-dark.svg" width="640" height="200" alt="Viet Cinema">
            <div class="ticket-head">
                <h2>Ghế <?= View::escape($ticket['hang_ghe'] . $ticket['so_ghe']) ?></h2>
                <?= View::render('partials/status', ['status' => $ticket['trang_thai']]) ?>
            </div>
            <?php if ($confirmed && in_array($ticket['trang_thai'], ['ISSUED', 'USED'], true)) : ?>
                <img src="<?= View::escape($base) ?>/tickets/<?= View::escape($ticket['ma_ve']) ?>/qr"
                    alt="<?= View::escape('Mã QR vé ghế ' . $ticket['hang_ghe'] . $ticket['so_ghe']) ?>" width="220" height="220">
            <?php endif; ?>
            <p class="order-code">Mã vé <?= View::escape($ticket['ma_ve']) ?></p>
        </article>
    <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php if ($review !== null) : ?>
    <section class="panel order-review"><h2>Đánh giá của bạn</h2>
        <p><?= (int) $review['so_sao'] ?>/5 · <?= View::escape($review['binh_luan'] ?? '') ?></p>
    </section>
<?php elseif ($reviewEligible) : ?>
    <form method="post" action="<?= View::escape($base) ?>/review" class="panel form-stack order-review" id="viet-danh-gia">
        <h2>Đánh giá phim</h2>
        <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
        <fieldset class="customer-star-choice">
            <legend>Chấm điểm</legend>
            <?php for ($stars = 1; $stars <= 5; $stars++) : ?>
                <label><input type="radio" name="so_sao" value="<?= $stars ?>" required>
                    <span><?= $stars ?> <span aria-hidden="true">★</span><span class="sr-only"> sao</span></span></label>
            <?php endfor; ?>
        </fieldset>
        <label>Nhận xét <textarea name="binh_luan" maxlength="2000" rows="4"></textarea></label>
        <button class="button">Gửi đánh giá</button>
    </form>
<?php endif; ?>
