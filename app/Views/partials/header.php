<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Auth\Role;

$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
$status = $_GET['status'] ?? '';
$links = [
    ['/', 'Trang chủ', $path === '/'],
    ['/movies?status=now', 'Phim đang chiếu', $path === '/movies' && $status === 'now'],
    ['/movies?status=soon', 'Phim sắp chiếu', $path === '/movies' && $status === 'soon'],
    ['/showtimes', 'Lịch chiếu', $path === '/showtimes' || str_starts_with($path, '/showtimes/')],
    ['/booking', 'Vé của tôi', $path === '/booking' || str_starts_with($path, '/booking/')],
];
?>
<header class="site-header">
    <div class="container header-inner">
        <?= View::render('partials/brand') ?>
        <nav class="site-nav" aria-label="Điều hướng chính">
            <?php foreach ($links as [$url, $label, $active]) : ?>
                <a href="<?= $url ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="header-search" role="search" method="get" action="/movies" aria-label="Tìm phim toàn trang">
            <input type="search" name="q" placeholder="Tìm phim" maxlength="100" aria-label="Tìm phim toàn trang">
            <button type="submit" aria-label="Tìm phim"><span class="search-icon" aria-hidden="true"></span></button>
        </form>
        <div class="header-account">
            <?php if ($currentUser === null) : ?>
                <a class="button button-small" href="/login">Đăng nhập</a>
            <?php else : ?>
                <?php if ($currentUser->role === Role::Admin) : ?>
                    <a class="button button-outline button-small" href="/admin">Quản trị</a>
                <?php endif; ?>
                <form method="post" action="/logout">
                    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                    <button class="button button-outline button-small" type="submit">Đăng xuất</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</header>
