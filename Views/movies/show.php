<?php
use App\Core\View;
use App\Helpers\TrailerUrl;
use App\Helpers\CinemaDates;
use App\Helpers\PremiumArtwork;
use App\Helpers\ShowtimeSchedule;

$id = (string) $movie['ma_phim'];
$backdrop = PremiumArtwork::wideSet($movie);
$trailer = TrailerUrl::publicLink($movie['trailer'] ?? null);
$age = CinemaDates::age($movie['gioi_han_tuoi']);
$screening = $movie['screening'];
?>
<div class="film-feature">
    <div class="detail-art" aria-hidden="true">
        <img src="<?= View::escape($backdrop['url']) ?>" alt="" width="<?= $backdrop['width'] ?>" height="<?= $backdrop['height'] ?>"
            <?php if ($backdrop['srcset'] !== null) : ?>srcset="<?= View::escape($backdrop['srcset']) ?>" sizes="92vw"<?php endif; ?>
            decoding="async" data-premium-image>
    </div>
    <div class="detail-grid">
        <?= View::render('partials/poster', ['movie' => $movie, 'priority' => true]) ?>
        <section class="film-detail" aria-label="Thông tin phim">
            <a class="text-link" href="<?= View::escape($scheduleReturn ?? '/movies') ?>"><?= $scheduleReturn === null ? 'Tất cả phim' : 'Quay lại lịch chiếu' ?></a>
            <h1><?= View::escape($movie['ten_phim']) ?></h1>
            <p class="film-meta">
                <span class="customer-screening screening-<?= View::escape($screening) ?>"><?= View::escape(CinemaDates::SCREENING[$screening] ?? 'Chưa xác định lịch') ?></span>
                <?php if ($age !== '') : ?><span class="age-tag"><?= View::escape($age) ?></span><?php endif; ?>
                <span><?= (int) $movie['thoi_luong'] ?> phút</span>
                <?php if ($movie['ngay_khoi_chieu'] !== null) : ?><span>Công chiếu <?= CinemaDates::date($movie['ngay_khoi_chieu'])?->format('d/m/Y') ?></span><?php endif; ?>
                <?php if ($movie['ngay_ket_thuc'] !== null) : ?><span>Kết thúc <?= CinemaDates::date($movie['ngay_ket_thuc'])?->format('d/m/Y') ?></span><?php endif; ?>
            </p>
            <?php if ($categories !== []) : ?>
                <div class="film-tags">
                    <?php foreach ($categories as $tag) : ?>
                        <a class="tag" href="/movies?category=<?= View::escape((string) $tag['ma_the_loai']) ?>"><?= View::escape($tag['ten_the_loai']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($movie['mo_ta'])) : ?><p class="film-description"><?= View::escape($movie['mo_ta']) ?></p><?php endif; ?>
            <?php if (!empty($movie['dao_dien']) || !empty($movie['dien_vien'])) : ?>
                <dl>
                    <?php foreach (['dao_dien' => 'Đạo diễn', 'dien_vien' => 'Diễn viên'] as $field => $label) : ?>
                        <?php if (!empty($movie[$field])) : ?>
                            <div><dt><?= $label ?></dt><dd><?= View::escape($movie[$field]) ?></dd></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <div class="actions">
                <?php if ($calendar['hasBookable']) : ?><a class="button" href="#lich-chieu">Đặt vé ngay</a><?php endif; ?>
                <?php if ($trailer !== null) : ?>
                    <a class="button button-outline" href="<?= View::escape($trailer) ?>" target="_blank" rel="noopener noreferrer"><span class="vc-icon" aria-hidden="true">play_arrow</span> Xem trailer</a>
                <?php endif; ?>
                <?php if ((int) $reviewSummary['total'] > 0) : ?>
                    <a class="button button-outline" href="#danh-gia"><?= number_format((float) $reviewSummary['average'], 1, ',', '.') ?>/5 · <?= (int) $reviewSummary['total'] ?> đánh giá</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
<?php if ($screening !== 'ended') : ?>
    <?php $schedulePath = '/movies/' . $id; ?>
    <section class="detail-section schedule-detail" id="lich-chieu">
        <div class="section-heading"><h2>Lịch chiếu</h2>
            <a class="text-link" href="<?= View::escape(ShowtimeSchedule::url('/showtimes', ['movie' => $id, 'day' => $calendar['day']])) ?>">Xem suất chiếu theo ngày</a></div>
        <?= View::render('partials/showtime-dates', ['calendar' => $calendar, 'path' => $schedulePath, 'query' => $scheduleQuery, 'fragment' => '#lich-chieu']) ?>
        <?= View::render('partials/showtime-program', ['calendar' => $calendar, 'path' => $schedulePath, 'query' => $scheduleQuery,
            'selectedShowtime' => $selectedShowtime, 'movies' => [$id => $movie], 'detail' => true]) ?>
    </section>
<?php endif; ?>
<?= View::render('partials/film-reviews', compact('id', 'reviews', 'reviewSummary', 'reviewOrder', 'reviewSort')) ?>
<?php if ($related !== []) : ?>
    <?= View::render('partials/movie-shelf', ['heading' => 'Phim liên quan', 'shelfId' => 'phim-lien-quan',
        'movies' => $related, 'bookableMovies' => $bookableMovies]) ?>
<?php endif; ?>
