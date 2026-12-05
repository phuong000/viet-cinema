<?php
use App\Core\View;
use App\Helpers\CinemaDates;
?>
<section class="page-heading"><h1><?= View::escape($title) ?></h1></section>
<nav class="customer-tabs" aria-label="Tài khoản VietCinema">
    <a href="/account" <?= $profile !== null ? 'aria-current="page"' : '' ?>>Thông tin cá nhân</a>
    <a href="/booking">Vé của tôi</a>
    <a href="/account/reviews" <?= $profile === null ? 'aria-current="page"' : '' ?>>Đánh giá của tôi</a>
</nav>
<?php if ($profile !== null) : ?>
    <section class="panel customer-profile" aria-label="Hồ sơ">
        <dl>
            <div><dt>Họ và tên</dt><dd><?= View::escape($profile['ho_ten']) ?></dd></div>
            <div><dt>Email</dt><dd><?= View::escape($profile['email']) ?></dd></div>
            <?php if ($profile['so_dien_thoai'] !== null) : ?><div><dt>Số điện thoại</dt><dd><?= View::escape($profile['so_dien_thoai']) ?></dd></div><?php endif; ?>
            <?php if ($profile['ngay_sinh'] !== null) : ?><div><dt>Ngày sinh</dt><dd><?= CinemaDates::date($profile['ngay_sinh'])?->format('d/m/Y') ?></dd></div><?php endif; ?>
        </dl>
    </section>
<?php elseif ($reviews === []) : ?>
    <p class="panel empty-state">Bạn chưa đánh giá phim. Sau suất chiếu, các đơn có vé hợp lệ sẽ có mục viết đánh giá.</p>
<?php else : ?>
    <div class="customer-review-grid">
        <?php foreach ($reviews as $review) : ?>
            <article class="panel"><h2>
                <?php if ($review['trang_thai'] === 'PUBLISHED') : ?>
                    <a href="/movies/<?= View::escape((string) $review['ma_phim']) ?>#danh-gia"><?= View::escape($review['ten_phim']) ?></a>
                <?php else : ?><?= View::escape($review['ten_phim']) ?><?php endif; ?>
            </h2><p class="muted"><span class="customer-rating"><?= (int) $review['so_sao'] ?>/5</span> · <?= CinemaDates::local($review['ngay_tao'])->format('d/m/Y') ?></p>
            <?php if ($review['binh_luan'] !== null) : ?><p><?= View::escape($review['binh_luan']) ?></p><?php endif; ?></article>
        <?php endforeach; ?>
    </div>
    <?= View::render('partials/pagination', compact('page', 'pages') + ['base' => '/account/reviews', 'filters' => []]) ?>
<?php endif; ?>
