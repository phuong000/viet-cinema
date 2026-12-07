<?php use App\Core\View; ?>
<section class="premium-row premium-row-<?= View::escape($variant) ?>" data-premium-rail aria-labelledby="<?= View::escape($id) ?>">
    <div class="section-heading">
        <div><h2 id="<?= View::escape($id) ?>"><?= View::escape($title) ?></h2>
            <?php if ($note !== '') : ?><p class="muted"><?= View::escape($note) ?></p><?php endif; ?></div>
        <a class="text-link premium-all" href="<?= View::escape($url) ?>">Xem tất cả <span aria-hidden="true">→</span></a>
    </div>
    <?php if ($movies === []) : ?>
        <p class="panel empty-state">Chưa có phim trong danh mục này.</p>
    <?php else : ?>
        <div class="premium-rail-shell">
            <div class="premium-track" data-rail-track data-scroll-region>
                <?php foreach (array_slice($movies, 0, 10) as $index => $movie) : ?>
                    <?= View::render('partials/movie-card', [
                        'movie' => $movie,
                        'variant' => $variant,
                        'rank' => $variant === 'ranking' ? $index + 1 : null,
                        'bookable' => isset($bookableMovies[$movie['ma_phim']]),
                        'previews' => $previews,
                    ]) ?>
                <?php endforeach; ?>
            </div>
            <button class="icon-button premium-rail-arrow rail-prev" type="button" data-rail-prev aria-label="<?= View::escape($title . ' trước') ?>" hidden>‹</button>
            <button class="icon-button premium-rail-arrow rail-next" type="button" data-rail-next aria-label="<?= View::escape($title . ' tiếp theo') ?>" hidden>›</button>
        </div>
    <?php endif; ?>
</section>
