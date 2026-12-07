<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\ComboImage;
use App\Helpers\VisualAssets;

$renderSlide = static fn (?array $movie, bool $priority = false): string => View::render('partials/hero-slide', [
    'movie' => $movie, 'priority' => $priority, 'bookable' => $movie !== null && isset($quickMovies[$movie['ma_phim']]),
]);
$previews = new ArrayObject();
$rail = static fn (string $id, string $title, array $movies, string $url, string $variant = 'landscape', string $note = ''): string =>
    View::render('partials/premium-rail', compact('id', 'title', 'movies', 'url', 'variant', 'note') + ['bookableMovies' => $quickMovies, 'previews' => $previews]);
?>
<section class="cinema-hero premium-hero" data-carousel aria-roledescription="băng chuyền" aria-label="Phim nổi bật">
    <div class="hero-frame" data-carousel-content><?= $renderSlide($slides[0] ?? null, true) ?></div>
    <?php if (count($slides) > 1) : ?>
        <div class="container carousel-controls premium-hero-controls" data-carousel-controls hidden>
            <button class="icon-button" type="button" data-slide-step="-1" aria-label="Phim nổi bật trước"><span aria-hidden="true">‹</span></button>
            <div class="slide-dots premium-dots" aria-label="Chọn phim nổi bật">
                <?php foreach ($slides as $index => $slide) : ?>
                    <button type="button" data-slide="<?= $index ?>" aria-label="<?= View::escape($slide['ten_phim']) ?>"
                        <?= $index === 0 ? 'aria-current="true"' : '' ?>></button>
                <?php endforeach; ?>
            </div>
            <button class="icon-button" type="button" data-slide-step="1" aria-label="Phim nổi bật tiếp theo"><span aria-hidden="true">›</span></button>
            <button class="icon-button hero-autoplay" type="button" data-slide-toggle aria-label="Tạm dừng chuyển banner"><span aria-hidden="true">Ⅱ</span></button>
            <div class="premium-hero-progress" aria-hidden="true"><span data-slide-progress></span></div>
            <span class="sr-only" data-slide-status role="status"></span>
        </div>
        <?php foreach ($slides as $slide) : ?><template data-slide-template><?= $renderSlide($slide) ?></template><?php endforeach; ?>
    <?php endif; ?>
