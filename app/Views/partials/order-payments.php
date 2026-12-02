<?php use App\Core\View; ?>
<?php if ($payments === []) : ?><p>Chưa có giao dịch.</p><?php endif; ?>
<?php foreach ($payments as $payment) : ?>
    <?php
    $at = (new DateTimeImmutable($payment['ngay_thanh_toan'] ?? $payment['cap_nhat_luc'], new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
    ?>
    <p>#<?= View::escape((string) $payment['ma_thanh_toan']) ?> · <?= View::escape($payment['phuong_thuc']) ?>
        · <?= View::escape($payment['trang_thai']) ?> · <?= number_format((int) $payment['so_tien'], 0, ',', '.') ?> ₫
        · <?= $at->format('d/m/Y H:i') ?></p>
<?php endforeach; ?>
