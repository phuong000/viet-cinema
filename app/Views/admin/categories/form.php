<?php
use App\Core\Csrf;
use App\Core\View;
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<form class="panel admin-form" method="post" action="<?= View::escape($action) ?>">
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <?php if ($problem !== null) : ?><p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p><?php endif; ?>
    <label for="category-name">Tên thể loại</label>
    <input id="category-name" name="ten_the_loai" maxlength="100" value="<?= View::escape($name) ?>" required>
    <div class="actions">
        <button class="button" type="submit">Lưu thể loại</button>
        <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
    </div>
</form>
