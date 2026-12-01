<?php
use App\Core\View;
use App\Services\Movies\CatalogEditor;
?>
<section class="page-heading admin-heading">
    <div><h1>Quản lý phim</h1><p class="muted"><?= $total ?> phim</p></div>
    <a class="button" href="/admin/movies/new">Thêm phim</a>
</section>
<?= View::render('partials/catalog-filter', compact('search', 'category', 'categories') + ['action' => '/admin/movies']) ?>
<?php if ($movies === []) : ?>
    <p class="panel">Không tìm thấy phim.</p>
<?php else : ?>
    <ul class="admin-records" aria-label="Danh sách phim">
        <?php foreach ($movies as $movie) : ?>
            <?php $id = View::escape((string) $movie['ma_phim']); ?>
            <li class="panel admin-record">
                <div>
                    <h2><?= View::escape($movie['ten_phim']) ?></h2>
                    <p><?= View::escape(CatalogEditor::STATUSES[$movie['trang_thai']]) ?> · <?= (int) $movie['thoi_luong'] ?> phút</p>
                    <p><?= View::escape(implode(', ', array_column($movie['categories'], 'ten_the_loai'))) ?></p>
                </div>
                <div class="admin-actions">
                    <a class="text-link" href="/admin/movies/<?= $id ?>/edit">Sửa</a>
                    <a class="text-link" href="/admin/movies/<?= $id ?>/delete">Xóa</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?= View::render('partials/pagination', compact('page', 'pages') + [
    'base' => '/admin/movies', 'filters' => ['q' => $search, 'category' => $category],
]) ?>
