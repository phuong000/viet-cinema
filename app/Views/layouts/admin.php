<?php use App\Core\View; ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= View::escape($title ?? 'Quản trị') ?> · Viet Cinema</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/cinema.css">
    <link rel="stylesheet" href="/assets/css/booking.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="/assets/js/cinema.js" defer></script>
    <script src="/assets/js/admin.js" defer></script>
</head>
<body class="admin-theme">
    <a class="skip-link" href="#main">Đến nội dung chính</a>
    <?= View::render('partials/header', ['currentUser' => $currentUser ?? null]) ?>
    <div class="container admin-shell">
        <aside class="panel admin-sidebar">
            <h2>Quản trị</h2>
            <?php if ($demo ?? false) : ?>
                <p class="muted">Giao diện minh họa</p>
            <?php else : ?>
                <nav class="admin-links" aria-label="Điều hướng quản trị">
                    <?php
                    $groups = [
                        ['Tổng quan' => '/admin'],
                        ['Phim' => '/admin/movies', 'Thể loại' => '/admin/categories', 'Phòng chiếu' => '/admin/rooms',
                            'Ghế' => '/admin/seats', 'Suất chiếu' => '/admin/showtimes'],
                        ['Combo' => '/admin/combos', 'Mã giảm giá' => '/admin/discounts', 'Đơn đặt vé' => '/admin/bookings',
                            'Thanh toán' => '/admin/payments', 'Vé' => '/admin/tickets', 'Người dùng' => '/admin/users'],
                    ];
                    $path = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
                    $seatRoute = preg_match('~^/admin/rooms/[^/]+/seats(?:/|$)~', $path) === 1;
                    ?>
                    <?php foreach ($groups as $links) : ?>
                        <div class="admin-link-group">
                            <?php foreach ($links as $label => $link) : ?>
                                <?php $active = $seatRoute ? $link === '/admin/seats'
                                    : $path === $link || ($link !== '/admin' && str_starts_with($path, $link . '/')); ?>
                                <a href="<?= $link ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= $label ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <a class="text-link" href="/">Về trang chủ</a>
        </aside>
        <main id="main">
            <?= View::render('partials/alerts', ['errors' => [], 'message' => null]) ?>
            <?= $content ?>
        </main>
    </div>
    <?= View::render('partials/footer') ?>
</body>
</html>
