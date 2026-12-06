<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\ShowtimeSchedule;

$day = $calendar['day'];
$today = $calendar['today'];
$date = CinemaDates::date($day);
$movieChoice = $filters['movie'];
$hasFilters = array_filter($filters, static fn ($value) => $value !== '') !== [];
$formats = $calendar['formats'];
if ($filters['format'] !== '') {
    $formats[$filters['format']] = $filters['format'];
}
?>
<section class="page-heading schedule-heading">
    <div><h1>Lịch chiếu</h1><p class="lead">Chọn ngày, tìm phim và đặt ghế cho suất chiếu của bạn.</p></div>
</section>
<?= View::render('partials/showtime-dates', ['calendar' => $calendar, 'path' => '/showtimes', 'query' => $filters]) ?>
<form class="panel schedule-filters" method="get" action="/showtimes">
    <div class="schedule-filter-fields">
        <label class="schedule-search">Tìm tên phim
            <input type="search" name="q" maxlength="100" value="<?= View::escape($filters['q']) ?>" placeholder="Nhập tên phim">
        </label>
        <label>Thể loại
            <select name="genre"><option value="">Tất cả thể loại</option>
                <?php foreach ($genres as $genre) : ?>
                    <option value="<?= View::escape((string) $genre['ma_the_loai']) ?>" <?= (string) $genre['ma_the_loai'] === $filters['genre'] ? 'selected' : '' ?>>
                        <?= View::escape($genre['ten_the_loai']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Khung giờ
            <select name="time"><option value="">Cả ngày</option>
                <?php foreach (ShowtimeSchedule::TIME_BANDS as $key => [$label]) : ?>
                    <option value="<?= $key ?>" <?= $filters['time'] === $key ? 'selected' : '' ?>><?= View::escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (count($formats) > 1 || $filters['format'] !== '') : ?>
            <label>Định dạng
                <select name="format"><option value="">Mọi định dạng</option>
                    <?php foreach ($formats as $format) : ?><option value="<?= View::escape($format) ?>" <?= $format === $filters['format'] ? 'selected' : '' ?>>
                        <?= View::escape($format) ?></option><?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <label>Ngày chiếu <input type="date" name="day" min="<?= $today ?>" value="<?= $day >= $today ? $day : $today ?>" required></label>
        <label>Phim
            <select name="movie"><option value="">Tất cả phim</option>
                <?php foreach ($choices as $choice) : ?>
                    <option value="<?= View::escape((string) $choice['ma_phim']) ?>" <?= (string) $choice['ma_phim'] === $movieChoice ? 'selected' : '' ?>>
                        <?= View::escape($choice['ten_phim']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <div class="schedule-filter-actions">
        <label class="schedule-open-filter"><input type="checkbox" name="open" value="1" <?= $filters['open'] === '1' ? 'checked' : '' ?>> Chỉ còn mở bán</label>
        <button class="button" type="submit">Tìm suất chiếu</button>
        <?php if ($hasFilters) : ?><a class="button button-outline" href="<?= View::escape(ShowtimeSchedule::url('/showtimes', ['day' => max($today, $day)])) ?>">Đặt lại</a><?php endif; ?>
    </div>
</form>
<section class="schedule-results" aria-labelledby="sessions-title">
    <div class="section-heading schedule-result-header"><h2 id="sessions-title">Suất chiếu ngày <?= $date->format('d/m/Y') ?></h2>
        <?php if ($movies !== []) : ?><span class="muted"><?= count($movies) ?> phim · <?= count($calendar['showtimes']) ?> suất</span><?php endif; ?>
    </div>
    <?= View::render('partials/showtime-program', compact('calendar', 'movies', 'selectedShowtime') + ['path' => '/showtimes', 'query' => $filters]) ?>
</section>
