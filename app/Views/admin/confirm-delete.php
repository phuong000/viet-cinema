<?php
use App\Core\Csrf;
use App\Core\View;
?>
<dialog open class="panel admin-form delete-dialog" aria-labelledby="delete-title">
    <h1 id="delete-title"><?= View::escape($title) ?></h1>
    <p><?= View::escape($question ?? 'Bạn có muốn xóa') ?> <strong><?= View::escape($itemName) ?></strong>?</p>
    <?php if (isset($problem)) : ?>
        <p class="alert alert-error" role="alert"><?= View::escape($problem) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= View::escape($action) ?>">
        <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
        <div class="actions">
            <a class="button button-outline" href="<?= View::escape($back) ?>">Quay lại</a>
            <?php if (!isset($problem)) : ?><button class="button button-danger" type="submit"><?= View::escape($confirmLabel ?? 'Xác nhận xóa') ?></button><?php endif; ?>
        </div>
    </form>
</dialog>
