<?php
$pageTitle = "Trang chủ";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
    <div style="text-align: center; padding: 60px 0;">
        <h1 style="font-size: 2.5rem; margin-bottom: 16px;">
            Chào mừng đến với <span style="color: var(--primary);">Viet Cinema</span>
        </h1>
        <p style="color: var(--text-secondary); font-size: 1.15rem; margin-bottom: 32px;">
            Hệ thống đặt vé xem phim trực tuyến
        </p>
        
        <a href="pages/chon-suat.php" class="btn btn-primary btn-lg">
            Đặt vé ngay <i class="fas fa-ticket-alt"></i>
        </a>
    </div>

    <!-- Demo Movie Card -->
    <h2 style="margin-bottom: 24px;">Phim đang chiếu</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 24px;">
        <div style="background: var(--surface); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border);">
            <img src="https://via.placeholder.com/200x300/1a1a1a/ffffff?text=Avengers" alt="Avengers" style="width: 100%; height: 280px; object-fit: cover;">
            <div style="padding: 16px;">
                <h4 style="margin-bottom: 8px;">Avengers: Endgame</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">Hành động • 181 phút</p>
                <a href="pages/chon-suat.php" class="btn btn-primary" style="width: 100%; padding: 10px;">Đặt vé</a>
            </div>
        </div>

        <div style="background: var(--surface); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border);">
            <img src="https://via.placeholder.com/200x300/1a1a1a/ffffff?text=Spider-Man" alt="Spider-Man" style="width: 100%; height: 280px; object-fit: cover;">
            <div style="padding: 16px;">
                <h4 style="margin-bottom: 8px;">Spider-Man: No Way Home</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">Hành động • 148 phút</p>
                <a href="pages/chon-suat.php" class="btn btn-primary" style="width: 100%; padding: 10px;">Đặt vé</a>
            </div>
        </div>

        <div style="background: var(--surface); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border);">
            <img src="https://via.placeholder.com/200x300/1a1a1a/ffffff?text=Dune+2" alt="Dune" style="width: 100%; height: 280px; object-fit: cover;">
            <div style="padding: 16px;">
                <h4 style="margin-bottom: 8px;">Dune: Part Two</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">Khoa học viễn tưởng • 166 phút</p>
                <a href="pages/chon-suat.php" class="btn btn-primary" style="width: 100%; padding: 10px;">Đặt vé</a>
            </div>
        </div>

        <div style="background: var(--surface); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border);">
            <img src="https://via.placeholder.com/200x300/1a1a1a/ffffff?text=Inside+Out+2" alt="Inside Out 2" style="width: 100%; height: 280px; object-fit: cover;">
            <div style="padding: 16px;">
                <h4 style="margin-bottom: 8px;">Inside Out 2</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">Hoạt hình • 96 phút</p>
                <a href="pages/chon-suat.php" class="btn btn-primary" style="width: 100%; padding: 10px;">Đặt vé</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>