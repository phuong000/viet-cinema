<?php
use App\Core\View;
use App\Helpers\PremiumArtwork;

$poster = PremiumArtwork::portraitSet($movie);
$variant = abs(crc32((string) ($movie['ma_phim'] ?? $movie['ten_phim']))) % 6;
?>
<div class="poster poster-variant-<?= $variant ?><?= $poster === null ? '' : ' poster-with-image' ?>">
    <div class="poster-placeholder" aria-hidden="true"><span><?= View::escape($movie['ten_phim']) ?></span></div>
    <?php if ($poster !== null) : ?>
        <img src="<?= View::escape($poster['url']) ?>" alt="" width="<?= $poster['width'] ?>" height="<?= $poster['height'] ?>"
            <?php if ($poster['srcset'] !== null) : ?>srcset="<?= View::escape($poster['srcset']) ?>"
                sizes="<?= View::escape($sizes ?? '(max-width: 767px) 45vw, 250px') ?>"<?php endif; ?>
            loading="<?= ($priority ?? false) ? 'eager' : 'lazy' ?>" decoding="async" data-premium-image data-poster-placeholder>
    <?php endif; ?>
</div>
