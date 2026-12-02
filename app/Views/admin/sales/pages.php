<?php use App\Core\View; ?>
<?php if ($page > 1 || $hasNext) : ?>
    <nav class="actions" aria-label="Phân trang">
        <?php if ($page > 1) : ?>
            <a href="<?= View::escape($base . '?' . http_build_query(['q' => $search, 'page' => $page - 1])) ?>">Trang trước</a>
        <?php endif; ?>
        <span>Trang <?= (int) $page ?></span>
        <?php if ($hasNext) : ?>
            <a href="<?= View::escape($base . '?' . http_build_query(['q' => $search, 'page' => $page + 1])) ?>">Trang tiếp</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
