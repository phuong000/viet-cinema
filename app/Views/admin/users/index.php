<?php use App\Core\View; ?>
<section class="page-heading"><h1>Quản lý người dùng</h1></section>
<form class="panel catalog-filter user-filter" method="get" action="/admin/users">
    <div>
        <label for="user-q">Họ tên hoặc email</label>
        <input id="user-q" name="q" type="search" value="<?= View::escape($search) ?>" maxlength="100">
    </div>
    <button class="button" type="submit">Tìm người dùng</button>
</form>
<p class="muted"><?= $total ?> tài khoản</p>
<?php if ($users === []) : ?>
    <p class="panel empty-state">Không tìm thấy tài khoản.</p>
<?php else : ?>
    <ul class="admin-records" aria-label="Danh sách tài khoản">
        <?php foreach ($users as $account) : ?>
            <?php $id = (string) $account['ma_nguoi_dung']; ?>
            <li class="panel admin-record">
                <div>
                    <h2><?= View::escape($account['ho_ten']) ?></h2>
                    <p><?= View::escape($account['email']) ?></p>
                    <p><?= View::escape($account['vai_tro']) ?> ·
                        <span class="status-badge <?= (int) $account['bi_khoa'] ? 'status-danger' : 'status-good' ?>">
                            <?= (int) $account['bi_khoa'] ? 'Đã khóa' : 'Đang hoạt động' ?>
                        </span>
                    </p>
                </div>
                <?php if ($id !== $actor) : ?>
                    <a class="text-link" href="/admin/users/<?= View::escape($id) ?>/edit">Sửa quyền</a>
                <?php else : ?>
                    <span class="muted">Tài khoản hiện tại</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?= View::render('partials/pagination', compact('page', 'pages') + ['base' => '/admin/users', 'filters' => ['q' => $search]]) ?>
