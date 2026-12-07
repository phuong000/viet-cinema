<?php
use App\Core\View;
use App\Services\Admin\ListLocation;
use App\Services\Admin\TableCell;

$escape = View::escape(...);
$roomBase = '/admin/rooms/' . $room['ma_phong'] . '/seats';
$tableUrl = ListLocation::url($base, $tableState);
$mapUrl = ListLocation::url($base, ['view' => 'map'] + $tableState);
$back = ['return' => $mapUrl];
$groups = [];
foreach ($seats as $seat) {
    $groups[$seat['hang_ghe']][] = $seat;
}
?>
<section class="page-heading admin-heading">
    <div><h1><?= $escape($title) ?></h1><p class="muted"><?= count($seats) ?> ghế đã cấu hình</p></div>
    <a class="button" href="<?= $escape(ListLocation::url($roomBase . '/new', $back)) ?>">Thêm ghế</a>
</section>
<nav class="dt-mode" aria-label="Chế độ quản lý ghế">
    <a class="button button-outline button-small" href="<?= $escape($tableUrl) ?>">Bảng ghế</a>
    <a class="button button-outline button-small" href="<?= $escape($mapUrl) ?>" aria-current="page">Sơ đồ ghế</a>
</nav>
<section class="panel dt-seat-map">
    <?php if ($groups === []) : ?><p class="empty-state">Phòng chưa có ghế.</p><?php else : ?>
        <p class="dt-seat-screen">Màn hình</p>
        <p class="muted">Viền vàng dành cho ghế VIP, viền đỏ dành cho ghế đôi. Dấu chấm bên số ghế cho biết ghế có lịch sử đặt.</p>
        <div class="dt-map-scroll" role="region" data-scroll-region tabindex="0" aria-label="Sơ đồ ghế, có thể cuộn">
            <table aria-label="Các vị trí ghế đã cấu hình">
                <tbody>
                    <?php foreach ($groups as $row => $group) : ?>
                        <tr><th scope="row"><?= $escape((string) $row) ?></th>
                            <?php $last = 0; ?>
                            <?php foreach ($group as $seat) : ?>
                                <?php $position = (int) $seat['so_ghe'];
                                $name = $row . $position . ' · ' . TableCell::text('loai_ghe', 'seat-type', $seat);
                                $type = match ($seat['loai_ghe']) { 'VIP' => 'vip', 'COUPLE' => 'couple', default => 'standard' }; ?>
                                <?php if ($position > $last + 1) : ?><td colspan="<?= $position - $last - 1 ?>"></td><?php endif; ?>
                                <td>
                                    <?php if ($seat['has_history']) : ?>
                                        <span class="dt-seat <?= $type ?>" role="img" aria-label="<?= $escape($name . ' · Có lịch sử đặt') ?>"
                                            title="<?= $escape($name . ' · Có lịch sử đặt') ?>"><?= $position ?><span aria-hidden="true">·</span></span>
                                    <?php else : ?>
                                        <a class="dt-seat <?= $type ?>" aria-label="<?= $escape('Chỉnh sửa ghế ' . $name) ?>" title="<?= $escape($name) ?>"
                                            href="<?= $escape(ListLocation::url($roomBase . '/' . $seat['ma_ghe'] . '/edit', $back)) ?>"><?= $position ?></a>
                                    <?php endif; ?>
                                </td>
                                <?php $last = $position; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
