<?php
use App\Core\Csrf;
use App\Core\View;
use App\Services\Movies\CatalogEditor;

$value = static fn (string $field): string => is_scalar($values[$field] ?? null) ? (string) $values[$field] : '';
$selected = is_array($values['categories'] ?? null) ? $values['categories'] : [];
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-form" method="post" enctype="multipart/form-data" action="<?= View::escape($action) ?>">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <label for="movie-title">Tên phim</label>
    <input id="movie-title" name="ten_phim" maxlength="200" value="<?= View::escape($value('ten_phim')) ?>" required>
    <div class="admin-fields">
        <div>
            <label for="movie-duration">Thời lượng (phút)</label>
            <input id="movie-duration" name="thoi_luong" type="number" min="1" max="65535" value="<?= View::escape($value('thoi_luong')) ?>" required>
        </div>
        <div>
            <label for="movie-age">Giới hạn tuổi</label>
            <input id="movie-age" name="gioi_han_tuoi" type="number" min="0" max="255" value="<?= View::escape($value('gioi_han_tuoi')) ?>">
        </div>
        <div>
            <label for="movie-release">Ngày công chiếu</label>
            <input id="movie-release" name="ngay_khoi_chieu" type="date" value="<?= View::escape($value('ngay_khoi_chieu')) ?>">
        </div>
        <div>
            <label for="movie-end">Ngày kết thúc</label>
            <input id="movie-end" name="ngay_ket_thuc" type="date" value="<?= View::escape($value('ngay_ket_thuc')) ?>">
        </div>
    </div>
    <label for="movie-director">Đạo diễn</label>
    <input id="movie-director" name="dao_dien" maxlength="255" value="<?= View::escape($value('dao_dien')) ?>">
    <label for="movie-cast">Diễn viên</label>
    <textarea id="movie-cast" name="dien_vien" rows="2" maxlength="4000"><?= View::escape($value('dien_vien')) ?></textarea>
    <label for="movie-description">Nội dung</label>
    <textarea id="movie-description" name="mo_ta" rows="5" maxlength="5000"><?= View::escape($value('mo_ta')) ?></textarea>
    <label for="movie-status">Trạng thái công bố</label>
    <select id="movie-status" name="trang_thai">
        <?php foreach (CatalogEditor::STATUSES as $status => $label) : ?>
            <option value="<?= View::escape($status) ?>"<?= $status === $value('trang_thai') ? ' selected' : '' ?>><?= View::escape($label) ?></option>
        <?php endforeach; ?>
    </select>
    <fieldset class="category-options">
        <legend>Thể loại</legend>
        <?php if ($categories === []) : ?>
            <p><a class="text-link" href="/admin/categories/new">Thêm thể loại trước khi công bố phim.</a></p>
        <?php endif; ?>
        <?php foreach ($categories as $category) : ?>
            <?php $id = (string) $category['ma_the_loai']; ?>
            <label><input name="categories[]" type="checkbox" value="<?= View::escape($id) ?>"<?= in_array($id, $selected, true) ? ' checked' : '' ?>>
                <span><?= View::escape($category['ten_the_loai']) ?></span></label>
        <?php endforeach; ?>
    </fieldset>
    <label for="movie-poster">Poster phim</label>
    <input id="movie-poster" type="file" name="poster" accept="image/jpeg,image/png,image/webp" aria-describedby="movie-poster-note">
    <p id="movie-poster-note" class="muted">JPEG, PNG hoặc WebP, tối đa 4 MiB. Để trống để giữ poster hiện tại.</p>
    <div class="actions">
        <button class="button" type="submit">Lưu phim</button>
        <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
    </div>
</form>
