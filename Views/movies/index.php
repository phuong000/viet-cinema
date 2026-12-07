<?php
use App\Core\View;
use App\Models\Movies\Movie;
$criteria = array_filter(['q' => $search, 'category' => $category, 'status' => $screening] + $filters,
    static fn (string $value): bool => $value !== '');
?>
<section class="page-heading">
    <h1><?= $collectionLabel !== null ? View::escape($collectionLabel)
        : ($screening === '' ? 'Khám phá phim' : 'Phim ' . View::escape(mb_strtolower($screeningStatuses[$screening], 'UTF-8'))) ?></h1>
</section>
<nav class="customer-tabs" aria-label="Danh mục phim">
    <?php foreach (['' => 'Tất cả phim'] + $screeningStatuses as $key => $label) : ?>
        <?php $query = array_filter(array_replace($criteria, ['status' => $key]), static fn ($value) => $value !== ''); ?>
        <a href="<?= View::escape('/movies' . ($query ? '?' . http_build_query($query) : '')) ?>"
            <?= $key === $screening ? 'aria-current="page"' : '' ?>><?= View::escape($label) ?></a>
    <?php endforeach; ?>
</nav>
<?= View::render('partials/catalog-filter', compact('search', 'category', 'categories', 'screening', 'screeningStatuses', 'filters', 'ages', 'hasRatings')
    + ['action' => '/movies', 'sorts' => Movie::SORTS]) ?>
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
                'bookable' => isset($bookableMovies[$movie['ma_phim']]), 'format' => $formats[$movie['ma_phim']] ?? null,
            ]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= View::render('partials/pagination', compact('page', 'pages') + [
    'base' => '/movies', 'filters' => $criteria,
]) ?>
