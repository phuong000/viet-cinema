<?php
use App\Core\Csrf;
use App\Core\View;
use App\Services\Admin\TableCell;
use App\Services\Booking\PaymentMode;

$bank = $payment['phuong_thuc'] === PaymentMode::BANK_QR;
$status = $payment['trang_thai'] === 'PENDING' && $payment['order_status'] === 'EXPIRED' ? 'EXPIRED' : $payment['trang_thai'];
$reasons = [
    'HOLD_EXPIRED' => 'Hết thời hạn giữ ghế', 'ORDER_UNAVAILABLE' => 'Đơn không còn khả dụng',
    'SHOW_UNAVAILABLE' => 'Suất chiếu không còn mở bán', 'SEATS_UNAVAILABLE' => 'Ghế không còn được giữ',
    'SNAPSHOT_CHANGED' => 'Tổng tiền đơn có sai lệch', 'UNDERPAID' => 'Nhận thiếu tiền', 'OVERPAID' => 'Nhận thừa tiền',
];
?>
<section class="page-heading">
    <p><a href="<?= View::escape($back) ?>">Quay lại danh sách thanh toán</a></p>
    <h1>Chi tiết thanh toán</h1>
</section>
<section class="panel admin-form" aria-label="Thông tin giao dịch">
    <h2>Giao dịch #<?= View::escape((string) $payment['ma_thanh_toan']) ?></h2>
    <?php if (!$manual) : ?><p class="muted">Giao dịch mô phỏng hoặc giao dịch nội bộ trong lịch sử.</p><?php endif; ?>
    <dl class="order-contact">
        <dt>Mã đơn</dt><dd><a href="/admin/bookings/<?= View::escape($payment['ma_dat_ve']) ?>"><?= View::escape($payment['ma_dat_ve']) ?></a></dd>
        <dt>Khách hàng</dt><dd><?= View::escape($payment['customer']) ?></dd>
        <dt>Phim</dt><dd><?= View::escape($payment['ten_phim']) ?></dd>
        <dt>Phương thức</dt><dd><?= TableCell::text('phuong_thuc', 'method', $payment) ?></dd>
        <dt>Số tiền phải thu</dt><dd><?= TableCell::text('so_tien', 'money', $payment) ?></dd>
        <dt>Số tiền thực nhận</dt><dd><?= TableCell::text('so_tien_nhan', 'money-null', $payment) ?></dd>
        <dt>Thời gian tạo giao dịch</dt><dd><?= TableCell::text('tao_luc', 'datetime-null', $payment) ?></dd>
        <dt>Thời gian xác nhận</dt><dd><?= TableCell::text('ngay_thanh_toan', 'datetime-null', $payment) ?></dd>
        <dt>Cập nhật lúc</dt><dd><?= TableCell::text('cap_nhat_luc', 'datetime', $payment) ?></dd>
        <dt>Trạng thái</dt><dd><?= View::render('partials/status', compact('status')) ?></dd>
        <?php if ($manual) : ?>
            <?php if ($bank) : ?>
                <dt>Nội dung chuyển khoản</dt><dd><code>VC<?= View::escape($payment['ma_dat_ve']) ?></code></dd>
                <dt>Khách báo đã chuyển</dt><dd><?= TableCell::text('bao_chuyen_khoan_luc', 'datetime-null', $payment) ?></dd>
                <dt>Mã giao dịch ngân hàng</dt><dd><?= View::escape($payment['ma_giao_dich_ngan_hang'] ?? '—') ?></dd>
            <?php endif; ?>
            <dt>Người đối soát</dt><dd><?= View::escape($payment['reviewer_name'] ?? '—') ?></dd>
            <dt>Thời gian đối soát</dt><dd><?= TableCell::text('doi_soat_luc', 'datetime-null', $payment) ?></dd>
            <dt>Bằng chứng đối soát</dt><dd><?= View::escape($payment['ghi_chu_doi_soat'] ?? '—') ?></dd>
            <?php if ($payment['ly_do_doi_soat'] !== null) : ?>
                <dt>Lý do cần xử lý thủ công</dt><dd><?= View::escape($reasons[$payment['ly_do_doi_soat']] ?? $payment['ly_do_doi_soat']) ?></dd>
            <?php endif; ?>
        <?php endif; ?>
    </dl>
    <?php if ($canConfirm) : ?>
        <p><button type="button" class="button" data-open-manual-confirmation hidden>Xác nhận đã thanh toán</button></p>
        <dialog class="admin-payment-dialog" open data-manual-confirmation <?= $problem === null ? '' : 'data-reopen' ?> aria-labelledby="manual-confirmation-heading">
            <form class="admin-form form-stack" method="post" action="<?= View::escape($action) ?>">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <h2 id="manual-confirmation-heading">Xác nhận đã thanh toán</h2>
                <p><?= $bank ? 'Đối chiếu khoản ghi có thực tế trong ngân hàng, tài khoản nhận, mã đơn và số tiền.' : 'Kiểm đếm tiền tại quầy và đối chiếu mã đơn trước khi xác nhận.' ?></p>
                <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
                <label>Số tiền thực nhận (₫) <input name="amount_received" inputmode="numeric" pattern="[1-9][0-9]{0,13}" maxlength="14" required></label>
                <?php if ($bank) : ?>
                    <label>Mã giao dịch ngân hàng <input name="bank_reference" maxlength="96" required></label>
                <?php endif; ?>
                <label><?= $bank ? 'Ghi chú đối soát sao kê' : 'Mã biên nhận hoặc ghi chú thu tiền' ?>
                    <textarea name="evidence" rows="3" maxlength="500" required></textarea>
                </label>
                <label class="admin-check"><input type="checkbox" name="checked_receipt" value="1" required> Tôi đã kiểm tra khoản tiền thực nhận.</label>
                <div class="actions">
                    <button class="button" type="submit">Ghi nhận xác nhận</button>
                    <button class="button button-outline" type="button" data-cancel-manual-confirmation hidden>Quay lại</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</section>
