<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\Auth\Role;
?>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/" aria-label="Viet Cinema — Trang chủ">VIET<span>CINEMA</span><b>●</b></a>
        <nav aria-label="Điều hướng chính">
            <a href="/movies">Phim</a>
            <a href="/showtimes">Lịch chiếu</a>
            <a href="/booking">Đặt vé</a>
        </nav>
        <?php if (($currentUser ?? null) === null) : ?>
            <a class="button button-outline button-small" href="/login">Đăng nhập</a>
        <?php else : ?>
            <div class="header-account">
                <?php if ($currentUser->role === Role::Admin) : ?>
                    <a class="button button-outline button-small" href="/admin">Quản trị</a>
                <?php endif; ?>
                <form method="post" action="/logout">
                    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                    <button class="button button-outline button-small" type="submit">Đăng xuất</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
