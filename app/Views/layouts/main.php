<?php use App\Core\View; ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= View::escape($title ?? 'Viet Cinema') ?> · Viet Cinema</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/cinema.css">
    <link rel="stylesheet" href="/assets/css/booking.css">
    <?php if (empty($home)) : ?><link rel="stylesheet" href="/assets/css/auth.css"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/obsidian.css">
    <meta name="description" content="Khám phá phim đang chiếu và sắp chiếu, chọn suất chiếu và đặt vé tại Viet Cinema.">
    <link rel="icon" type="image/svg+xml" href="/assets/images/brand/viet-cinema-icon.svg">
    <link rel="stylesheet" href="/assets/css/customer.css">
    <link rel="stylesheet" href="/assets/css/brand.css">
    <link rel="stylesheet" href="/assets/css/premium.css">
    <link rel="stylesheet" href="/assets/css/movie-preview.css">
    <?php if (isset($calendar)) : ?>
        <link rel="stylesheet" href="/assets/css/showtime.css">
        <script src="/assets/js/showtime.js" defer></script>
    <?php endif; ?>
    <script src="/assets/js/premium.js" defer></script>
    <script src="/assets/js/movie-preview.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
    <script src="/assets/js/customer.js" defer></script>
    <script src="/assets/js/cinema.js" defer></script>
    <?php if (empty($home)) : ?><script src="/assets/js/booking.js" defer></script><?php endif; ?>
</head>
<body class="premium-cinema<?= !empty($printLayout) ? ' customer-print' : '' ?>">
    <a class="skip-link" href="#main">Đến nội dung chính</a>
    <?= View::render('partials/header', ['currentUser' => $currentUser ?? null]) ?>
    <main id="main" class="<?= ($home ?? false) ? 'home-main' : 'container' ?>">
        <?= View::render('partials/alerts', ['errors' => $errors ?? [], 'message' => $message ?? null]) ?>
        <?= $content ?>
    </main>
    <?= View::render('partials/footer', ['currentUser' => $currentUser ?? null]) ?>
    <div class="movie-hover-panel" id="movie-hover-panel" popover="manual" role="region" aria-labelledby="movie-hover-title">
        <div class="movie-hover-panel__surface" data-movie-preview-content></div>
    </div>
    <dialog class="movie-preview-sheet" id="movie-preview-sheet" aria-labelledby="movie-sheet-title">
        <button class="icon-button movie-preview-sheet__close" type="button" data-movie-preview-close aria-label="Đóng thông tin phim" autofocus>×</button>
        <div data-movie-preview-content></div>
    </dialog>
</body>
</html>
