<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\PremiumArtwork;
use App\Helpers\TrailerUrl;

$asset = PremiumArtwork::hero($movie ?? []);
$trailer = TrailerUrl::publicLink($movie['trailer'] ?? null);
$id = (string) ($movie['ma_phim'] ?? '');
?>
<div class="hero-art" aria-hidden="true">
    <img data-premium-image src="<?= View::escape($asset['url']) ?>" <?php if ($asset['srcset'] !== null) : ?>
        srcset="<?= View::escape($asset['srcset']) ?>" sizes="100vw"<?php endif; ?>
        alt="" width="<?= $asset['width'] ?>" height="<?= $asset['height'] ?>" fetchpriority="<?= $priority ? 'high' : 'auto' ?>" decoding="async">
</div>
<div class="container hero-content">
    <div class="hero-copy">
        <?php if ($movie === null) : ?>
            <h1>Điện ảnh trên màn ảnh lớn</h1>
            <p class="hero-description">Khám phá phim, chọn suất và đặt ghế tại Viet Cinema.</p>
            <div class="actions"><a class="button" href="/movies">Khám phá phim</a><a class="button button-outline" href="/showtimes">Xem lịch chiếu</a></div>
        <?php else : ?>
            <div class="hero-kicker">
                <span class="customer-screening screening-<?= View::escape($movie['screening']) ?>"><?= View::escape(CinemaDates::SCREENING[$movie['screening']] ?? 'Phim nổi bật') ?></span>
                <?php if ($movie['rating'] !== null) : ?><span class="customer-rating"><span aria-hidden="true">★</span> <?= number_format((float) $movie['rating']['average'], 1, ',', '.') ?>/5</span><?php endif; ?>
            </div>
            <h1><?= View::escape($movie['ten_phim']) ?></h1>
            <p class="film-meta">
                <?php if ($movie['gioi_han_tuoi'] !== null) : ?><span class="age-tag"><?= View::escape(CinemaDates::age($movie['gioi_han_tuoi'])) ?></span><?php endif; ?>
                <span><?= (int) $movie['thoi_luong'] ?> phút</span>
                <?php if ($movie['categories'] !== []) : ?><span><?= View::escape(implode(' · ', array_column($movie['categories'], 'ten_the_loai'))) ?></span><?php endif; ?>
                <?php if ($movie['ngay_khoi_chieu'] !== null) : ?><span>Khởi chiếu <?= CinemaDates::date($movie['ngay_khoi_chieu'])?->format('d/m/Y') ?></span><?php endif; ?>
            </p>
            <?php if (!empty($movie['mo_ta'])) : ?><p class="hero-description"><?= View::escape($movie['mo_ta']) ?></p><?php endif; ?>
            <div class="actions">
                <?php if ($bookable && $movie['screening'] !== 'ended') : ?>
                    <a class="button" href="/showtimes?movie=<?= View::escape($id) ?>"><span class="vc-icon" aria-hidden="true">confirmation_number</span> Đặt vé ngay</a>
                <?php endif; ?>
                <a class="button button-outline" href="/movies/<?= View::escape($id) ?>">Chi tiết phim</a>
                <?php if ($trailer !== null) : ?><a data-trailer class="button button-outline" href="<?= View::escape($trailer) ?>"
                    target="_blank" rel="noopener noreferrer"><span aria-hidden="true">▷</span> Xem trailer</a><?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
