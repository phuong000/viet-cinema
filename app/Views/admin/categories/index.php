<?php use App\Core\View; ?>
<section class="page-heading admin-heading">
    <h1>Quản lý thể loại</h1>
    <a class="button" href="/admin/categories/new">Thêm thể loại</a>
</section>
<?php if ($categories === []) : ?>
    <p class="panel empty-state">Chưa có thể loại.</p>
<?php else : ?>
    <?= View::render('admin/record-filter', ['recordList' => 'category-records']) ?>
    <ul id="category-records" class="admin-records" aria-label="Danh sách thể loại">
        <?php foreach ($categories as $category) : ?>
            <?php $id = View::escape((string) $category['ma_the_loai']); ?>
            <li class="panel admin-record">
                <h2><?= View::escape($category['ten_the_loai']) ?></h2>
                <div class="admin-actions">
                    <a class="text-link" href="/admin/categories/<?= $id ?>/edit">Sửa</a>
                    <a class="text-link" href="/admin/categories/<?= $id ?>/delete">Xóa</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
