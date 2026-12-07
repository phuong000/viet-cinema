<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\PremiumArtwork;

$id = (string) $movie['ma_phim'];
$detailUrl = '/movies/' . $id;
$status = $movie['screening'] ?? (($screening ?? '') ?: 'unknown');
$statusLabel = CinemaDates::SCREENING[$status] ?? 'Chưa xác định lịch';
$age = CinemaDates::age($movie['gioi_han_tuoi'] ?? null);
$release = $movie['ngay_khoi_chieu'] ?? null;
$variant = $variant ?? null;
$rank = $rank ?? null;
$bookable = ($bookable ?? false) && $status !== 'ended';
$previewId = 'film-preview-' . $id;
$renderPreview = !isset($previews[$id]);
if (isset($previews)) {
    $previews[$id] = true;
}
$detailLabel = 'Chi tiết phim ' . $movie['ten_phim'];
?>
<article class="movie-card<?= $variant === null ? '' : ' premium-card' ?>" data-movie-preview="<?= View::escape($previewId) ?>" data-screening="<?= View::escape($status) ?>">
    <?php if ($variant !== null) : ?>
        <?php
        $portrait = $variant === 'portrait';
        $source = ($portrait ? PremiumArtwork::portraitSet($movie) : null) ?? PremiumArtwork::wideSet($movie);
        $mediaSizes = $portrait ? '(max-width: 767px) 38vw, 15vw' : '(max-width: 767px) 44vw, (max-width: 900px) 23vw, 18vw';
        ?>
        <a class="premium-art-link" href="<?= View::escape($detailUrl) ?>" data-movie-preview-link
            aria-label="<?= View::escape($rank === null ? $detailLabel : 'Hạng ' . $rank . ' · ' . $detailLabel) ?>">
            <?php if ($rank !== null) : ?><span class="premium-rank" aria-hidden="true"><?= $rank ?></span><?php endif; ?>
            <span class="movie-card__media">
                <img src="<?= View::escape($source['url']) ?>" alt="" width="<?= $source['width'] ?>" height="<?= $source['height'] ?>"
                    <?php if ($source['srcset'] !== null) : ?>srcset="<?= View::escape($source['srcset']) ?>" sizes="<?= $mediaSizes ?>"<?php endif; ?>
                    loading="lazy" decoding="async" data-premium-image>
                <span class="movie-card__overlay" aria-hidden="true"></span>
            </span>
        </a>
        <div class="premium-card-info">
            <h3><a href="<?= View::escape($detailUrl) ?>" data-movie-preview-link><?= View::escape($movie['ten_phim']) ?></a></h3>
            <p>
                <?= $rank === null ? View::escape($statusLabel) : number_format((int) $movie['tickets'], 0, ',', '.') . ' vé hợp lệ' ?>
                <?php if (($movie['rating'] ?? null) !== null) : ?><span class="customer-rating">★ <?= number_format((float) $movie['rating']['average'], 1, ',', '.') ?></span><?php endif; ?>
            </p>
        </div>
    <?php else : ?>
        <div class="movie-cover movie-card__media">
            <a class="movie-poster-link" href="<?= View::escape($detailUrl) ?>" data-movie-preview-link aria-label="<?= View::escape($detailLabel) ?>">
                <?= View::render('partials/poster', ['movie' => $movie]) ?>
            </a>
            <div class="movie-card__overlay">
                <?php if ($age !== '') : ?><span class="age-tag card-age"><?= View::escape($age) ?></span><?php endif; ?>
                <?php if (!empty($format)) : ?><span class="tag card-format"><?= View::escape($format) ?></span><?php endif; ?>
            </div>
        </div>
        <p class="card-meta">
            <?php if (!empty($movie['categories'])) : ?><span><?= View::escape(implode(' · ', array_column($movie['categories'], 'ten_the_loai'))) ?></span><?php endif; ?>
            <span><?= (int) $movie['thoi_luong'] ?> phút</span>
        </p>
        <h3><a href="<?= View::escape($detailUrl) ?>" data-movie-preview-link><?= View::escape($movie['ten_phim']) ?></a></h3>
        <div class="customer-card-facts">
            <span class="customer-screening screening-<?= View::escape($status) ?>"><?= View::escape($statusLabel) ?></span>
            <?php if ($release !== null) : ?><time datetime="<?= View::escape($release) ?>"><?= CinemaDates::date($release)?->format('d/m/Y') ?></time><?php endif; ?>
            <?php if (!empty($movie['rating']['total'])) : ?><span class="customer-rating"><span aria-hidden="true">★</span>
                <?= number_format((float) $movie['rating']['average'], 1, ',', '.') ?>/5 <span class="muted">(<?= (int) $movie['rating']['total'] ?> đánh giá)</span>
            </span><?php endif; ?>
            <?php if (isset($movie['tickets'])) : ?><span class="muted"><?= number_format((int) $movie['tickets'], 0, ',', '.') ?> vé hợp lệ</span><?php endif; ?>
        </div>
        <?php if ($bookable) : ?>
            <a class="button card-book" href="/showtimes?movie=<?= View::escape($id) ?>"
                aria-label="<?= View::escape('Đặt vé ' . $movie['ten_phim']) ?>"><span class="vc-icon" aria-hidden="true">confirmation_number</span> Mua vé</a>
        <?php else : ?>
            <a class="button button-outline card-book" href="<?= View::escape($detailUrl) ?>">Xem chi tiết</a>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($renderPreview) : ?>
        <?= View::render('partials/movie-preview', compact('movie', 'previewId', 'bookable')) ?>
    <?php endif; ?>
</article>
