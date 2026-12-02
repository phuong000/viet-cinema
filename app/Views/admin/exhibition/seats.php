<?php use App\Core\View; ?>
<section class="page-heading admin-heading">
    <div><h1>Sơ đồ ghế · <?= View::escape($room['ten_phong']) ?></h1>
        <p class="muted"><?= (int) $room['so_hang'] ?> hàng × <?= (int) $room['so_ghe_moi_hang'] ?> ghế tối đa mỗi hàng</p></div>
    <a class="button" href="/admin/rooms/<?= View::escape((string) $room['ma_phong']) ?>/seats/new">Thêm ghế</a>
</section>
<p class="actions"><a class="button button-outline" href="/admin/rooms">Quản lý phòng</a></p>
<?php if ($seats === []) : ?>
    <p class="panel empty-state">Phòng chưa có ghế. Tạo sơ đồ ghế để mở bán suất chiếu.</p>
<?php else : ?>
    <?= View::render('admin/record-filter', ['recordList' => 'seat-records', 'recordStatuses' => ['STANDARD' => 'Ghế thường', 'VIP' => 'Ghế VIP'], 'filterLabel' => 'Loại ghế']) ?>
    <ul id="seat-records" class="admin-records" aria-label="Danh sách ghế">
        <?php foreach ($seats as $seat) : ?>
            <?php $id = View::escape((string) $seat['ma_ghe']); ?>
            <li class="panel admin-record" data-status="<?= View::escape($seat['loai_ghe']) ?>">
                <div><h2><?= View::escape($seat['hang_ghe'] . $seat['so_ghe']) ?></h2>
                    <p><?= View::escape($seat['loai_ghe']) ?><?= $seat['has_history'] ? ' · Có lịch sử đặt (khóa sửa/xóa)' : '' ?></p></div>
                <div class="admin-actions">
                    <a class="text-link" href="/admin/rooms/<?= View::escape((string) $room['ma_phong']) ?>/seats/<?= $id ?>/edit">Sửa</a>
                    <a class="text-link" href="/admin/rooms/<?= View::escape((string) $room['ma_phong']) ?>/seats/<?= $id ?>/delete">Xóa</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
