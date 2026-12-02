<?php use App\Core\View; ?>
<form class="panel catalog-filter" method="get" action="<?= View::escape($action) ?>">
    <div>
        <label for="catalog-q">Tên phim, đạo diễn hoặc thể loại</label>
        <input id="catalog-q" type="search" name="q" value="<?= View::escape($search) ?>" maxlength="100">
    </div>
    <div>
        <label for="catalog-category">Thể loại</label>
        <select id="catalog-category" name="category">
            <option value="">Tất cả thể loại</option>
            <?php foreach ($categories as $option) : ?>
                <?php $optionId = (string) $option['ma_the_loai']; ?>
                <option value="<?= View::escape($optionId) ?>"<?= $optionId === $category ? ' selected' : '' ?>><?= View::escape($option['ten_the_loai']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if (isset($screeningStatuses)) : ?>
        <div>
            <label for="catalog-status">Trạng thái chiếu</label>
            <select id="catalog-status" name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($screeningStatuses as $key => $label) : ?>
                    <option value="<?= View::escape($key) ?>"<?= $key === $screening ? ' selected' : '' ?>><?= View::escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <button class="button" type="submit">Tìm phim</button>
</form>
