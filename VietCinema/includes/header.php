<?php require_once dirname(__DIR__, 2) . '/legacy/deny-entry-point.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Viet Cinema'; ?> - Đặt vé xem phim</title>
    <link rel="stylesheet" href="/VietCinema/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="/VietCinema/" class="logo">
                <div class="logo-icon">C</div>
                <div>Viet <span>Cinema</span></div>
            </a>

            <nav class="nav">
                <a href="/VietCinema/">Trang chủ</a>
                <a href="#">Phim đang chiếu</a>
                <a href="#">Lịch chiếu</a>
                <a href="#">Rạp</a>
            </nav>

            <div style="display: flex; gap: 12px; align-items: center;">
                <a href="#" class="btn btn-outline" style="padding: 8px 16px;">Đăng nhập</a>
                <a href="#" class="btn btn-primary" style="padding: 8px 16px;">Đăng ký</a>
            </div>
        </div>
    </header>

    <main>