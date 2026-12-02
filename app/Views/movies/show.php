<?php
use App\Core\View;
use App\Services\Movies\PosterStorage;

$id = (string) $movie['ma_phim'];
$poster = PosterStorage::url($movie['poster'] ?? null);
?>
<div class="film-feature">
    <div class="detail-art" aria-hidden="true">
        <?php if ($poster !== null) : ?><img src="<?= View::escape($poster) ?>" alt=""><?php endif; ?>
    </div>
    <div class="detail-grid">
        <?= View::render('partials/poster', ['movie' => $movie, 'priority' => true]) ?>
        <section class="film-detail" aria-label="Thông tin phim">
            <a class="text-link" href="/movies">Tất cả phim</a>
            <h1><?= View::escape($movie['ten_phim']) ?></h1>
            <p class="film-meta">
                <?php if (!empty($movie['gioi_han_tuoi'])) : ?><span class="age-tag"><?= View::escape($movie['gioi_han_tuoi']) ?></span><?php endif; ?>
                <span><?= (int) $movie['thoi_luong'] ?> phút</span>
                <?php if (!empty($movie['ngay_khoi_chieu'])) : ?>
                    <span>Khởi chiếu <?= View::escape(date('d/m/Y', strtotime($movie['ngay_khoi_chieu']))) ?></span>
                <?php endif; ?>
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
                <a class="button" href="#lich-chieu"><?= $showtimes === [] ? 'Lịch chiếu' : 'Đặt vé ngay' ?></a>
                <?php if ((int) $reviewSummary['total'] > 0) : ?>
                    <a class="button button-outline" href="#danh-gia"><?= number_format((float) $reviewSummary['average'], 1, ',', '.') ?>/5 · <?= (int) $reviewSummary['total'] ?> đánh giá</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
<section class="detail-section" id="lich-chieu">
    <div class="section-heading">
        <h2>Lịch chiếu</h2>
        <a class="text-link" href="/showtimes?movie=<?= View::escape($id) ?>">Xem suất chiếu theo ngày</a>
    </div>
    <?= View::render('partials/showtime-list', ['showtimes' => $showtimes, 'hideMovie' => true]) ?>
</section>
<?php if ($related !== []) : ?>
    <?= View::render('partials/movie-shelf', ['heading' => 'Phim liên quan', 'shelfId' => 'phim-lien-quan', 'movies' => $related]) ?>
<?php endif; ?>
<section class="panel film-reviews detail-section" id="danh-gia">
    <h2>Đánh giá phim</h2>
    <?php if ((int) $reviewSummary['total'] === 0) : ?>
        <p class="muted">Chưa có đánh giá.</p>
    <?php else : ?>
        <p><strong><?= number_format((float) $reviewSummary['average'], 1, ',', '.') ?>/5</strong>
            · <?= (int) $reviewSummary['total'] ?> đánh giá</p>
        <?php foreach ($reviews as $review) : ?>
            <article>
                <h3><?= View::escape($review['ho_ten']) ?> · <?= (int) $review['so_sao'] ?>/5</h3>
                <?php if ($review['binh_luan'] !== null) : ?><p><?= View::escape($review['binh_luan']) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
