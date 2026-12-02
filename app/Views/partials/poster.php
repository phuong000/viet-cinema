<?php
use App\Core\View;
use App\Services\Movies\PosterStorage;

$posterUrl = PosterStorage::url($movie['poster'] ?? null);
$variant = abs(crc32((string) ($movie['ma_phim'] ?? $movie['ten_phim']))) % 6;
?>
<div class="poster poster-variant-<?= $variant ?><?= $posterUrl === null ? '' : ' poster-with-image' ?>">
    <div class="poster-placeholder" aria-hidden="true"><span><?= View::escape($movie['ten_phim']) ?></span></div>
    <?php if ($posterUrl !== null) : ?>
        <img src="<?= View::escape($posterUrl) ?>" alt="" loading="<?= ($priority ?? false) ? 'eager' : 'lazy' ?>">
    <?php endif; ?>
</div>
