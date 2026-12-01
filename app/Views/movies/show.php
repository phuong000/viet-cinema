<?php use App\Core\View; ?>
<section class="page-heading">
    <p><a class="text-link" href="/movies">← Tất cả phim</a></p>
    <h1><?= View::escape($movie['ten_phim']) ?></h1>
</section>
<div class="detail-grid">
    <?= View::render('partials/poster', ['movie' => $movie]) ?>
    <section class="panel film-detail" aria-label="Thông tin phim">
        <div class="film-tags">
            <?php foreach ($categories as $tag) : ?>
                <a class="tag" href="/movies?category=<?= View::escape((string) $tag['ma_the_loai']) ?>"><?= View::escape($tag['ten_the_loai']) ?></a>
            <?php endforeach; ?>
        </div>
        <dl>
            <div><dt>Thời lượng</dt><dd><?= (int) $movie['thoi_luong'] ?> phút</dd></div>
            <?php foreach (['ngay_khoi_chieu' => 'Khởi chiếu', 'gioi_han_tuoi' => 'Độ tuổi', 'dao_dien' => 'Đạo diễn', 'dien_vien' => 'Diễn viên'] as $field => $label) : ?>
                <?php if ($movie[$field] !== null && $movie[$field] !== '') : ?>
                    <div><dt><?= View::escape($label) ?></dt><dd><?= View::escape((string) $movie[$field]) ?></dd></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </dl>
        <?php if ($movie['mo_ta'] !== null && $movie['mo_ta'] !== '') : ?>
            <h2>Nội dung</h2>
            <p class="film-description"><?= View::escape($movie['mo_ta']) ?></p>
        <?php endif; ?>
    </section>
</div>
