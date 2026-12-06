<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Auth\Role;

$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$navLinks = static function (string $label) use ($path, $status): void { ?>
    <a href="/" <?= $path === '/' ? 'aria-current="page"' : '' ?>>Trang chủ</a>
    <details class="premium-film-menu" data-customer-menu>
        <summary>Phim <span aria-hidden="true">⌄</span></summary>
        <nav aria-label="<?= View::escape($label) ?>">
            <?php foreach (['' => 'Tất cả phim', 'now' => 'Đang chiếu', 'soon' => 'Sắp chiếu', 'ended' => 'Đã kết thúc'] as $key => $name) : ?>
                <a href="/movies<?= $key === '' ? '' : '?status=' . $key ?>" <?= $path === '/movies' && $status === $key ? 'aria-current="page"' : '' ?>>
                    <?= View::escape($name) ?></a>
            <?php endforeach; ?>
        </nav>
    </details>
    <a href="/showtimes" <?= $path === '/showtimes' ? 'aria-current="page"' : '' ?>>Lịch chiếu</a>
    <a href="/movies?top=1&amp;sort=popular">Top phim</a>
    <a href="/offers" <?= $path === '/offers' ? 'aria-current="page"' : '' ?>>Ưu đãi</a>
    <a href="/booking" <?= str_starts_with($path, '/booking') ? 'aria-current="page"' : '' ?>>Vé của tôi</a>
<?php };
?>
<header class="site-header">
    <div class="container header-inner">
        <?= View::render('partials/brand') ?>
        <nav class="site-nav" aria-label="Điều hướng chính"><?php $navLinks('Danh mục phim'); ?></nav>
        <form class="header-search premium-search" role="search" method="get" action="/movies" aria-label="Tìm phim toàn trang" data-premium-search>
            <input type="search" name="q" placeholder="Tìm phim…" maxlength="100" aria-label="Tìm phim toàn trang" autocomplete="off">
            <button type="submit" aria-label="Tìm phim"><span class="vc-icon" aria-hidden="true">search</span></button>
            <ul id="movie-search-suggestions" class="premium-suggestions" role="listbox" aria-label="Gợi ý phim và thể loại" hidden></ul>
            <span class="sr-only" role="status" data-suggestions-status></span>
        </form>
        <div class="header-account">
            <?php if ($currentUser === null) : ?>
                <a class="account-link" href="/login"><span class="vc-icon" aria-hidden="true">account_circle</span> Đăng nhập</a>
            <?php else : ?>
                <details class="customer-account" data-customer-menu>
                    <summary class="account-link"><span class="vc-icon" aria-hidden="true">account_circle</span> Tài khoản <span aria-hidden="true">⌄</span></summary>
                    <nav aria-label="Tài khoản khách hàng">
                        <a href="/account">Thông tin cá nhân</a>
                        <a href="/booking">Vé của tôi</a>
                        <a href="/booking?view=past">Lịch sử đặt vé</a>
                        <a href="/account/reviews">Đánh giá của tôi</a>
                        <?php if ($currentUser->role === Role::Admin) : ?><a href="/admin">Quản trị</a><?php endif; ?>
                        <form method="post" action="/logout">
                            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                            <button type="submit">Đăng xuất</button>
                        </form>
                    </nav>
                </details>
            <?php endif; ?>
        </div>
        <a class="button button-small header-book" href="/#quick-booking">Đặt vé ngay</a>
        <details class="mobile-nav">
            <summary class="icon-button" aria-label="Menu điều hướng"><span class="vc-icon" aria-hidden="true">menu</span></summary>
            <nav aria-label="Điều hướng trên điện thoại"><?php $navLinks('Danh mục phim trên điện thoại'); ?><a href="/#quick-booking">Đặt vé ngay</a></nav>
        </details>
    </div>
</header>
