<section class="page-heading">
    <h1>Khu vực quản trị</h1>
</section>
<div class="stat-grid">
    <a class="panel admin-stat" href="/admin/movies">
        <span>Phim</span><strong><?= (int) $stats['movies'] ?></strong>
        <small><?= (int) $stats['published'] ?> đang công bố</small>
    </a>
    <a class="panel admin-stat" href="/admin/categories">
        <span>Thể loại</span><strong><?= (int) $stats['categories'] ?></strong>
    </a>
    <a class="panel admin-stat" href="/admin/users">
        <span>Người dùng</span><strong><?= (int) $stats['users'] ?></strong>
    </a>
</div>
