<?php use App\Core\View; ?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">Viet Cinema / Trải nghiệm điện ảnh</p>
        <h1>Màn ảnh lớn.<br><em>Cảm xúc thật.</em></h1>
        <p class="lead">Chào mừng đến với <?= View::escape($title) ?>. Khám phá phim mới và tìm câu chuyện dành cho bạn.</p>
        <div class="actions">
            <a class="button" href="/movies">Khám phá phim <span>↗</span></a>
            <a class="button button-outline" href="/showtimes">Lịch chiếu</a>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="light-beam"></div>
        <div class="cinema-screen"><span>VIET CINEMA</span><b>THE NEXT<br>STORY IS YOURS.</b><small>ĐIỆN ẢNH KẾT NỐI CHÚNG TA</small></div>
        <div class="seat-row"></div><div class="seat-row second-row"></div>
    </div>
</section>
<section class="section">
    <div class="section-heading">
        <h2>Phim nổi bật</h2>
        <a class="text-link" href="/movies">Tất cả phim ↗</a>
    </div>
    <?php if ($movies === []) : ?>
        <div class="panel">Chưa có phim đang công bố.</div>
    <?php else : ?>
        <div class="movie-grid">
            <?php foreach ($movies as $movie) : ?>
                <?= View::render('partials/movie-card', ['movie' => $movie]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
