<?php
use App\Core\Csrf;
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Services\Booking\PaymentMode;

$code = $booking['ma_dat_ve'];
$base = '/booking/orders/' . $code;
$bank = $payment['phuong_thuc'] === PaymentMode::BANK_QR;
$confirmed = $booking['trang_thai'] === 'CONFIRMED' && $payment['trang_thai'] === 'SUCCESS';
$review = $payment['trang_thai'] === 'REVIEW_REQUIRED';
$notified = $payment['bao_chuyen_khoan_luc'] !== null;
$canNotify = $enabled && $bank && !$notified && in_array($payment['trang_thai'], ['PENDING', 'FAILED'], true);
$poll = in_array($payment['trang_thai'], ['PENDING', 'FAILED'], true);
$money = static fn ($amount): string => number_format((int) $amount, 0, ',', '.') . ' ₫';
$seatNames = implode(', ', array_map(static fn (array $seat): string => $seat['hang_ghe'] . $seat['so_ghe'], $seats));
?>
<?= View::render('booking/steps', ['step' => 4]) ?>
<section class="page-heading">
    <p><a class="text-link" href="<?= $base ?>">Chi tiết đặt vé</a></p>
    <h1>Thanh toán đặt vé</h1>
    <p class="lead"><?= View::escape($booking['ten_phim']) ?> · <?= View::escape($booking['ten_phong']) ?> · Ghế <?= View::escape($seatNames) ?></p>
    <?php if ($fixture) : ?><p class="alert alert-error">Giao dịch kiểm thử. Vui lòng không chuyển tiền.</p><?php endif; ?>
    <?php if ($booking['trang_thai'] === 'HELD' && !$review) : ?>
        <?php $expiry = CinemaDates::local($booking['giu_den']); ?>
        <p class="hold-indicator">
            <span>Giữ đến <time datetime="<?= $expiry->format(DATE_ATOM) ?>"><?= $expiry->format('H:i:s · d/m/Y') ?></time> (giờ Việt Nam)</span>
            <strong data-hold-ms="<?= intdiv((int) $booking['hold_remaining_us'], 1000) ?>" aria-label="Thời gian giữ ghế còn lại" hidden></strong>
            <span data-hold-expired role="status" hidden></span>
        </p>
    <?php endif; ?>
</section>
<div class="checkout-grid" <?php if ($poll) : ?>data-payment-status="<?= $base ?>/payment/status"
    data-order-state="<?= View::escape($booking['trang_thai']) ?>"<?php endif; ?>>
    <section class="panel form-stack" aria-labelledby="payment-method-title">
        <h2 id="payment-method-title"><?= View::escape(PaymentMode::MANUAL_METHODS[$payment['phuong_thuc']]) ?></h2>
        <?php if ($confirmed) : ?>
            <p role="status">Đặt vé thành công. Vé điện tử đã sẵn sàng.</p>
            <p><a class="button" href="<?= $base ?>">Xem vé QR</a></p>
        <?php elseif ($review) : ?>
            <p role="status">Khoản tiền đang cần đối soát. Vui lòng liên hệ quầy vé và cung cấp mã đơn.</p>
        <?php elseif ($profile !== null) : ?>
            <p><?= $notified ? 'Đã báo chuyển khoản. Rạp đang chờ xác nhận giao dịch.' : 'Đang chờ rạp xác nhận đã nhận đủ tiền.' ?></p>
            <div class="form-stack" data-payment-instructions>
                <?php if ($bank) : ?>
                    <p>Quét QR và nhập đúng số tiền, nội dung chuyển khoản dưới đây trước khi hết hạn giữ ghế.</p>
                    <img class="bank-qr-preview" src="<?= $base ?>/payment/qr" alt="Mã QR tài khoản nhận tiền" width="224" height="224">
                    <dl class="summary-lines payment-credentials">
                        <div><dt>Ngân hàng</dt><dd><?= View::escape($profile['bank']) ?></dd></div>
                        <div><dt>Chủ tài khoản</dt><dd><?= View::escape($profile['holder']) ?></dd></div>
                        <div><dt>Số tài khoản</dt><dd><?= View::escape($profile['account']) ?> <button class="button button-outline button-small" type="button" data-copy-payment="<?= View::escape($profile['account']) ?>" aria-label="Sao chép số tài khoản" hidden>Sao chép</button></dd></div>
                        <div><dt>Số tiền</dt><dd><?= $money($payment['so_tien']) ?> <button class="button button-outline button-small" type="button" data-copy-payment="<?= (int) $payment['so_tien'] ?>" aria-label="Sao chép số tiền" hidden>Sao chép</button></dd></div>
                        <div><dt>Nội dung chuyển khoản</dt><dd><code>VC<?= $code ?></code> <button class="button button-outline button-small" type="button" data-copy-payment="VC<?= $code ?>" aria-label="Sao chép nội dung chuyển khoản" hidden>Sao chép</button></dd></div>
                    </dl>
                    <p class="muted" data-copy-result role="status" hidden></p>
                <?php else : ?>
                    <p>Đọc mã đơn tại quầy và thanh toán đủ <?= $money($payment['so_tien']) ?> trước khi hết hạn giữ ghế.</p>
                <?php endif; ?>
                <?php if ($profile['instructions'] !== '') : ?>
                    <p class="payment-custom-instructions"><?= View::escape($profile['instructions']) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <p data-payment-unavailable <?= $profile !== null || $confirmed || $review ? 'hidden' : '' ?>>
            Thanh toán cho đơn này hiện không khả dụng. Nếu đã gửi tiền, hãy liên hệ quầy vé và cung cấp mã đơn.
        </p>
        <?php if ($canNotify) : ?>
            <form method="post" action="<?= $base ?>/payment/notify">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <button class="button button-outline">Tôi đã chuyển khoản</button>
            </form>
        <?php endif; ?>
        <?php if ($poll) : ?><p><a class="text-link" href="<?= $base ?>/payment">Cập nhật trạng thái</a></p><?php endif; ?>
    </section>
    <section class="panel form-stack checkout-summary" aria-label="Tóm tắt đơn">
        <h2>Thông tin đơn</h2>
        <p class="order-code"><?= $code ?></p>
        <dl class="summary-lines">
            <div><dt>Suất chiếu</dt><dd><?= CinemaDates::local($booking['gio_bat_dau'])->format('H:i · d/m/Y') ?></dd></div>
            <div><dt>Vé × <?= count($seats) ?></dt><dd><?= $money(array_sum(array_column($seats, 'gia'))) ?></dd></div>
            <div><dt>Giảm giá</dt><dd><?= $money($booking['tien_giam']) ?></dd></div>
            <div class="summary-total"><dt>Phải thanh toán</dt><dd><?= $money($booking['tong_tien']) ?></dd></div>
            <div><dt>Thanh toán</dt><dd><?= View::render('partials/status', ['status' => $confirmed || $review ? $payment['trang_thai'] : ($booking['trang_thai'] === 'EXPIRED' ? 'EXPIRED' : $payment['trang_thai'])]) ?></dd></div>
        </dl>
        <?= View::render('partials/order-combos', compact('combos')) ?>
    </section>
</div>
