<?php
use App\Core\View;

$id = (string) $movie['ma_phim'];
$detailUrl = '/movies/' . $id;
?>
<article class="movie-card">
    <div class="movie-cover">
        <a class="movie-poster-link" href="<?= View::escape($detailUrl) ?>" aria-label="<?= View::escape('Chi tiết phim ' . $movie['ten_phim']) ?>">
            <?= View::render('partials/poster', ['movie' => $movie]) ?>
        </a>
        <?php if (!empty($movie['gioi_han_tuoi'])) : ?><span class="age-tag card-age"><?= View::escape($movie['gioi_han_tuoi']) ?></span><?php endif; ?>
        <?php if ($bookable ?? false) : ?>
            <a class="button card-book" href="/showtimes?movie=<?= View::escape($id) ?>"
                aria-label="<?= View::escape('Đặt vé ' . $movie['ten_phim']) ?>">Đặt vé</a>
        <?php endif; ?>
    </div>
    <h3><a href="<?= View::escape($detailUrl) ?>"><?= View::escape($movie['ten_phim']) ?></a></h3>
    <p class="card-meta">
        <?php if (($screening ?? '') === 'soon' && !empty($movie['ngay_khoi_chieu'])) : ?>
            <span><?= View::escape(date('d/m/Y', strtotime($movie['ngay_khoi_chieu']))) ?></span>
        <?php else : ?>
            <span><?= (int) $movie['thoi_luong'] ?> phút</span>
        <?php endif; ?>
        <?php if ($movie['categories'] !== []) : ?>
            <span><?= View::escape(implode(' · ', array_column($movie['categories'], 'ten_the_loai'))) ?></span>
        <?php endif; ?>
    </p>
</article>
