<?php
use App\Core\View;
use App\Helpers\ComboImage;

$image = ComboImage::forCombo($combo);
?>
<img src="<?= View::escape($image['url']) ?>" alt="" width="<?= $image['width'] ?>" height="<?= $image['height'] ?>"
    <?php if ($image['srcset'] !== null) : ?>srcset="<?= View::escape($image['srcset']) ?>"
        sizes="<?= View::escape($sizes ?? '(max-width: 767px) 100vw, 33vw') ?>"<?php endif; ?>
    loading="lazy" decoding="async" referrerpolicy="no-referrer" data-combo-asset data-premium-image
    data-image-fallback="<?= View::escape(ComboImage::fallback()['url']) ?>">
