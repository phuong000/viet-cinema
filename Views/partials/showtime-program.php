<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\ShowtimeSchedule;

$detail = $detail ?? false;
$fragment = $detail ? '#lich-chieu' : '';
$dayQuery = ['day' => $calendar['day']] + $query;
$groups = [];
foreach ($calendar['showtimes'] as $show) {
    $groups[$show['ma_phim']][$show['dinh_dang']][] = $show;
}
?>
<?php if ($groups === []) : ?>
    <div class="panel empty-state schedule-empty" data-schedule-empty>
        <h3>Chưa có lịch chiếu phù hợp</h3>
        <p>Chọn ngày khác hoặc thay đổi bộ lọc để tìm suất chiếu.</p>
        <div class="actions">
            <?php if ($calendar['nearest'] !== null) : ?>
                <a class="button" data-nearest-day href="<?= View::escape(ShowtimeSchedule::url($path, ['day' => $calendar['nearest']] + $query, $fragment)) ?>">
                    Xem lịch ngày <?= CinemaDates::date($calendar['nearest'])->format('d/m') ?></a>
            <?php endif; ?>
            <a class="button button-outline" href="/movies?status=now">Xem phim đang công chiếu</a>
        </div>
    </div>
<?php else : ?>
    <div class="schedule-program<?= $detail ? ' schedule-program-detail' : '' ?>">
        <?php foreach ($groups as $film => $formats) : ?>
            <?php
            $movie = $movies[$film];
            $age = CinemaDates::age($movie['gioi_han_tuoi']);
            $genres = implode(' · ', array_column($movie['categories'] ?? [], 'ten_the_loai'));
            $info = ShowtimeSchedule::url('/movies/' . $film, ['day' => $calendar['day'], 'return' => ShowtimeSchedule::url('/showtimes', $dayQuery)]);
            $previewId = 'schedule-film-preview-' . $film;
            ?>
            <article class="schedule-movie" data-schedule-movie="<?= View::escape((string) $film) ?>"
                <?php if (!$detail) : ?>data-movie-preview="<?= View::escape($previewId) ?>" data-preview-media-only
                    aria-labelledby="schedule-film-<?= View::escape((string) $film) ?>"<?php endif; ?>>
                <?php if (!$detail) : ?>
                    <a class="schedule-poster movie-card__media" href="<?= View::escape($info) ?>"
                        aria-label="<?= View::escape($movie['ten_phim']) ?>" data-movie-preview-link>
                        <?= View::render('partials/poster', ['movie' => $movie, 'sizes' => '(max-width: 767px) 72px, 144px']) ?>
                    </a>
                <?php endif; ?>
                <div class="schedule-movie-content">
                    <?php if (!$detail) : ?>
                        <h3 id="schedule-film-<?= View::escape((string) $film) ?>"><a href="<?= View::escape($info) ?>" data-movie-preview-link><?= View::escape($movie['ten_phim']) ?></a></h3>
                        <ul class="schedule-movie-meta">
                            <?php if ($age !== '') : ?><li class="age-tag"><?= View::escape($age) ?></li><?php endif; ?>
                            <?php if ($genres !== '') : ?><li><?= View::escape($genres) ?></li><?php endif; ?>
                            <li><?= (int) $movie['thoi_luong'] ?> phút</li>
                            <?php if (($movie['rating'] ?? null) !== null) : ?>
                                <li class="customer-rating" aria-label="<?= View::escape('Điểm ' . number_format((float) $movie['rating']['average'], 1, ',', '.') . ' trên 5') ?>">
                                    <span aria-hidden="true">★</span> <?= number_format((float) $movie['rating']['average'], 1, ',', '.') ?>/5</li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>
                    <?php foreach ($formats as $format => $shows) : ?>
                        <div class="schedule-format">
                            <h<?= $detail ? '3' : '4' ?>><?= View::escape((string) $format) ?></h<?= $detail ? '3' : '4' ?>>
                            <ul class="schedule-slots">
                                <?php foreach ($shows as $show) : ?>
                                    <?php
                                    $id = (string) $show['ma_suat'];
                                    $returnUrl = ShowtimeSchedule::url($path, ['selected' => $id] + $dayQuery, $fragment);
                                    ?>
                                    <li><?= View::render('partials/showtime-slot', ['show' => $show, 'id' => $id,
                                        'selected' => $id === $selectedShowtime, 'returnUrl' => $returnUrl]) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (!$detail) : ?>
                    <?= View::render('partials/movie-preview', compact('movie', 'previewId') + [
                        'detailUrl' => $info,
                        'bookingUrl' => ShowtimeSchedule::url('/showtimes', ['movie' => (string) $film, 'day' => $calendar['day']]),
                        'bookable' => array_filter(array_merge(...array_values($formats)), [ShowtimeSchedule::class, 'onSale']) !== [],
                    ]) ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
