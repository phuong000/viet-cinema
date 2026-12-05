<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Exhibition\Exhibition;
$value = static fn (string $field): string => is_scalar($values[$field] ?? null) ? (string) $values[$field] : '';
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-form" method="post" action="<?= View::escape($action) ?>">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <label for="room-name">Tên phòng</label>
    <input id="room-name" name="ten_phong" maxlength="100" value="<?= View::escape($value('ten_phong')) ?>" required>
    <div class="admin-fields">
        <div><label for="room-rows">Số hàng</label>
            <input id="room-rows" name="so_hang" type="number" min="1" max="200" value="<?= View::escape($value('so_hang')) ?>" required></div>
        <div><label for="room-columns">Ghế tối đa mỗi hàng</label>
            <input id="room-columns" name="so_ghe_moi_hang" type="number" min="1" max="200" value="<?= View::escape($value('so_ghe_moi_hang')) ?>" required></div>
    </div>
    <label for="room-status">Trạng thái phòng</label>
    <select id="room-status" name="trang_thai" required aria-describedby="room-status-help">
        <?php foreach (Exhibition::ROOM_STATUSES as $status => $label) : ?>
            <option value="<?= View::escape($status) ?>"<?= $value('trang_thai') === $status ? ' selected' : '' ?>>
                <?= View::escape($label) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p class="muted" id="room-status-help">Ngừng hoạt động hoặc bảo trì sẽ tạm dừng giữ ghế mới.
        Đơn hiện có và lịch chiếu được giữ lại.</p>
    <p class="muted">Kích thước phải chứa toàn bộ vị trí ghế hiện có.</p>
    <div class="actions">
        <button class="button" type="submit">Lưu phòng</button>
        <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
    </div>
</form>
