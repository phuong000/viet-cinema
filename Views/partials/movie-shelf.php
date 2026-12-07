<?php use App\Core\View; ?>
<section class="section movie-shelf" aria-labelledby="<?= View::escape($shelfId) ?>">
    <div class="section-heading">
        <div><h2 id="<?= View::escape($shelfId) ?>"><?= View::escape($heading) ?></h2>
            <?php if (isset($description)) : ?><p class="muted"><?= View::escape($description) ?></p><?php endif; ?></div>
        <?php if (isset($url)) : ?><a class="text-link" href="<?= View::escape($url) ?>">Xem tất cả</a><?php endif; ?>
    </div>
    <?php if ($movies === []) : ?>
        <div class="panel shelf-empty"><p>Danh sách phim đang được cập nhật.</p></div>
    <?php else : ?>
        <div class="movie-rail" data-scroll-region>
            <?php foreach ($movies as $movie) : ?>
                <?= View::render('partials/movie-card', [
                    'movie' => $movie, 'screening' => $screening ?? '',
                    'bookable' => isset($bookableMovies[$movie['ma_phim']]),
                ]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
