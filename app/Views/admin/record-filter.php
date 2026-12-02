<?php use App\Core\View; ?>
<div class="panel admin-filter" data-record-filter="<?= View::escape($recordList) ?>" hidden>
    <label>Tìm trong danh sách
        <input type="search" data-record-search maxlength="100">
    </label>
    <?php if (!empty($recordStatuses)) : ?>
        <label><?= View::escape($filterLabel ?? 'Trạng thái') ?>
            <select data-record-status>
                <option value="">Tất cả</option>
                <?php foreach ($recordStatuses as $value => $label) : ?>
                    <option value="<?= View::escape($value) ?>"><?= View::escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>
    <div class="admin-filter-pager">
        <button class="button button-outline button-small" type="button" data-record-prev>Trang trước</button>
        <span class="muted" data-record-count role="status"></span>
        <button class="button button-outline button-small" type="button" data-record-next>Trang tiếp</button>
    </div>
</div>
