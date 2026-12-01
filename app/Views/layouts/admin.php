<?php use App\Core\View; ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::escape($title ?? 'Quản trị') ?> · Viet Cinema</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <a class="skip-link" href="#main">Đến nội dung chính</a>
    <?= View::render('partials/header', ['currentUser' => $currentUser ?? null]) ?>
    <div class="container admin-shell">
        <aside class="panel">
            <p class="eyebrow">Viet Cinema Studio</p>
            <h2>Quản trị</h2>
            <?php if ($demo ?? false) : ?>
                <p>Giao diện minh họa</p>
            <?php else : ?>
                <nav class="admin-links" aria-label="Điều hướng quản trị">
                    <a href="/admin">Tổng quan</a>
                    <a href="/admin/movies">Phim</a>
                    <a href="/admin/categories">Thể loại</a>
                    <a href="/admin/users">Người dùng</a>
                </nav>
            <?php endif; ?>
            <a href="/">Về trang chủ ↗</a>
        </aside>
        <main id="main">
            <?= View::render('partials/alerts', ['errors' => [], 'message' => null]) ?>
            <?= $content ?>
        </main>
    </div>
    <?= View::render('partials/footer') ?>
</body>
</html>
