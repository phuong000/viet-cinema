<?php
use App\Core\View;
if ($pages <= 1) {
    return;
}
$pageUrl = static fn (int $target): string => View::escape($base . '?' . http_build_query($filters + ['page' => $target]) . ($fragment ?? ''));
?>
<nav class="pagination" aria-label="Phân trang">
    <?php if ($page > 1) : ?><a class="button button-outline button-small" href="<?= $pageUrl($page - 1) ?>">Trang trước</a><?php endif; ?>
    <span aria-current="page">Trang <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages) : ?><a class="button button-outline button-small" href="<?= $pageUrl($page + 1) ?>">Trang sau</a><?php endif; ?>
</nav>
