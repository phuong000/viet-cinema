<?php
use App\Core\View;
use App\Models\Exhibition\Exhibition;
use App\Services\Exhibition\ExhibitionEditor;
$timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
?>
<section class="page-heading admin-heading">
    <div><h1>Suất chiếu</h1><p class="muted"><?= count($showtimes) ?> suất trong hệ thống</p></div>
    <a class="button" href="/admin/showtimes/new">Thêm suất chiếu</a>
</section>
<?php if ($showtimes === []) : ?>
    <p class="panel empty-state">Chưa có suất chiếu.</p>
<?php else : ?>
    <?= View::render('admin/record-filter', ['recordList' => 'showtime-records', 'recordStatuses' => ExhibitionEditor::SHOWTIME_STATUSES]) ?>
    <ul id="showtime-records" class="admin-records" aria-label="Danh sách suất chiếu">
        <?php foreach ($showtimes as $showtime) : ?>
            <?php
            $id = View::escape((string) $showtime['ma_suat']);
            $start = (new DateTimeImmutable($showtime['gio_bat_dau'], new DateTimeZone('UTC')))->setTimezone($timezone);
            ?>
            <li class="panel admin-record" data-status="<?= View::escape($showtime['trang_thai']) ?>">
                <div>
                    <h2><?= View::escape($showtime['ten_phim']) ?></h2>
                    <p><?= $start->format('d/m/Y H:i') ?> · <?= View::escape($showtime['ten_phong']) ?> ·
                        <?= number_format((int) $showtime['gia_ve'], 0, ',', '.') ?> ₫</p>
                    <?= View::render('partials/status', ['status' => $showtime['trang_thai']]) ?>
                    <?php if ($showtime['trang_thai_phong'] !== 'ACTIVE' && $showtime['trang_thai'] === 'OPEN'
                        && $start->getTimestamp() > time()) : ?>
                        <p>Tạm dừng bán · <?= View::escape(Exhibition::ROOM_STATUSES[$showtime['trang_thai_phong']]) ?></p>
                    <?php endif; ?>
                </div>
                <div class="admin-actions">
                    <a class="text-link" href="/admin/showtimes/<?= $id ?>/edit">Sửa</a>
                    <a class="text-link" href="/admin/showtimes/<?= $id ?>/delete">Xóa</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
