<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Admin'; ?> - Viet Cinema</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="icon">C</div>
            <div>Viet <span>Cinema</span></div>
        </div>

        <nav class="sidebar-menu">
            <div class="menu-label">Tổng quan</div>
            <a href="dashboard.php" class="menu-item <?php echo ($currentPage ?? '') === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>

            <div class="menu-label">Quản lý nội dung</div>
            <a href="movies.php" class="menu-item <?php echo ($currentPage ?? '') === 'movies' ? 'active' : ''; ?>">
                <i class="fas fa-film"></i> Phim
            </a>
            <a href="showtimes.php" class="menu-item <?php echo ($currentPage ?? '') === 'showtimes' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Suất chiếu
            </a>
            <a href="rooms.php" class="menu-item <?php echo ($currentPage ?? '') === 'rooms' ? 'active' : ''; ?>">
                <i class="fas fa-door-open"></i> Phòng chiếu
            </a>

            <div class="menu-label">Đặt vé & Bán hàng</div>
            <a href="bookings.php" class="menu-item <?php echo ($currentPage ?? '') === 'bookings' ? 'active' : ''; ?>">
                <i class="fas fa-ticket-alt"></i> Đơn đặt vé
            </a>
            <a href="combos.php" class="menu-item <?php echo ($currentPage ?? '') === 'combos' ? 'active' : ''; ?>">
                <i class="fas fa-popcorn"></i> Combo
            </a>
            <a href="discounts.php" class="menu-item <?php echo ($currentPage ?? '') === 'discounts' ? 'active' : ''; ?>">
                <i class="fas fa-percent"></i> Mã giảm giá
            </a>

            <div class="menu-label">Người dùng</div>
            <a href="users.php" class="menu-item <?php echo ($currentPage ?? '') === 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Khách hàng
            </a>

            <div class="menu-label">Hệ thống</div>
            <a href="#" class="menu-item">
                <i class="fas fa-cog"></i> Cài đặt
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../index.php" class="menu-item">
                <i class="fas fa-arrow-left"></i> Về trang chủ
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-sign-out-alt"></i> Đăng xuất
            </a>
        </div>
    </aside>

    <!-- Main -->
    <div class="main-content">
        <div class="topbar">
            <h1><?php echo $pageTitle ?? 'Admin'; ?></h1>
            <div class="topbar-right">
                <span style="color: var(--text-secondary); font-size: 0.9rem;">Xin chào, <strong>Admin</strong></span>
                <div class="admin-avatar">A</div>
            </div>
        </div>
        <div class="content">
