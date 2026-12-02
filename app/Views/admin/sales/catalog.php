<?php
use App\Core\View;

$base = '/admin/' . $resource;
$isCombo = $resource === 'combos';
$utc = new DateTimeZone('UTC');
$local = new DateTimeZone('Asia/Ho_Chi_Minh');
?>
<section class="page-heading admin-heading"><h1><?= View::escape($title) ?></h1><a class="button" href="<?= $base ?>/new">Thêm</a></section>
<form method="get" action="<?= $base ?>" class="panel admin-filter">
    <label>Tìm kiếm <input name="q" value="<?= View::escape($search) ?>" maxlength="100"></label>
    <button class="button">Tìm</button>
</form>
<?php if ($rows === []) : ?><p class="panel empty-state">Không tìm thấy mục phù hợp.</p><?php endif; ?>
<ul class="admin-records">
    <?php foreach ($rows as $row) : ?>
        <?php $id = View::escape((string) ($isCombo ? $row['ma_combo'] : $row['ma_giam_gia'])); ?>
        <li class="panel admin-record">
            <div>
                <h2><?= View::escape($isCombo ? $row['ten_combo'] : $row['ma_code']) ?></h2>
                <?php if ($isCombo) : ?>
                    <p><?= number_format((int) $row['gia'], 0, ',', '.') ?> ₫ · <?= View::escape($row['mo_ta'] ?? '') ?></p>
                <?php else : ?>
                    <p><?= $row['loai_giam'] === 'PERCENT'
                        ? number_format((float) $row['gia_tri_giam'], 2, ',', '.') . '%'
                        : number_format((int) $row['gia_tri_giam'], 0, ',', '.') . ' ₫' ?> · <?= (int) $row['so_lan_toi_da'] ?> lượt</p>
                    <p>Hạn dùng <?= (new DateTimeImmutable($row['han_su_dung'], $utc))->setTimezone($local)->format('d/m/Y H:i') ?></p>
                <?php endif; ?>
                <?= View::render('partials/status', ['status' => (int) $row['hoat_dong'] ? 'ACTIVE' : 'INACTIVE']) ?>
            </div>
            <div class="admin-actions"><a href="<?= $base ?>/<?= $id ?>/edit">Xem và sửa</a><a href="<?= $base ?>/<?= $id ?>/delete">Xóa</a></div>
        </li>
    <?php endforeach; ?>
</ul>
<?= View::render('admin/sales/pages', compact('base', 'search', 'page', 'hasNext')) ?>
