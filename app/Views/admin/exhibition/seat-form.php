<?php
use App\Core\Csrf;
use App\Core\View;
$value = static fn (string $field): string => is_scalar($values[$field] ?? null) ? (string) $values[$field] : '';
?>
<section class="page-heading"><h1><?= View::escape($title) ?> · <?= View::escape($room['ten_phong']) ?></h1></section>
<form class="panel admin-form" method="post" action="<?= View::escape($action) ?>">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <div class="admin-fields">
        <div><label for="seat-row">Hàng ghế</label>
            <input id="seat-row" name="hang_ghe" maxlength="8" value="<?= View::escape($value('hang_ghe')) ?>" required></div>
        <div><label for="seat-number">Số ghế</label>
            <input id="seat-number" name="so_ghe" type="number" min="1" max="200" value="<?= View::escape($value('so_ghe')) ?>" required></div>
    </div>
    <label for="seat-type">Loại ghế</label>
    <input id="seat-type" name="loai_ghe" list="seat-types" maxlength="40" value="<?= View::escape($value('loai_ghe')) ?>" required>
    <datalist id="seat-types"><option value="STANDARD"><option value="VIP"><option value="COUPLE"></datalist>
    <p class="muted">Vị trí phải nằm trong kích thước phòng và chưa được sử dụng.</p>
    <div class="actions">
        <button class="button" type="submit">Lưu ghế</button>
        <a class="button button-outline" href="/admin/rooms/<?= View::escape((string) $room['ma_phong']) ?>/seats">Quay lại</a>
    </div>
</form>
