<?php use App\Core\View; ?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-inner">
            <div class="footer-brand">
                <?= View::render('partials/brand') ?>
                <p>Đặt vé xem phim, chọn ghế và bắp nước cùng VietCinema.</p>
            </div>
            <nav aria-label="Khám phá"><h2>Khám phá</h2>
                <a href="/movies?status=now">Phim đang chiếu</a><a href="/movies?status=soon">Phim sắp chiếu</a>
                <a href="/movies?status=ended">Phim đã kết thúc</a><a href="/showtimes">Lịch chiếu</a><a href="/offers">Ưu đãi &amp; bắp nước</a>
            </nav>
            <nav aria-label="Tài khoản"><h2>Tài khoản</h2>
                <a href="/booking">Vé của tôi</a><a href="/booking-guide">Hướng dẫn đặt vé</a>
                <?php if ($currentUser === null) : ?><a href="/login">Đăng nhập</a><?php else : ?><a href="/account">Thông tin cá nhân</a><?php endif; ?>
            </nav>
            <nav aria-label="Phiên bản đồ án"><h2>Đồ án VietCinema</h2>
                <a href="/admin/demo">Dashboard mẫu</a><span>Thanh toán mô phỏng</span>
            </nav>
        </div>
        <div class="footer-bottom"><span>VietCinema</span><span>Website đặt vé mô phỏng</span></div>
    </div>
</footer>
