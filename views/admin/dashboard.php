<?php
$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
require_once __DIR__ . '/../../includes/admin-layout-start.php';
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="label">Doanh thu hôm nay</div>
        <div class="value">12.450.000đ</div>
        <div class="change up"><i class="fas fa-arrow-up"></i> 12.5% so với hôm qua</div>
    </div>
    <div class="stat-card">
        <div class="label">Vé đã bán hôm nay</div>
        <div class="value">148</div>
        <div class="change up"><i class="fas fa-arrow-up"></i> 8.2%</div>
    </div>
    <div class="stat-card">
        <div class="label">Đơn đặt vé</div>
        <div class="value">86</div>
        <div class="change down"><i class="fas fa-arrow-down"></i> 3.1%</div>
    </div>
    <div class="stat-card">
        <div class="label">Khách hàng mới</div>
        <div class="value">24</div>
        <div class="change up"><i class="fas fa-arrow-up"></i> 15%</div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="card">
    <div class="card-header">
        <h3>Đơn đặt vé gần đây</h3>
        <a href="bookings.php" class="btn btn-outline btn-sm">Xem tất cả</a>
    </div>
    <div class="card-body">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Phim</th>
                    <th>Suất chiếu</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>VC20261201001</strong></td>
                    <td>Nguyễn Văn A</td>
                    <td>Avengers: Endgame</td>
                    <td>19:30 - 01/12</td>
                    <td>180.000đ</td>
                    <td><span class="badge badge-success">Đã thanh toán</span></td>
                </tr>
                <tr>
                    <td><strong>VC20261201002</strong></td>
                    <td>Trần Thị B</td>
                    <td>Spider-Man</td>
                    <td>16:00 - 01/12</td>
                    <td>270.000đ</td>
                    <td><span class="badge badge-success">Đã thanh toán</span></td>
                </tr>
                <tr>
                    <td><strong>VC20261201003</strong></td>
                    <td>Lê Văn C</td>
                    <td>Dune: Part Two</td>
                    <td>21:00 - 01/12</td>
                    <td>150.000đ</td>
                    <td><span class="badge badge-warning">Chờ thanh toán</span></td>
                </tr>
                <tr>
                    <td><strong>VC20261201004</strong></td>
                    <td>Phạm Thị D</td>
                    <td>Inside Out 2</td>
                    <td>14:30 - 01/12</td>
                    <td>320.000đ</td>
                    <td><span class="badge badge-danger">Đã hủy</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/admin-layout-end.php'; ?>