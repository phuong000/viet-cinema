<?php
use App\Core\Csrf;
use App\Core\View;

$base = '/booking/orders/' . rawurlencode($booking['ma_dat_ve']);
$expiry = (new DateTimeImmutable($booking['giu_den'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
$visibleCombos = array_column($combos, null, 'ma_combo');
foreach ($comboDetails as $item) {
    $visibleCombos[$item['ma_combo']] ??= $item + ['hoat_dong' => 0];
}
$seatNames = implode(', ', array_map(static fn ($seat) => $seat['hang_ghe'] . $seat['so_ghe'], $seats));
$seatSubtotal = array_sum(array_column($seats, 'gia'));
$comboSubtotal = array_sum(array_map(static fn ($item) => (int) $item['gia'] * (int) $item['so_luong'], $comboDetails));
$simulation = in_array(getenv('APP_ENV'), ['local', 'test'], true);
?>
<?= View::render('booking/steps', ['step' => 3, 'checkout' => true]) ?>
<section class="page-heading">
    <h1>Combo và thanh toán</h1>
    <p class="lead"><?= View::escape($booking['ten_phim']) ?> · <?= View::escape($booking['ten_phong']) ?> · Ghế <?= View::escape($seatNames) ?></p>
    <p class="hold-indicator">
        <span>Giữ đến <time datetime="<?= $expiry->format(DATE_ATOM) ?>"><?= $expiry->format('H:i:s · d/m/Y') ?></time> (giờ Việt Nam)</span>
        <strong data-hold-ms="<?= intdiv((int) $booking['hold_remaining_us'], 1000) ?>" aria-label="Thời gian giữ ghế còn lại" hidden></strong>
        <span data-hold-expired role="status" hidden></span>
    </p>
</section>
<div class="checkout-grid">
    <form id="extras" method="post" action="<?= View::escape($base) ?>/checkout" class="panel form-stack">
        <h2>Combo và mã giảm giá</h2>
        <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
        <?php foreach ($visibleCombos as $id => $combo) : ?>
            <label class="combo-row">
                <img src="/assets/images/combo.webp" width="72" height="72" alt="">
                <span>
                    <strong><?= View::escape($combo['ten_combo']) ?></strong>
                    <?php if (!empty($combo['mo_ta'])) : ?><small><?= View::escape($combo['mo_ta']) ?></small><?php endif; ?>
                    <small><?= number_format((int) $combo['gia'], 0, ',', '.') ?> ₫<?= ($combo['hoat_dong'] ?? 1) ? '' : ' · Đã ngừng bán' ?></small>
                </span>
                <input type="number" inputmode="numeric" name="combos[<?= View::escape((string) $id) ?>]"
                    min="0" max="<?= ($combo['hoat_dong'] ?? 1) ? 20 : (int) ($selectedCombos[$id] ?? 0) ?>"
                    value="<?= (int) ($selectedCombos[$id] ?? 0) ?>"
                    aria-label="<?= View::escape('Số lượng ' . $combo['ten_combo']) ?>">
            </label>
        <?php endforeach; ?>
        <?php if ($visibleCombos === []) : ?><p>Hiện chưa có combo đang bán.</p><?php endif; ?>
        <label>Mã giảm giá <input name="ma_code" value="<?= View::escape($couponCode) ?>" maxlength="40" autocomplete="off"></label>
        <button class="button button-outline">Áp dụng và cập nhật tổng</button>
    </form>
    <section id="payment" class="panel form-stack checkout-summary">
        <h2>Tổng đơn</h2>
        <dl class="summary-lines">
            <div><dt>Vé × <?= count($seats) ?></dt><dd><?= number_format($seatSubtotal, 0, ',', '.') ?> ₫</dd></div>
            <div><dt>Combo</dt><dd><?= number_format($comboSubtotal, 0, ',', '.') ?> ₫</dd></div>
            <div><dt>Giảm giá</dt><dd><?= number_format((int) $booking['tien_giam'], 0, ',', '.') ?> ₫</dd></div>
            <div class="summary-total"><dt>Phải thanh toán</dt><dd><?= number_format((int) $booking['tong_tien'], 0, ',', '.') ?> ₫</dd></div>
        </dl>
        <?php if ($simulation) : ?>
            <p class="mock-payment">Thanh toán mô phỏng. Hệ thống không thu tiền thật.</p>
            <form method="post" action="<?= View::escape($base) ?>/pay" class="button-row">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <input type="hidden" name="lan_thu_truoc" value="<?= View::escape($paymentId) ?>">
                <input type="hidden" name="tong_da_xem" value="<?= View::escape((string) $booking['tong_tien']) ?>">
                <button class="button" name="ket_qua" value="success">Thanh toán mô phỏng</button>
                <button class="button button-outline" name="ket_qua" value="failure">Mô phỏng thất bại</button>
            </form>
        <?php endif; ?>
        <form method="post" action="<?= View::escape($base) ?>/cancel">
            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
            <button class="button button-outline button-small">Hủy giữ ghế</button>
        </form>
    </section>
</div>
