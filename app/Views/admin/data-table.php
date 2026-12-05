<?php
use App\Core\View;
use App\Models\Admin\DataTable;
use App\Services\Admin\ListLocation;
use App\Services\Admin\TableCell;

$columns = $table['columns'];
$reset = ListLocation::url($base, $context);
$filterInputs = array_diff_key($table['filters'] ?? [], $fixed);
$queryState = array_intersect_key($state, array_flip(['view']));
$actionData = compact('key', 'link', 'actor', 'escape');
?>
<section class="dt-panel panel" data-admin-table="<?= $escape($key) ?>" aria-label="<?= $escape($heading) ?>">
    <form class="dt-filters" method="get" action="<?= $escape($base) ?>" aria-label="Bộ lọc danh sách">
        <?php foreach ($queryState as $name => $value) : ?><input type="hidden" name="<?= $escape($name) ?>" value="<?= $escape((string) $value) ?>"><?php endforeach; ?>
        <label class="dt-search"><?= $escape($table['searchLabel']) ?>
            <input type="search" name="q" maxlength="100" value="<?= $escape($search) ?>" placeholder="Nhập để tìm kiếm" autocomplete="off">
        </label>
        <button type="button" class="button button-outline dt-filter-toggle" data-dt-filter-toggle
            aria-controls="dt-extra-filters" aria-expanded="true" hidden>Tùy chọn lọc và sắp xếp<?= $filters === [] ? '' : ' (' . count($filters) . ')' ?></button>
        <div class="dt-extra-filters" id="dt-extra-filters" data-dt-filter-options>
        <?php if ($window !== []) : ?><label>Ngày xem lịch<input type="date" name="date" value="<?= $escape($context['date']) ?>" required></label><?php endif; ?>
        <?php foreach ($filterInputs as $name => [$label, $options]) : ?>
            <?php $selected = $filters[$name] ?? ''; ?>
            <label><?= $escape($label) ?>
                <?php if (is_array($options)) : ?>
                    <select name="<?= $escape($name) ?>">
                        <option value="">Tất cả</option>
                        <?php foreach ($options as $value => $option) : ?>
                            <option value="<?= $escape((string) $value) ?>" <?= $selected === (string) $value ? 'selected' : '' ?>><?= $escape($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else : ?><input type="date" name="<?= $escape($name) ?>" value="<?= $escape($selected) ?>"><?php endif; ?>
            </label>
        <?php endforeach; ?>
        <label>Bản ghi mỗi trang
            <select name="size">
                <?php foreach (DataTable::PAGE_SIZES as $option) : ?>
                    <option value="<?= $option ?>" <?= $size === $option ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if ($window === []) : ?>
            <label class="dt-mobile-sort">Sắp xếp theo
                <select name="sort">
                    <?php if (!isset($columns[$sort])) : ?><option value="<?= $escape($sort) ?>">Mặc định</option><?php endif; ?>
                    <?php foreach ($columns as $name => [$label, $expression]) : ?>
                        <?php if ($expression !== null) : ?><option value="<?= $escape($name) ?>" <?= $name === $sort ? 'selected' : '' ?>><?= $escape($label) ?></option><?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="dt-mobile-sort">Thứ tự<select name="dir">
                <option value="asc" <?= $dir === 'asc' ? 'selected' : '' ?>>Tăng dần</option>
                <option value="desc" <?= $dir === 'desc' ? 'selected' : '' ?>>Giảm dần</option>
            </select></label>
        <?php endif; ?>
        </div>
        <div class="dt-filter-buttons">
            <button class="button" type="submit"><span class="vc-icon" aria-hidden="true">search</span> Lọc</button>
            <a class="button button-outline" href="<?= $escape($reset) ?>">Đặt lại</a>
        </div>
    </form>
    <div class="dt-summary">
        <p id="dt-results" role="status"><strong><?= number_format($matched, 0, ',', '.') ?> kết quả</strong>
            <span class="muted">/ <?= number_format($total, 0, ',', '.') ?> bản ghi</span></p>
        <?php if ($window === []) : ?>
            <details class="dt-columns" data-dt-columns hidden>
                <summary>Hiển thị cột <span aria-hidden="true">⌄</span></summary>
                <fieldset><legend>Cột trong bảng</legend>
                    <?php foreach ($columns as $name => [$label]) : ?>
                        <label><input type="checkbox" data-dt-column-choice="<?= $escape($name) ?>" checked> <?= $escape($label) ?></label>
                    <?php endforeach; ?>
                    <button type="button" class="button button-outline button-small" data-dt-reset-columns>Hiện tất cả</button>
                </fieldset>
            </details>
        <?php endif; ?>
    </div>
    <?php if ($window !== []) : ?>
        <?= View::render('admin/showtime-calendar', compact('window', 'rows', 'url', 'escape', 'actionData')) ?>
    <?php elseif ($rows === []) : ?>
        <div class="dt-empty"><p><?= $total ? 'Không có bản ghi phù hợp với bộ lọc.' : 'Chưa có bản ghi.' ?></p></div>
    <?php else : ?>
        <div class="dt-scroll" data-scroll-region role="region" aria-label="Bảng dữ liệu, có thể cuộn" tabindex="0">
            <table class="dt-table" role="table" aria-label="<?= $escape($heading) ?>" aria-describedby="dt-results">
                <thead role="rowgroup"><tr role="row">
                    <?php foreach ($columns as $name => [$label, $expression]) : ?>
                        <?php $type = $columns[$name][2] ?? ''; ?>
                        <th role="columnheader" scope="col" class="dt-cell-<?= $escape($type) ?>" data-dt-column="<?= $escape($name) ?>"
                            <?= $name === $sort ? 'aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                            <?php if ($expression !== null) : ?>
                                <?php $nextDir = $name === $sort && $dir === 'asc' ? 'desc' : 'asc'; ?>
                                <a href="<?= $escape($url(['sort' => $name, 'dir' => $nextDir, 'page' => null])) ?>"
                                    aria-label="Sắp xếp <?= $escape($label) ?> <?= $nextDir === 'asc' ? 'tăng' : 'giảm' ?>">
                                    <?= $escape($label) ?> <span aria-hidden="true"><?= $name === $sort ? ($dir === 'asc' ? '↑' : '↓') : '↕' ?></span>
                                </a>
                                <span class="dt-mobile-header"><?= $escape($label) ?></span>
                            <?php else : ?><?= $escape($label) ?><?php endif; ?>
                        </th>
                    <?php endforeach; ?>
                    <th role="columnheader" scope="col" class="dt-actions-cell">Thao tác</th>
                </tr></thead>
                <tbody role="rowgroup">
                    <?php foreach ($rows as $row) : ?>
                        <tr class="admin-record" role="row" data-dt-row>
                            <?php foreach ($columns as $name => [$label]) : ?>
                                <?php $type = $columns[$name][2] ?? ''; $cell = $type === 'title' ? 'th' : 'td'; ?>
                                <<?= $cell ?> <?= $cell === 'th' ? 'role="rowheader" scope="row"' : 'role="cell"' ?> class="dt-cell-<?= $escape($type) ?>"
                                    data-dt-column="<?= $escape($name) ?>" data-dt-label="<?= $escape($label) ?>"><?= TableCell::html($name, $type, $row) ?></<?= $cell ?>>
                            <?php endforeach; ?>
                            <td class="dt-actions-cell" role="cell"><?= View::render('admin/data-actions', $actionData + compact('row')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <dialog class="dt-drawer" data-dt-drawer aria-labelledby="dt-drawer-title">
            <header><h2 id="dt-drawer-title">Chi tiết nhanh</h2>
                <button type="button" class="icon-button" data-dt-close aria-label="Đóng chi tiết">×</button></header>
            <dl data-dt-details></dl>
        </dialog>
    <?php endif; ?>
    <?php if ($matched) : ?>
        <nav class="dt-pagination" aria-label="Phân trang">
            <span class="muted"><?= ($page - 1) * $size + 1 ?>–<?= min($matched, $page * $size) ?> / <?= number_format($matched, 0, ',', '.') ?></span>
            <div>
                <?php if ($page > 1) : ?><a class="button button-outline button-small" href="<?= $escape($url(['page' => $page - 1])) ?>" rel="prev">Trang trước</a><?php endif; ?>
                <span>Trang <?= $page ?>/<?= $pages ?></span>
                <?php if ($page < $pages) : ?><a class="button button-outline button-small" href="<?= $escape($url(['page' => $page + 1])) ?>" rel="next">Trang sau</a><?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</section>
