<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Exhibition\Exhibition;
?>
<section class="page-heading admin-heading">
    <div><h1>Phòng chiếu</h1><p class="muted">Quản lý phòng và sơ đồ ghế theo từng phòng.</p></div>
    <a class="button" href="/admin/rooms/new">Thêm phòng</a>
</section>
<?php if ($rooms === []) : ?>
    <p class="panel empty-state">Chưa có phòng chiếu.</p>
<?php else : ?>
    <?= View::render('admin/record-filter', ['recordList' => 'room-records', 'recordStatuses' => Exhibition::ROOM_STATUSES]) ?>
    <ul id="room-records" class="admin-records" aria-label="Danh sách phòng chiếu">
        <?php foreach ($rooms as $room) : ?>
            <?php $id = View::escape((string) $room['ma_phong']); ?>
            <li class="panel admin-record" data-status="<?= View::escape($room['trang_thai']) ?>">
                <div>
                    <h2><?= View::escape($room['ten_phong']) ?></h2>
                    <p><?= (int) $room['so_hang'] ?> hàng × <?= (int) $room['so_ghe_moi_hang'] ?> ghế ·
                        <?= (int) $room['seat_count'] ?> ghế đã tạo · <?= (int) $room['showtime_count'] ?> suất</p>
                    <p><?= View::render('partials/status', ['status' => $room['trang_thai']]) ?>
                        <?php if ($room['trang_thai'] === 'ACTIVE') : ?>
                            <?= (int) $room['open_count'] ?> suất tương lai đang mở bán
                        <?php elseif ((int) $room['open_count'] > 0) : ?>
                            <?= (int) $room['open_count'] ?> suất tương lai tạm dừng bán
                        <?php endif; ?>
                    </p>
                </div>
                <div class="admin-actions">
                    <a class="text-link" href="/admin/rooms/<?= $id ?>/seats">Sơ đồ ghế</a>
                    <a class="text-link" href="/admin/rooms/<?= $id ?>/edit">Sửa</a>
                    <a class="text-link" href="/admin/rooms/<?= $id ?>/delete">Xóa</a>
                    <?php if ((int) $room['open_count'] > 0) : ?>
                        <form method="post" action="/admin/rooms/<?= $id ?>/close-sales">
                            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                            <button class="button button-outline">Đóng bán các suất</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
