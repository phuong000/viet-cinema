<?php use App\Core\View; ?>
<section class="page-heading">
    <h1>Khám phá phim</h1>
</section>
<?= View::render('partials/catalog-filter', compact('search', 'category', 'categories') + ['action' => '/movies']) ?>
<?php if ($movies === []) : ?>
    <section class="panel empty-state"><h2>Không tìm thấy phim</h2><p>Thử từ khóa hoặc thể loại khác.</p></section>
<?php else : ?>
    <p class="muted" role="status"><?= $total ?> phim</p>
    <div class="movie-grid">
        <?php foreach ($movies as $movie) : ?>
            <?= View::render('partials/movie-card', ['movie' => $movie]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= View::render('partials/pagination', compact('page', 'pages') + [
    'base' => '/movies', 'filters' => ['q' => $search, 'category' => $category],
]) ?>
