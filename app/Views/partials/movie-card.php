<?php use App\Core\View; ?>
<article class="movie-card">
    <?php $detailUrl = '/movies/' . (string) $movie['ma_phim']; ?>
    <a class="movie-poster-link" href="<?= View::escape($detailUrl) ?>" aria-label="<?= View::escape('Chi tiết phim ' . $movie['ten_phim']) ?>">
        <?= View::render('partials/poster', ['movie' => $movie]) ?>
    </a>
    <div class="card-meta">
        <span><?= (int) $movie['thoi_luong'] ?> phút</span>
        <?php foreach ($movie['categories'] as $tag) : ?>
            <a class="tag" href="/movies?category=<?= View::escape((string) $tag['ma_the_loai']) ?>"><?= View::escape($tag['ten_the_loai']) ?></a>
        <?php endforeach; ?>
    </div>
    <h3><a href="<?= View::escape($detailUrl) ?>"><?= View::escape($movie['ten_phim']) ?></a></h3>
</article>
