<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Auth\Role;
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-form" method="post" action="<?= View::escape($action) ?>" data-admin-confirm="Xác nhận thay đổi vai trò và trạng thái tài khoản?">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if (isset($problem)) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <h2><?= View::escape($account['ho_ten']) ?></h2>
    <p><?= View::escape($account['email']) ?></p>
    <label for="account-role">Vai trò</label>
    <select id="account-role" name="vai_tro">
        <?php foreach (Role::cases() as $role) : ?>
            <option value="<?= View::escape($role->value) ?>"<?= $role->value === $account['vai_tro'] ? ' selected' : '' ?>><?= View::escape($role->value) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="account-lock">Trạng thái</label>
    <select id="account-lock" name="bi_khoa">
        <option value="0"<?= (int) $account['bi_khoa'] === 0 ? ' selected' : '' ?>>Đang hoạt động</option>
        <option value="1"<?= (int) $account['bi_khoa'] === 1 ? ' selected' : '' ?>>Đã khóa</option>
    </select>
    <div class="actions">
        <button class="button" type="submit">Lưu tài khoản</button>
        <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
    </div>
</form>
