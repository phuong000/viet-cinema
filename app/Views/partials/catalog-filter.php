<?php use App\Core\View; use App\Helpers\CinemaDates; ?>
<form class="panel catalog-filter customer-catalog-filter" method="get" action="<?= View::escape($action) ?>">
    <?php foreach (['collection', 'top'] as $key) : ?>
        <?php if (isset($filters[$key])) : ?><input type="hidden" name="<?= $key ?>" value="<?= View::escape($filters[$key]) ?>"><?php endif; ?>
    <?php endforeach; ?>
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
    <label>Giới hạn độ tuổi
        <select name="age"><option value="">Tất cả độ tuổi</option>
            <?php foreach ($ages as $age) : ?><option value="<?= (int) $age ?>" <?= (string) $age === ($filters['age'] ?? '') ? 'selected' : '' ?>>
                <?= View::escape(CinemaDates::age($age)) ?></option><?php endforeach; ?>
        </select>
    </label>
    <?php foreach (['release_from' => 'Công chiếu từ', 'release_to' => 'Công chiếu đến'] as $key => $label) : ?>
        <label><?= $label ?><input type="date" name="<?= $key ?>" value="<?= View::escape($filters[$key] ?? '') ?>"></label>
    <?php endforeach; ?>
    <?php if ($hasRatings || isset($filters['rating'])) : ?>
        <label>Điểm đánh giá
            <select name="rating"><option value="">Mọi mức điểm</option>
                <?php for ($rating = 1; $rating <= 5; $rating++) : ?><option value="<?= $rating ?>" <?= (string) $rating === ($filters['rating'] ?? '') ? 'selected' : '' ?>>
                    Từ <?= $rating ?> sao</option><?php endfor; ?>
            </select>
        </label>
    <?php endif; ?>
    <label>Sắp xếp
        <select name="sort">
            <?php foreach ($sorts as $key => $label) : ?><option value="<?= $key ?>" <?= $key === ($filters['sort'] ?? 'release') ? 'selected' : '' ?>>
                <?= View::escape($label) ?></option><?php endforeach; ?>
        </select>
    </label>
    <div class="customer-filter-actions"><button class="button" type="submit">Tìm phim</button>
        <a class="button button-outline" href="/movies">Đặt lại</a></div>
</form>
