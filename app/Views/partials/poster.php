<?php
use App\Core\View;
use App\Services\Movies\PosterStorage;

$posterUrl = PosterStorage::url($movie['poster'] ?? null);
?>
<div class="poster<?= $posterUrl === null ? '' : ' poster-with-image' ?>">
    <?php if ($posterUrl !== null) : ?>
        <img src="<?= View::escape($posterUrl) ?>" alt="" loading="lazy">
    <?php else : ?>
        <span class="poster-orbit" aria-hidden="true"></span>
        <span class="poster-title"><?= View::escape($movie['ten_phim']) ?></span>
    <?php endif; ?>
</div>
