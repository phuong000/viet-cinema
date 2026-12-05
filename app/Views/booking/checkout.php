<?php
use App\Core\Csrf;
use App\Core\View;

$base = '/booking/orders/' . rawurlencode($booking['ma_dat_ve']);
$expiry = (new DateTimeImmutable($booking['giu_den'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
$visibleCombos = array_column($combos, null, 'ma_combo');
$savedCombos = array_column($comboDetails, null, 'ma_combo');
foreach ($comboDetails as $item) {
    $visibleCombos[$item['ma_combo']] ??= $item + ['hoat_dong' => 0];
}
$seatNames = implode(', ', array_map(static fn ($seat) => $seat['hang_ghe'] . $seat['so_ghe'], $seats));
$seatSubtotal = array_sum(array_column($seats, 'gia'));
$comboSubtotal = array_sum(array_map(static fn ($item) => (int) $item['gia'] * (int) $item['so_luong'], $comboDetails));
$field = static fn (array $data, string $name, int $limit): string =>
    View::escape(is_string($data[$name] ?? null) ? substr($data[$name], 0, $limit) : '');
$canPay = $hasContact && $problem === null;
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
    <form id="extras" method="post" action="<?= View::escape($base) ?>/checkout" class="panel form-stack"
        data-checkout data-seat-total="<?= $seatSubtotal ?>" data-saved-discount="<?= (int) $booking['tien_giam'] ?>"
        data-saved-contact="<?= $hasContact ? 'yes' : 'no' ?>" data-invalid-checkout="<?= $problem !== null ? 'yes' : 'no' ?>">
        <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
        <h2>Thông tin người đặt</h2>
        <div class="checkout-contact-fields">
            <label>Họ và tên
                <input name="nguoi_dat_ho_ten" autocomplete="name" required maxlength="150"
                    value="<?= $field($contact, 'nguoi_dat_ho_ten', 600) ?>">
            </label>
            <label>Email
                <input name="nguoi_dat_email" type="email" autocomplete="email" required maxlength="254"
                    value="<?= $field($contact, 'nguoi_dat_email', 254) ?>">
            </label>
            <label>Số điện thoại
                <input name="nguoi_dat_so_dien_thoai" type="tel" autocomplete="tel" required maxlength="24"
                    value="<?= $field($contact, 'nguoi_dat_so_dien_thoai', 24) ?>">
            </label>
            <label class="checkout-note">Ghi chú (không bắt buộc)
                <textarea name="nguoi_dat_ghi_chu" maxlength="1000" rows="2"><?= $field($contact, 'nguoi_dat_ghi_chu', 4000) ?></textarea>
            </label>
        </div>
        <h2>Combo và mã giảm giá</h2>
        <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
        <?php foreach ($visibleCombos as $id => $combo) : ?>
            <?php
            $saved = $savedCombos[$id] ?? null;
            $savedQuantity = (int) ($saved['so_luong'] ?? 0);
            $savedPrice = (int) ($saved['gia'] ?? $combo['gia']);
            $catalogPrice = (int) $combo['gia'];
            $active = (bool) ($combo['hoat_dong'] ?? true);
            $draft = is_array($submitted['combos'] ?? null) ? ($submitted['combos'][$id] ?? '0') : $savedQuantity;
            $quantity = is_scalar($draft) ? filter_var($draft, FILTER_VALIDATE_INT) : false;
            $quantity = $quantity === false ? $savedQuantity : $quantity;
            $price = $quantity === $savedQuantity ? $savedPrice : $catalogPrice;
            ?>
            <article class="combo-row" data-combo data-catalog-price="<?= $catalogPrice ?>"
                data-saved-price="<?= $savedPrice ?>" data-saved-quantity="<?= $savedQuantity ?>">
                <?= View::render('partials/combo-image', ['combo' => $combo, 'sizes' => '72px']) ?>
                <div class="combo-info">
                    <strong><?= View::escape($combo['ten_combo']) ?></strong>
                    <?php if (!empty($combo['mo_ta'])) : ?><small><?= View::escape($combo['mo_ta']) ?></small><?php endif; ?>
                    <small>Đơn giá <span data-combo-price><?= number_format($price, 0, ',', '.') ?> ₫</span><?= $active ? '' : ' · Đã ngừng bán' ?></small>
                </div>
                <div class="combo-actions">
                    <div class="combo-quantity">
                        <button type="button" class="button button-outline button-small" data-combo-action="minus" hidden
                            aria-label="<?= View::escape('Giảm số lượng ' . $combo['ten_combo']) ?>">−</button>
                        <input type="number" inputmode="numeric" name="combos[<?= View::escape((string) $id) ?>]"
                            min="0" max="<?= $active ? 20 : $savedQuantity ?>" value="<?= $quantity ?>"
                            <?= $active ? '' : 'readonly' ?> aria-label="<?= View::escape('Số lượng ' . $combo['ten_combo']) ?>">
                        <button type="button" class="button button-outline button-small" data-combo-action="plus" hidden
                            aria-label="<?= View::escape('Tăng số lượng ' . $combo['ten_combo']) ?>">+</button>
                    </div>
                    <small>Thành tiền <strong data-combo-line><?= number_format($price * max(0, min(20, $quantity)), 0, ',', '.') ?> ₫</strong></small>
                    <button type="button" class="button button-outline button-small" data-combo-action="remove" hidden
                        aria-label="<?= View::escape('Xóa ' . $combo['ten_combo'] . ' khỏi đơn') ?>">Xóa</button>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if ($visibleCombos === []) : ?><p>Hiện chưa có combo đang bán.</p><?php endif; ?>
        <label>Mã giảm giá <input name="ma_code" value="<?= $field($submitted ?? ['ma_code' => $couponCode], 'ma_code', 40) ?>" maxlength="40" autocomplete="off"></label>
        <button class="button button-outline">Áp dụng và cập nhật tổng</button>
    </form>
    <section id="payment" class="panel form-stack checkout-summary">
        <h2>Tổng đơn</h2>
        <dl class="summary-lines">
            <div><dt>Vé × <?= count($seats) ?></dt><dd><?= number_format($seatSubtotal, 0, ',', '.') ?> ₫</dd></div>
            <div><dt>Combo đã lưu</dt><dd><?= number_format($comboSubtotal, 0, ',', '.') ?> ₫</dd></div>
            <div><dt>Giảm giá</dt><dd><?= number_format((int) $booking['tien_giam'], 0, ',', '.') ?> ₫</dd></div>
            <div class="summary-total"><dt>Phải thanh toán</dt><dd><?= number_format((int) $booking['tong_tien'], 0, ',', '.') ?> ₫</dd></div>
            <div class="checkout-estimate" data-checkout-estimate hidden>
                <dt>Tạm tính theo giảm giá đã lưu</dt><dd data-estimate-total aria-live="polite"></dd>
            </div>
        </dl>
        <?php if ($simulation) : ?>
            <p class="mock-payment">Thanh toán mô phỏng. Hệ thống không thu tiền thật.</p>
            <p class="muted" data-checkout-payment-notice <?= $canPay ? 'hidden' : '' ?>>Lưu thông tin người đặt và các thay đổi trước khi thanh toán.</p>
            <form method="post" action="<?= View::escape($base) ?>/pay" class="button-row" data-checkout-payment>
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <input type="hidden" name="lan_thu_truoc" value="<?= View::escape($paymentId) ?>">
                <input type="hidden" name="tong_da_xem" value="<?= View::escape((string) $booking['tong_tien']) ?>">
                <button class="button" name="ket_qua" value="success" <?= $canPay ? '' : 'disabled' ?>>Thanh toán mô phỏng</button>
                <button class="button button-outline" name="ket_qua" value="failure" <?= $canPay ? '' : 'disabled' ?>>Mô phỏng thất bại</button>
            </form>
        <?php elseif ($methods !== [] && (int) $booking['tong_tien'] > 0) : ?>
            <p class="muted" data-checkout-payment-notice <?= $canPay ? 'hidden' : '' ?>>Lưu thông tin người đặt và các thay đổi trước khi thanh toán.</p>
            <form method="post" action="<?= View::escape($base) ?>/payment" class="form-stack" data-checkout-payment>
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <input type="hidden" name="tong_da_xem" value="<?= View::escape((string) $booking['tong_tien']) ?>">
                <fieldset class="payment-methods">
                    <legend>Phương thức thanh toán</legend>
                    <?php foreach ($methods as $method => $label) : ?>
                        <label><input type="radio" name="method" value="<?= View::escape($method) ?>" required> <?= View::escape($label) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <button class="button" <?= $canPay ? '' : 'disabled' ?>>Tiếp tục thanh toán</button>
            </form>
        <?php else : ?>
            <p class="muted">Phương thức thanh toán trực tuyến cho đơn này hiện chưa khả dụng. Vui lòng liên hệ quầy vé.</p>
        <?php endif; ?>
        <form method="post" action="<?= View::escape($base) ?>/cancel">
            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
            <button class="button button-outline button-small">Hủy giữ ghế</button>
        </form>
    </section>
</div>
