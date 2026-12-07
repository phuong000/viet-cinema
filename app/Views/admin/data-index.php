<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Admin\DataTable;
use App\Models\Admin\TableCatalog;
use App\Services\Admin\ListLocation;

$escape = View::escape(...);
$key = $table['key'];
$url = static fn (array $changes = []): string => ListLocation::url($base, array_filter(array_replace($state, $changes), static fn ($value) => $value !== null));
$link = static fn (string $target): string => $key === 'seats' && $base === '/admin/seats'
    ? ListLocation::url($target, ['return' => ListLocation::url($base, $state)]) : DataTable::link($target, $base, $state);
$make = $table['create'] ?? null;
$createUrl = $base . '/new';
if ($key === 'seats' && $room !== null) {
    $make = 'Thêm ghế';
    $createUrl = '/admin/rooms/' . $room['ma_phong'] . '/seats/new';
}
$heading = $key === 'seats' && $room !== null ? $title . ' · ' . $room['ten_phong'] : $title;
?>
<section class="page-heading admin-heading dt-heading">
    <div><h1><?= $escape($heading) ?></h1>
        <?php if (isset($table['description'])) : ?><p class="muted"><?= $escape($table['description']) ?></p><?php endif; ?>
    </div>
    <div class="dt-heading-actions">
        <?php if (!empty($table['export']) && $window === []) : ?>
            <a class="button button-outline" href="<?= $escape($url(['export' => 'csv', 'page' => null])) ?>">
                <span class="dt-button-symbol" aria-hidden="true">↓</span> Xuất CSV</a>
        <?php endif; ?>
        <?php if ($make !== null) : ?>
            <a class="button" href="<?= $escape($link($createUrl)) ?>"><span class="dt-button-symbol" aria-hidden="true">+</span> <?= $escape($make) ?></a>
        <?php endif; ?>
    </div>
</section>
<?php if ($stats !== []) : ?>
    <div class="dt-movie-counts" aria-label="Thống kê phim">
        <?php foreach (['total' => 'Tổng số phim', 'now' => 'Đang chiếu', 'soon' => 'Sắp chiếu', 'ended' => 'Đã kết thúc'] as $count => $label) : ?>
            <a class="panel dt-stat dt-stat-<?= $count ?>" href="<?= $escape(ListLocation::url($base, $count === 'total' ? [] : ['screening' => $count])) ?>">
                <span><?= $escape($label) ?></span><strong><?= number_format($stats[$count], 0, ',', '.') ?></strong>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($key === 'showtimes') : ?>
    <nav class="dt-mode" aria-label="Chế độ lịch chiếu">
        <?php foreach (['' => 'Bảng', 'day' => 'Lịch ngày', 'week' => 'Lịch tuần'] as $mode => $label) : ?>
            <a class="button button-outline button-small" href="<?= $escape($url(['view' => $mode ?: null,
                'date' => $mode ? ($context['date'] ?? null) : null, 'page' => null, 'sort' => null, 'dir' => null])) ?>"
                <?= ($context['view'] ?? '') === $mode ? 'aria-current="page"' : '' ?>><?= $escape($label) ?></a>
        <?php endforeach; ?>
    </nav>
<?php elseif ($key === 'seats') : ?>
    <nav class="dt-mode" aria-label="Chế độ quản lý ghế">
        <a class="button button-outline button-small" href="<?= $escape($url()) ?>" aria-current="page">Bảng ghế</a>
        <?php if ($room !== null) : ?>
            <a class="button button-outline button-small" href="<?= $escape($url(['view' => 'map'])) ?>">Sơ đồ ghế</a>
        <?php else : ?>
            <span class="muted">Lọc theo phòng để mở sơ đồ ghế.</span>
        <?php endif; ?>
    </nav>
<?php elseif ($key === 'tickets') : ?>
    <details class="panel dt-qr">
        <summary>Tra cứu từ mã QR</summary>
        <form method="post" action="/admin/tickets/lookup" class="dt-inline-form">
            <input type="hidden" name="_token" value="<?= $escape(Csrf::token()) ?>">
            <label>Nội dung quét QR<input name="token" type="password" maxlength="46" autocomplete="off" required></label>
            <button class="button button-outline" type="submit">Tra cứu vé</button>
        </form>
    </details>
<?php endif; ?>
<?php if ($tooLarge) : ?><p class="alert alert-error" role="alert">Chọn thêm bộ lọc để xuất tối đa <?= number_format(DataTable::EXPORT_LIMIT, 0, ',', '.') ?> bản ghi mỗi lần.</p><?php endif; ?>
<?php if ($qrLookup) : ?><p class="muted">Kết quả tra cứu bằng mã QR.</p><?php endif; ?>
<?= View::render('admin/data-table', compact('table', 'state', 'base', 'window', 'search', 'context', 'escape', 'filters',
    'fixed', 'size', 'sort', 'dir', 'url', 'matched', 'total', 'heading', 'rows', 'page', 'pages', 'key', 'link', 'actor')) ?>