</section>
<div class="container home-content premium-home-content">
    <section class="quick-book panel premium-quick" id="quick-booking" aria-labelledby="quick-title">
        <h2 id="quick-title" class="sr-only">Đặt vé nhanh</h2>
        <?php if ($quickMovies === []) : ?>
            <div class="quick-empty"><p>Chưa có suất mở bán.</p><a class="button button-outline" href="/showtimes">Xem lịch chiếu</a></div>
        <?php else : ?>
            <form method="get" action="/showtimes" data-quick-book>
                <label for="quick-movie"><span><span class="vc-icon" aria-hidden="true">movie</span> Chọn phim</span>
                    <select id="quick-movie" name="movie">
                        <option value="">Tất cả phim</option>
                        <?php foreach ($quickMovies as $id => $name) : ?>
                            <option value="<?= View::escape((string) $id) ?>"><?= View::escape($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label for="quick-day"><span><span class="vc-icon" aria-hidden="true">calendar_month</span> Chọn ngày</span>
                    <select id="quick-day" name="day">
                        <option value="">Tất cả ngày</option>
                        <?php foreach ($quickDays as $day => $filmIds) : ?>
                            <option value="<?= View::escape($day) ?>" data-movies="<?= View::escape(implode(' ', array_keys($filmIds))) ?>">
                                <?= View::escape(date('d/m/Y', strtotime($day))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label for="quick-showtime"><span><span class="vc-icon" aria-hidden="true">airline_seat_recline_normal</span> Chọn suất chiếu</span>
                    <select id="quick-showtime" name="showtime">
                        <option value="">Tất cả suất</option>

                    </select>
                </label>
                <button class="button" type="submit"><span class="vc-icon" aria-hidden="true">confirmation_number</span> Mua vé nhanh</button>
                <script type="application/json" data-quick-choices><?= json_encode(array_map(
                    static fn (array $show): array => [(string) $show['ma_suat'], (string) $show['ma_phim'], $show['ngay_chieu'],
                        $show['gio_chieu'] . ' · ' . $show['ten_phong'] . ' · ' . $show['dinh_dang']],
                    $quickShows
                ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
            </form>
        <?php endif; ?>
    </section>
    <nav class="premium-section-nav" aria-label="Các danh mục phim trên trang chủ">
        <a href="/movies?status=now">Đang chiếu</a><a href="/movies?status=soon">Sắp chiếu</a><a href="/movies?status=ended">Đã kết thúc</a>
    </nav>
    <?= $rail('films-now', 'Phim đang chiếu', $now, '/movies?status=now', 'featured') ?>
    <?php if ($topMovies !== []) : ?>
        <?= $rail('top-phim', 'Top 10 phim bán chạy', $topMovies, '/movies?top=1&sort=popular', 'ranking', 'Vé hợp lệ phát hành trong 30 ngày qua') ?>
    <?php endif; ?>
    <?php if ($promotedCombos !== [] || $discounts !== []) : ?>
        <?php $promotion = ($discounts === [] ? null : VisualAssets::campaign('promotions')) ?? ComboImage::fallback(); ?>
        <section class="premium-promotion" aria-labelledby="premium-promotion-title">
            <div><h2 id="premium-promotion-title">Vé hay · Bắp nước ngon</h2>
                <p>Chọn combo và xem ưu đãi có thể áp dụng khi đặt vé.</p>
                <a class="button button-outline" href="/offers">Xem tất cả ưu đãi <span aria-hidden="true">→</span></a></div>
            <img src="<?= View::escape($promotion['url']) ?>" alt="" width="<?= $promotion['width'] ?>" height="<?= $promotion['height'] ?>"
                <?php if ($promotion['srcset'] !== null) : ?>srcset="<?= View::escape($promotion['srcset']) ?>" sizes="60vw"<?php endif; ?>
                loading="lazy" decoding="async" data-premium-image data-image-fallback="<?= View::escape(ComboImage::fallback()['url']) ?>">
        </section>
    <?php endif; ?>
    <?php if ($soon !== []) : ?><?= $rail('films-soon', 'Phim sắp chiếu', $soon, '/movies?status=soon', 'portrait') ?><?php endif; ?>
    <?php if ($rated !== []) : ?><?= $rail('high-rated', 'Phim được đánh giá cao', $rated, '/movies?rating=4&sort=rating') ?><?php endif; ?>
    <?php foreach ($collections as $key => $collection) : ?>
        <?php $shelfUrl = isset($collection['category']) ? '/movies?category=' . $collection['category'] : '/movies?collection=' . $key; ?>
        <?= $rail('collection-' . $key, $collection['label'], $collection['movies'], $shelfUrl) ?>
    <?php endforeach; ?>
    <?php if ($ended !== []) : ?><?= $rail('films-ended', 'Phim đã kết thúc công chiếu', $ended, '/movies?status=ended') ?><?php endif; ?>
    <section class="section home-today" aria-labelledby="home-today-title">
        <div class="section-heading"><h2 id="home-today-title">Lịch chiếu hôm nay</h2>
            <a class="text-link" href="/showtimes?day=<?= CinemaDates::today()->format('Y-m-d') ?>">Xem lịch hôm nay</a></div>
        <?= View::render('partials/showtime-list', ['showtimes' => $todayShows]) ?>
    </section>
</div>
<?= View::render('partials/home-offers', compact('promotedCombos', 'discounts')) ?>
<?php if ($recentReviews !== []) : ?>
<section class="container section customer-reviews" aria-labelledby="home-review-title">
    <div class="section-heading"><h2 id="home-review-title">Đánh giá khán giả</h2></div>
    <div class="customer-review-grid">
        <?php foreach ($recentReviews as $review) : ?>
            <article class="panel">
                <h3><a href="/movies/<?= View::escape((string) $review['ma_phim']) ?>#danh-gia"><?= View::escape($review['ten_phim']) ?></a></h3>
                <p class="muted"><?= View::escape($review['ho_ten']) ?> · <span class="customer-rating"><?= (int) $review['so_sao'] ?>/5</span></p>
                <p><?= View::escape($review['binh_luan']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<section class="container home-experience" aria-labelledby="experience-title">
    <div class="experience-heading"><h2 id="experience-title">Giới thiệu VietCinema</h2>
        <p>Từ chọn suất chiếu đến xuất trình vé, mọi bước đều có trên website.</p>
    </div>
    <div class="experience-grid">
        <?php foreach ([
            ['calendar_month', 'Lịch chiếu', 'Tìm suất theo phim và ngày.', '/showtimes'],
            ['airline_seat_recline_normal', 'Chọn ghế', 'Xem ghế thường, ghế VIP và tình trạng còn chỗ.', '#quick-booking'],
            ['fastfood', 'Bắp nước', 'Chọn combo kèm vé khi hoàn tất đơn.', '#uu-dai'],
            ['confirmation_number', 'Vé QR', 'Mở vé và xem lại đơn trong tài khoản.', '/booking'],
        ] as [$icon, $title, $description, $url]) : ?>
            <a class="panel experience-card" href="<?= $url ?>"><span class="vc-icon" aria-hidden="true"><?= $icon ?></span>
                <h3><?= $title ?></h3><p><?= $description ?></p><span class="experience-arrow" aria-hidden="true">→</span></a>
        <?php endforeach; ?>
    </div>
    <?php if ($currentUser === null) : ?>
        <div class="panel member-panel"><div><h2>Tài khoản VietCinema</h2><p>Đăng ký để lưu lịch sử đặt vé và xem vé QR của bạn.</p></div>
            <a class="button button-gold" href="/register">Đăng ký tài khoản</a></div>
    <?php endif; ?>
</section>
