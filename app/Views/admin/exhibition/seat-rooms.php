<?php use App\Core\View; ?>
<section class="page-heading">
    <h1>Quản lý ghế</h1>
    <p class="lead">Chọn phòng chiếu để xem, thêm hoặc sửa ghế.</p>
</section>
<?php if ($rooms === []) : ?>
    <p class="panel empty-state">Chưa có phòng chiếu.</p>
<?php else : ?>
    <?= View::render('admin/record-filter', ['recordList' => 'seat-rooms']) ?>
    <ul id="seat-rooms" class="admin-records" aria-label="Phòng chiếu có sơ đồ ghế">
        <?php foreach ($rooms as $room) : ?>
            <li class="panel admin-record">
                <div><h2><?= View::escape($room['ten_phong']) ?></h2>
                    <p><?= (int) $room['seat_count'] ?> ghế · <?= (int) $room['so_hang'] ?> hàng</p></div>
                <a class="button button-outline button-small" href="/admin/rooms/<?= View::escape((string) $room['ma_phong']) ?>/seats">Sơ đồ ghế</a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
