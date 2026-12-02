<?php use App\Core\View; ?>
<div class="order-customer">
    <h3>Thông tin người đặt</h3>
    <?php if ($order['nguoi_dat_ho_ten'] === null) : ?>
        <p class="muted">Đơn này chưa có thông tin người đặt được lưu.</p>
    <?php else : ?>
        <dl class="order-contact">
            <dt>Họ và tên</dt><dd><?= View::escape($order['nguoi_dat_ho_ten']) ?></dd>
            <dt>Email</dt><dd><?= View::escape($order['nguoi_dat_email']) ?></dd>
            <dt>Số điện thoại</dt><dd><?= View::escape($order['nguoi_dat_so_dien_thoai']) ?></dd>
            <?php if ($order['nguoi_dat_ghi_chu'] !== null) : ?>
                <dt>Ghi chú</dt><dd class="order-note"><?= View::escape($order['nguoi_dat_ghi_chu']) ?></dd>
            <?php endif; ?>
        </dl>
    <?php endif; ?>
</div>
