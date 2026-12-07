<?php
use App\Core\Csrf;
use App\Core\View;
?>
<section class="page-heading">
    <p><a href="/admin/payments">Quản lý thanh toán</a></p>
    <h1>Cài đặt thanh toán</h1>
    <?php if ($manualTest) : ?>
        <p class="alert alert-error">Chế độ kiểm thử. Chỉ nhập dữ liệu giả lập.</p>
    <?php elseif (!$manualEnabled) : ?>
        <p class="muted">Có thể lưu cấu hình trước. Thanh toán thủ công hiện chưa được mở cho khách.</p>
    <?php endif; ?>
</section>
<form method="post" enctype="multipart/form-data" action="<?= View::escape($action) ?>" class="panel admin-form">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <input type="hidden" name="version" value="<?= View::escape($profile['version']) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <label for="bank">Tên ngân hàng</label>
    <input id="bank" name="bank" maxlength="100" value="<?= View::escape($draft['bank']) ?>" autocomplete="off">
    <label for="account">Số tài khoản</label>
    <input id="account" name="account" inputmode="numeric" maxlength="32" value="<?= View::escape($draft['account']) ?>" autocomplete="off">
    <label for="holder">Tên chủ tài khoản</label>
    <input id="holder" name="holder" maxlength="150" value="<?= View::escape($draft['holder']) ?>" autocomplete="off">
    <label for="bank_qr">Ảnh QR ngân hàng</label>
    <input id="bank_qr" name="bank_qr" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="bank-qr-help">
    <p id="bank-qr-help" class="muted">PNG, JPEG hoặc WebP, tối đa 2 MiB. Mỗi cạnh từ 160 đến 2.048 px. Để trống để giữ ảnh đã lưu.</p>
    <?php if ($profile['qr'] !== '') : ?><img class="bank-qr-preview" src="/admin/payment-settings/qr" alt="Ảnh QR ngân hàng đã lưu" width="220" height="220"><?php endif; ?>
    <label class="admin-check"><input type="checkbox" name="bank_enabled" value="1" <?= $draft['bank_enabled'] ? 'checked' : '' ?>> Cho phép chuyển khoản QR</label>
    <label class="admin-check"><input type="checkbox" name="cash_enabled" value="1" <?= $draft['cash_enabled'] ? 'checked' : '' ?>> Cho phép thanh toán tiền mặt tại quầy</label>
    <label for="instructions">Hướng dẫn thanh toán</label>
    <textarea id="instructions" name="instructions" maxlength="1000" rows="4"><?= View::escape($draft['instructions']) ?></textarea>
    <div class="actions"><button class="button" type="submit">Lưu cài đặt</button></div>
</form>
