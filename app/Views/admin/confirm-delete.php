<?php
use App\Core\Csrf;
use App\Core\View;
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<section class="panel admin-form">
    <p>Bạn có muốn xóa <strong><?= View::escape($itemName) ?></strong>?</p>
    <?php if (isset($problem)) : ?>
        <p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= View::escape($action) ?>">
        <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
        <div class="actions">
            <?php if (!isset($problem)) : ?><button class="button" type="submit">Xác nhận xóa</button><?php endif; ?>
            <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
        </div>
    </form>
</section>
