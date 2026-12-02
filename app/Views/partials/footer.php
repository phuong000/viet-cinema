<?php use App\Core\View; ?>
<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <?= View::render('partials/brand') ?>
            <p>Phim đang chiếu, lịch chiếu và vé của bạn.</p>
        </div>
        <nav aria-label="Liên kết cuối trang">
            <a href="/movies">Tất cả phim</a>
            <a href="/showtimes">Lịch chiếu</a>
            <a href="/booking">Vé của tôi</a>
        </nav>
        <div class="footer-note">
            <span>Phiên bản đặt vé mô phỏng</span>
            <a href="/admin/demo">Dashboard mẫu</a>
        </div>
    </div>
</footer>
