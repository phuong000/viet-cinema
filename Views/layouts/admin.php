<?php
use App\Core\Csrf;
use App\Core\View;

$demo = $demo ?? false;
$adminName = $adminName ?? 'Quản trị viên';
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
$seatRoute = preg_match('~^/admin/rooms/[^/]+/seats(?:/|$)~', $path) === 1;
$isActive = static fn (string $url): bool => $seatRoute ? $url === '/admin/seats'
    : $path === $url || ($url !== '/admin' && str_starts_with($path, $url . '/'));
$groups = [
    'catalog' => ['Quản lý phim', 'movie', ['Phim' => '/admin/movies', 'Thể loại' => '/admin/categories']],
    'exhibition' => ['Vận hành rạp', 'calendar_month', ['Phòng chiếu' => '/admin/rooms', 'Ghế' => '/admin/seats', 'Suất chiếu' => '/admin/showtimes']],
    'sales' => ['Bán hàng', 'fastfood', ['Combo' => '/admin/combos', 'Mã giảm giá' => '/admin/discounts']],
    'transactions' => ['Giao dịch', 'confirmation_number', ['Đơn đặt vé' => '/admin/bookings', 'Thanh toán' => '/admin/payments',
        'Cài đặt thanh toán' => '/admin/payment-settings', 'Vé QR' => '/admin/tickets']],
];
?>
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
    <link rel="stylesheet" href="/assets/css/obsidian.css">
    <link rel="icon" type="image/svg+xml" href="/assets/images/brand/viet-cinema-icon.svg">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <link rel="stylesheet" href="/assets/css/brand.css">
    <script src="/assets/js/cinema.js" defer></script>
    <script src="/assets/js/admin.js" defer></script>
</head>
<body class="admin-theme<?= $demo ? ' admin-demo-theme' : '' ?>">
    <a class="skip-link" href="#main">Đến nội dung chính</a>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Điều hướng quản trị">
        <div class="admin-sidebar-brand">
            <a class="brand" href="<?= $demo ? '/' : '/admin' ?>" aria-label="VietCinema">
                <img class="admin-brand-full" src="/assets/images/brand/viet-cinema-logo-dark.svg" width="640" height="200" alt="">
                <img class="admin-brand-compact" src="/assets/images/brand/viet-cinema-icon.svg" width="120" height="120" alt="">
            </a>
            <?php if (!$demo) : ?>
                <button class="icon-button admin-drawer-close" type="button" data-admin-close aria-label="Đóng menu" hidden>×</button>
            <?php endif; ?>
        </div>
        <?php if ($demo) : ?>
            <p class="admin-demo-caption muted">Giao diện minh họa</p>
        <?php else : ?>
            <nav class="admin-links" aria-label="Menu chức năng">
                <a class="admin-nav-item" href="/admin" aria-label="Tổng quan" <?= $isActive('/admin') ? 'aria-current="page"' : '' ?>>
                    <span class="vc-icon" aria-hidden="true">dashboard</span><span class="admin-nav-label">Tổng quan</span>
                </a>
                <?php foreach ($groups as $key => [$label, $icon, $links]) : ?>
                    <?php $active = array_filter($links, $isActive) !== []; ?>
                    <details class="admin-nav-group" name="admin-nav" data-admin-group="<?= $key ?>"
                        <?= $active ? 'open data-current-group' : '' ?>>
                        <summary class="admin-nav-item" aria-label="<?= $label ?>" title="<?= $label ?>">
                            <span class="vc-icon" aria-hidden="true"><?= $icon ?></span><span class="admin-nav-label"><?= $label ?></span>
                            <span class="group-chevron" aria-hidden="true">⌄</span>
                        </summary>
                        <div class="admin-subnav">
                            <?php foreach ($links as $text => $url) : ?>
                                <a href="<?= $url ?>" <?= $isActive($url) ? 'aria-current="page"' : '' ?>><?= $text ?></a>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
                <a class="admin-nav-item" href="/admin/users" aria-label="Người dùng" <?= $isActive('/admin/users') ? 'aria-current="page"' : '' ?>>
                    <span class="vc-icon" aria-hidden="true">group</span><span class="admin-nav-label">Người dùng</span>
                </a>
            </nav>
        <?php endif; ?>
        <div class="admin-sidebar-end">
            <a class="admin-nav-item" href="/" aria-label="Về trang chủ VietCinema" title="Về trang chủ">
                <span class="vc-icon" aria-hidden="true">movie</span><span class="admin-nav-label">Về trang chủ</span>
            </a>
            <?php if (!$demo) : ?>
                <button class="admin-nav-item admin-collapse" type="button" data-admin-collapse aria-label="Thu gọn sidebar" aria-pressed="false" hidden>
                    <span class="vc-icon" aria-hidden="true">chevron_left</span><span class="admin-nav-label">Thu gọn sidebar</span>
                </button>
                <div class="admin-sidebar-user"><span class="admin-avatar vc-icon" aria-hidden="true">account_circle</span>
                    <div class="admin-nav-label"><strong><?= View::escape($adminName) ?></strong><small>Admin</small></div></div>
            <?php endif; ?>
        </div>
    </aside>
    <button class="admin-drawer-backdrop" data-admin-close type="button" aria-label="Đóng menu" tabindex="-1" hidden></button>
    <div class="admin-shell">
        <header class="admin-topbar">
            <?php if (!$demo) : ?>
                <button class="icon-button admin-menu-toggle" type="button" data-admin-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Mở menu quản trị" hidden>
                    <span class="vc-icon" aria-hidden="true">menu</span>
                </button>
            <?php endif; ?>
            <nav class="admin-breadcrumb" aria-label="Vị trí trang">
                <?php if (!$demo && $path !== '/admin') : ?><a href="/admin">Admin</a><span aria-hidden="true">/</span><?php endif; ?>
                <strong aria-current="page"><?= View::escape($title ?? 'Quản trị') ?></strong>
            </nav>
            <?php if (!$demo) : ?>
                <form class="admin-global-search" method="get" action="/admin/bookings" role="search">
                    <input type="search" name="q" maxlength="100" aria-label="Tìm đơn theo mã, khách hoặc phim" placeholder="Tìm mã đơn, tên khách, phim…">
                    <button type="submit" aria-label="Tìm đơn đặt vé"><span class="vc-icon" aria-hidden="true">search</span></button>
                </form>
                <details class="admin-account">
                    <summary aria-label="Tài khoản Admin"><span class="admin-avatar vc-icon" aria-hidden="true">account_circle</span></summary>
                    <div class="admin-account-menu">
                        <strong><?= View::escape($adminName) ?></strong><small class="muted">Quản trị viên</small>
                        <a class="text-link" href="/">Về website</a>
                        <form method="post" action="/logout">
                            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                            <button class="button button-outline button-small" type="submit"><span class="vc-icon" aria-hidden="true">logout</span> Đăng xuất</button>
                        </form>
                    </div>
                </details>
            <?php endif; ?>
        </header>
        <main id="main" class="admin-main">
            <?= View::render('partials/alerts', ['errors' => [], 'message' => null]) ?>
            <?= $content ?>
        </main>
    </div>
</body>
</html>
