<?php use App\Core\View; ?>
<section class="page-heading">
    <h1><?= $screening === '' ? 'Khám phá phim' : 'Phim ' . View::escape(mb_strtolower($screeningStatuses[$screening], 'UTF-8')) ?></h1>
</section>
<?= View::render('partials/catalog-filter', compact('search', 'category', 'categories', 'screening', 'screeningStatuses') + ['action' => '/movies']) ?>
<?php if ($movies === []) : ?>
    <section class="panel empty-state">
        <h2>Không tìm thấy phim</h2><p>Thử từ khóa hoặc thay đổi bộ lọc.</p>
        <a class="button button-outline" href="/movies">Xem tất cả phim</a>
    </section>
<?php else : ?>
    <p class="muted catalog-summary" role="status"><?= $total ?> phim</p>
    <div class="movie-grid">
        <?php foreach ($movies as $movie) : ?>
            <?= View::render('partials/movie-card', [
                'movie' => $movie, 'screening' => $screening,
                'bookable' => isset($bookableMovies[$movie['ma_phim']]),
            ]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= View::render('partials/pagination', compact('page', 'pages') + [
    'base' => '/movies', 'filters' => ['q' => $search, 'category' => $category] + ($screening === '' ? [] : ['status' => $screening]),
]) ?>
