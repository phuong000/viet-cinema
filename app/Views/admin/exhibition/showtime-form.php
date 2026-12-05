<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Exhibition\Exhibition;
use App\Services\Exhibition\ExhibitionEditor;
$value = static fn (string $field): string => is_scalar($values[$field] ?? null) ? (string) $values[$field] : '';
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-form" method="post" action="<?= View::escape($action) ?>">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <label for="showtime-movie">Phim</label>
    <select id="showtime-movie" name="ma_phim" required>
        <option value="">Chọn phim</option>
        <?php foreach ($movies as $movie) : ?>
            <option value="<?= View::escape((string) $movie['ma_phim']) ?>"<?= $value('ma_phim') === (string) $movie['ma_phim'] ? ' selected' : '' ?>>
                <?= View::escape($movie['ten_phim']) ?> · <?= View::escape($movie['trang_thai']) ?> · <?= (int) $movie['thoi_luong'] ?> phút
            </option>
        <?php endforeach; ?>
    </select>
    <label for="showtime-room">Phòng chiếu</label>
    <select id="showtime-room" name="ma_phong" required>
        <option value="">Chọn phòng</option>
        <?php foreach ($rooms as $room) : ?>
            <?php $selected = $value('ma_phong') === (string) $room['ma_phong']; ?>
            <option value="<?= View::escape((string) $room['ma_phong']) ?>"<?= $selected ? ' selected' : '' ?>
                <?= $room['trang_thai'] !== 'ACTIVE' && ($creating || !$selected) ? 'disabled' : '' ?>>
                <?= View::escape($room['ten_phong']) ?> · <?= (int) $room['seat_count'] ?> ghế ·
                <?= View::escape(Exhibition::ROOM_STATUSES[$room['trang_thai']]) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <div class="admin-fields">
        <div><label for="showtime-start">Bắt đầu (giờ Việt Nam)</label>
            <input id="showtime-start" name="gio_bat_dau" type="datetime-local" step="1" value="<?= View::escape($value('gio_bat_dau')) ?>" required></div>
        <div><label for="showtime-format">Định dạng</label>
            <input id="showtime-format" name="dinh_dang" maxlength="40" value="<?= View::escape($value('dinh_dang')) ?>" required></div>
        <div><label for="showtime-price">Giá vé (VND)</label>
            <input id="showtime-price" name="gia_ve" type="number" min="0" step="1" value="<?= View::escape($value('gia_ve')) ?>" required></div>
        <div><label for="showtime-status">Trạng thái</label>
            <select id="showtime-status" name="trang_thai">
                <?php foreach (ExhibitionEditor::SHOWTIME_STATUSES as $status => $label) : ?>
                    <option value="<?= View::escape($status) ?>"<?= $value('trang_thai') === $status ? ' selected' : '' ?>>
                        <?= View::escape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select></div>
    </div>
    <p class="muted">Tạo suất hoặc mở bán cần phòng đang hoạt động. Hai suất trong cùng phòng cách nhau tối thiểu 15 phút.</p>
    <div class="actions">
        <button class="button" type="submit">Lưu suất chiếu</button>
        <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
    </div>
</form>
