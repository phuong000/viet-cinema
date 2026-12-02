<?php
use App\Core\View;
use App\Models\Movies\Movie;

$screening = $now !== [] ? 'now' : 'soon';
$slides = array_slice($now !== [] ? $now : $soon, 0, 5);
$hero = static fn (?array $movie): string => View::render('partials/hero-slide', [
    'movie' => $movie, 'screening' => $screening,
    'bookable' => $movie !== null && isset($quickMovies[$movie['ma_phim']]),
]);
?>
<section class="cinema-hero" data-carousel aria-roledescription="băng chuyền" aria-label="Phim nổi bật">
    <div class="hero-frame" data-carousel-content><?= $hero($slides[0] ?? null) ?></div>
    <?php if (count($slides) > 1) : ?>
        <div class="container carousel-controls" data-carousel-controls hidden>
            <button class="icon-button" type="button" data-slide-step="-1" aria-label="Phim nổi bật trước">‹</button>
            <div class="slide-dots" aria-label="Chọn phim nổi bật">
                <?php foreach ($slides as $index => $slide) : ?>
                    <button type="button" data-slide="<?= $index ?>" aria-label="<?= View::escape($slide['ten_phim']) ?>"
                        <?= $index === 0 ? 'aria-current="true"' : '' ?>></button>
                <?php endforeach; ?>
            </div>
            <button class="icon-button" type="button" data-slide-step="1" aria-label="Phim nổi bật tiếp theo">›</button>
            <span class="sr-only" data-slide-status role="status"></span>
        </div>
        <?php foreach ($slides as $slide) : ?><template data-slide-template><?= $hero($slide) ?></template><?php endforeach; ?>
    <?php endif; ?>
</section>
<div class="container home-content">
    <section class="quick-book panel" aria-labelledby="quick-title">
        <div>
            <h2 id="quick-title">Mua vé nhanh</h2>
            <p>Chọn phim và ngày chiếu</p>
        </div>
        <?php if ($quickMovies === []) : ?>
            <p class="muted">Chưa có suất mở bán.</p><a class="button button-outline" href="/showtimes">Xem lịch chiếu</a>
        <?php else : ?>
            <form method="get" action="/showtimes" data-quick-book>
                <label for="quick-movie" class="sr-only">Chọn phim</label>
                <select id="quick-movie" name="movie">
                    <option value="">Tất cả phim</option>
                    <?php foreach ($quickMovies as $id => $name) : ?>
                        <option value="<?= View::escape((string) $id) ?>"><?= View::escape($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="quick-day" class="sr-only">Chọn ngày chiếu</label>
                <select id="quick-day" name="day">
                    <option value="">Tất cả ngày</option>
                    <?php foreach ($quickDays as $day => $filmIds) : ?>
                        <option value="<?= View::escape($day) ?>" data-movies="<?= View::escape(implode(' ', array_keys($filmIds))) ?>">
                            <?= View::escape(date('d/m/Y', strtotime($day))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Xem suất chiếu</button>
            </form>
        <?php endif; ?>
    </section>
    <?php foreach (['now' => $now, 'soon' => $soon] as $status => $movies) : ?>
        <?= View::render('partials/movie-shelf', [
            'heading' => 'Phim ' . mb_strtolower(Movie::SCREENING_STATUSES[$status], 'UTF-8'), 'shelfId' => 'films-' . $status,
            'movies' => $movies, 'screening' => $status, 'bookableMovies' => $quickMovies,
            'url' => '/movies?status=' . $status,
        ]) ?>
    <?php endforeach; ?>
</div>
