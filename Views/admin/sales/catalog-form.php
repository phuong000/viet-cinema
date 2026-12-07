<?php
use App\Core\Csrf;
use App\Core\View;
use App\Helpers\ComboImage;

$value = static fn (string $key): string => View::escape(is_scalar($values[$key] ?? null) ? (string) $values[$key] : '');
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-form" method="post" action="<?= View::escape($action) ?>">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <?php if ($resource === 'combos') : ?>
        <label for="ten_combo">Tên combo</label><input id="ten_combo" name="ten_combo" maxlength="150" required value="<?= $value('ten_combo') ?>">
        <label for="mo_ta">Mô tả</label><textarea id="mo_ta" name="mo_ta" maxlength="1000"><?= $value('mo_ta') ?></textarea>
        <label for="gia">Giá (VND)</label><input id="gia" name="gia" type="number" required min="0" max="99999999999999" value="<?= $value('gia') ?>">
        <label for="hinh_anh">Đường dẫn ảnh</label><input id="hinh_anh" name="hinh_anh" type="text" placeholder="https://…" maxlength="2048" value="<?= $value('hinh_anh') ?>">
        <?php $image = ComboImage::forCombo($values); $fallback = ComboImage::fallback()['url']; ?>
        <img class="admin-combo-preview" src="<?= View::escape($image['url']) ?>" alt="Ảnh xem trước combo"
            width="200" height="150" decoding="async" referrerpolicy="no-referrer"
            data-admin-combo-preview data-preview-fallback="<?= View::escape($fallback) ?>"
            <?php if ($image['url'] !== $fallback) : ?>data-dt-fallback="<?= View::escape($fallback) ?>"<?php endif; ?>>
    <?php else : ?>
        <label for="ma_code">Mã giảm giá</label><input id="ma_code" name="ma_code" maxlength="40" required value="<?= $value('ma_code') ?>">
        <label for="loai_giam">Loại giảm</label>
        <select id="loai_giam" name="loai_giam">
            <option value="FIXED">Theo số tiền</option>
            <option value="PERCENT" <?= $value('loai_giam') === 'PERCENT' ? 'selected' : '' ?>>Theo phần trăm</option>
        </select>
        <label for="gia_tri_giam">Giá trị</label><input id="gia_tri_giam" name="gia_tri_giam" type="number" min="0.01" step="0.01" required value="<?= $value('gia_tri_giam') ?>">
        <label for="han_su_dung">Hạn sử dụng (giờ Việt Nam)</label><input id="han_su_dung" name="han_su_dung" type="datetime-local" required value="<?= $value('han_su_dung') ?>">
        <label for="so_lan_toi_da">Số lượt tối đa</label><input id="so_lan_toi_da" name="so_lan_toi_da" type="number" min="1" required value="<?= $value('so_lan_toi_da') ?>">
    <?php endif; ?>
    <label class="admin-check"><input type="checkbox" name="hoat_dong" value="1" <?= $value('hoat_dong') === '1' ? 'checked' : '' ?>> Hoạt động</label>
    <div class="actions"><button class="button">Lưu</button><a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a></div>
</form>
