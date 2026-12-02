<?php
use App\Core\View;
$base = '/admin/' . $resource;
$isTicket = $resource === 'tickets';
$isPayment = $resource === 'payments';
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-filter" method="get" action="<?= $base ?>">
    <label><?= $isTicket ? 'Mã vé, mã đơn hoặc nội dung quét QR' : 'Tìm kiếm' ?>
        <input name="q" type="search" value="<?= View::escape($search) ?>" maxlength="100" autocomplete="off">
    </label>
    <button class="button">Tìm</button>
</form>
<?php if ($rows === []) : ?>
    <p class="panel empty-state">Không có dữ liệu phù hợp.</p>
<?php else : ?>
    <div class="panel admin-table-panel">
        <table class="admin-table">
            <thead><tr>
                <th scope="col"><?= $isPayment ? 'Giao dịch' : 'Phim' ?></th>
                <th scope="col"><?= $isTicket ? 'Ghế' : ($isPayment ? 'Phương thức' : 'Khách hàng') ?></th>
                <th scope="col"><?= $isTicket ? 'Mã vé' : 'Số tiền' ?></th>
                <th scope="col">Trạng thái</th><th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <?php $code = View::escape($row['ma_dat_ve']); ?>
                    <tr class="admin-record">
                        <th scope="row">
                            <?= View::escape($row['ten_phim'] ?? ('#' . $row['ma_thanh_toan'])) ?>
                            <small class="order-code"><?= $code ?></small>
                        </th>
                        <?php if ($isTicket) : ?>
                            <td data-label="Ghế"><?= View::escape($row['hang_ghe'] . $row['so_ghe']) ?></td>
                            <td data-label="Mã vé"><span class="order-code"><?= View::escape($row['ma_ve']) ?></span></td>
                        <?php else : ?>
                            <td data-label="<?= $isPayment ? 'Phương thức' : 'Khách hàng' ?>">
                                <?= View::escape($isPayment ? $row['phuong_thuc'] : ($row['nguoi_dat_ho_ten'] ?? $row['ho_ten'])) ?>
                                <?php if (!$isPayment && $row['nguoi_dat_ho_ten'] === null) : ?><small>Tên tài khoản</small><?php endif; ?>
                            </td>
                            <td data-label="Số tiền"><?= number_format((int) ($isPayment ? $row['so_tien'] : $row['tong_tien']), 0, ',', '.') ?> ₫</td>
                        <?php endif; ?>
                        <td data-label="Trạng thái"><?= View::render('partials/status', ['status' => $row['trang_thai']]) ?></td>
                        <td class="table-action">
                            <?php if ($isTicket) : ?>
                                <a class="button button-outline button-small" href="/admin/tickets/<?= View::escape($row['ma_ve']) ?>">Kiểm tra vé</a>
                            <?php else : ?>
                                <a class="button button-outline button-small" href="/admin/bookings/<?= $code ?>">Chi tiết đơn</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= View::render('admin/sales/pages', compact('base', 'search', 'page', 'hasNext')) ?>
