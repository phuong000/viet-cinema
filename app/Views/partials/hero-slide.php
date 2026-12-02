<?php
use App\Core\View;
use App\Services\Movies\PosterStorage;

$poster = PosterStorage::url($movie['poster'] ?? null);
$id = $movie === null ? '' : (string) $movie['ma_phim'];
?>
<div class="hero-art" aria-hidden="true">
    <?php if ($poster !== null) : ?>
        <img src="<?= View::escape($poster) ?>" alt="" fetchpriority="high">
    <?php endif; ?>
</div>
<div class="container hero-content">
    <div class="hero-copy">
        <?php if ($movie === null) : ?>
            <p class="eyebrow">Viet Cinema</p>
            <h1>Màn ảnh lớn.<br>Cảm xúc thật.</h1>
            <p class="hero-description">Khám phá phim, chọn suất chiếu và đặt ghế cho buổi xem của bạn.</p>
            <div class="actions">
                <a class="button" href="/movies">Khám phá phim</a>
                <a class="button button-outline" href="/showtimes">Lịch chiếu</a>
            </div>
        <?php else : ?>
            <p class="eyebrow"><?= $screening === 'now' ? 'Đang chiếu nổi bật' : 'Sắp chiếu' ?></p>
            <h1><?= View::escape($movie['ten_phim']) ?></h1>
            <p class="film-meta">
                <?php if (!empty($movie['gioi_han_tuoi'])) : ?><span class="age-tag"><?= View::escape($movie['gioi_han_tuoi']) ?></span><?php endif; ?>
                <span><?= (int) $movie['thoi_luong'] ?> phút</span>
                <?php if ($movie['categories'] !== []) : ?>
                    <span><?= View::escape(implode(' · ', array_column($movie['categories'], 'ten_the_loai'))) ?></span>
                <?php endif; ?>
                <?php if ($screening === 'soon') : ?><span>Khởi chiếu <?= View::escape(date('d/m/Y', strtotime($movie['ngay_khoi_chieu']))) ?></span><?php endif; ?>
            </p>
            <?php if (!empty($movie['mo_ta'])) : ?><p class="hero-description"><?= View::escape($movie['mo_ta']) ?></p><?php endif; ?>
            <div class="actions">
                <?php if ($bookable) : ?><a class="button" href="/showtimes?movie=<?= View::escape($id) ?>">Đặt vé ngay</a><?php endif; ?>
                <a class="button <?= $bookable ? 'button-outline' : '' ?>" href="/movies/<?= View::escape($id) ?>">Chi tiết phim</a>
            </div>
        <?php endif; ?>
    </div>
</div>
