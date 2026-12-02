<?php use App\Core\View; ?>
<?= View::render('booking/steps', ['step' => 1]) ?>
<section class="page-heading">
    <h1>Lịch chiếu</h1>
    <p class="lead">Chọn phim và ngày để xem các suất đang mở bán.</p>
</section>
<form class="panel showtime-filters" method="get" action="/showtimes">
    <label>Phim
        <select name="movie">
            <option value="">Tất cả phim</option>
            <?php foreach ($choices as $choice) : ?>
                <option value="<?= View::escape((string) $choice['ma_phim']) ?>"
                    <?= (string) $choice['ma_phim'] === $movieChoice ? 'selected' : '' ?>><?= View::escape($choice['ten_phim']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Ngày chiếu <input type="date" name="day" value="<?= View::escape($day) ?>"></label>
    <button class="button">Tìm suất chiếu</button>
</form>
<section aria-labelledby="sessions-title">
    <h2 class="section-heading" id="sessions-title">Suất chiếu</h2>
    <?= View::render('partials/showtime-list', ['showtimes' => $showtimes, 'canReset' => $movieChoice !== '' || $day !== '']) ?>
</section>
