<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\PremiumArtwork;
use App\Helpers\ShowtimeSchedule;
use App\Helpers\TrailerUrl;

$filmId = (string) $movie['ma_phim'];
$detailUrl = $detailUrl ?? '/movies/' . $filmId;
$status = $movie['screening'] ?? 'unknown';
$release = CinemaDates::date($movie['ngay_khoi_chieu'] ?? '');
$end = CinemaDates::date($movie['ngay_ket_thuc'] ?? '');
$description = trim((string) ($movie['mo_ta'] ?? ''));
$trailer = TrailerUrl::publicLink($movie['trailer'] ?? null);
$artwork = PremiumArtwork::wideSet($movie);
if ($artwork['url'] === PremiumArtwork::BACKDROP) {
    $artwork = PremiumArtwork::portraitSet($movie) ?? $artwork;
}
$meta = array_column($movie['categories'] ?? [], 'ten_the_loai');
$meta[] = (int) $movie['thoi_luong'] . ' phút';
$age = CinemaDates::age($movie['gioi_han_tuoi'] ?? null);
if ($age !== '') {
    $meta[] = $age;
}
$bookingLabel = null;
$bookingUrl = $bookingUrl ?? ShowtimeSchedule::url('/showtimes', ['movie' => $filmId]);
if ($status !== 'ended' && ($bookable ?? false)) {
    $bookingLabel = $status === 'soon' ? 'Xem lịch sắp chiếu' : 'Đặt vé';
} elseif ($status === 'soon' && $release !== null) {
    $bookingLabel = 'Xem lịch sắp chiếu';
    $bookingUrl = ShowtimeSchedule::url('/showtimes', ['movie' => $filmId, 'day' => $release->format('Y-m-d')]);
}
?>
<template id="<?= View::escape($previewId) ?>">
    <div class="movie-hover-panel__hero">
        <img src="<?= View::escape($artwork['url']) ?>" alt="" width="<?= $artwork['width'] ?>" height="<?= $artwork['height'] ?>"
            <?php if ($artwork['srcset'] !== null) : ?>srcset="<?= View::escape($artwork['srcset']) ?>" sizes="(max-width: 540px) 100vw, 544px"<?php endif; ?>
            decoding="async" data-premium-image>
    </div>
    <div class="movie-hover-panel__body">
        <div class="movie-hover-panel__heading">
            <span class="customer-screening screening-<?= View::escape($status) ?>"><?= View::escape(CinemaDates::SCREENING[$status] ?? 'Chưa xác định lịch') ?></span>
            <h2 class="movie-hover-panel__title" data-movie-preview-title><?= View::escape($movie['ten_phim']) ?></h2>
        </div>
        <p class="movie-hover-panel__meta"><?= View::escape(implode(' · ', $meta)) ?></p>
        <?php if ($release !== null || $end !== null) : ?>
            <p class="movie-hover-panel__dates">
                <?php if ($release !== null) : ?>Khởi chiếu <time datetime="<?= $release->format('Y-m-d') ?>"><?= $release->format('d/m/Y') ?></time><?php endif; ?>
                <?php if ($release !== null && $end !== null) : ?><span aria-hidden="true">·</span><?php endif; ?>
                <?php if ($end !== null) : ?>Kết thúc <time datetime="<?= $end->format('Y-m-d') ?>"><?= $end->format('d/m/Y') ?></time><?php endif; ?>
            </p>
        <?php endif; ?>
        <?php if ($description !== '') : ?><p class="movie-hover-panel__desc"><?= View::escape($description) ?></p><?php endif; ?>
        <div class="movie-hover-panel__actions">
            <?php if ($bookingLabel !== null) : ?>
                <a class="button" href="<?= View::escape($bookingUrl) ?>"><?= View::escape($bookingLabel) ?></a>
            <?php endif; ?>
            <a class="button<?= $bookingLabel === null ? '' : ' button-outline' ?>" href="<?= View::escape($detailUrl) ?>">Xem chi tiết</a>
            <?php if ($trailer !== null) : ?>
                <a class="icon-button button-outline movie-hover-panel__trailer" data-trailer href="<?= View::escape($trailer) ?>"
                    target="_blank" rel="noopener noreferrer" aria-label="Xem trailer" title="Xem trailer"><span aria-hidden="true">▷</span></a>
            <?php endif; ?>
        </div>
    </div>
</template>
