<?php
$pageTitle = 'Quản lý Đơn đặt vé';
$currentPage = 'bookings';
require_once __DIR__ . '/../../includes/admin-layout-start.php';
?>

<!-- Filter -->
<div class="filter-bar">
    <input type="text" class="form-control" placeholder="Tìm mã đơn, tên khách...">
    <select class="form-control">
        <option value="">Tất cả trạng thái</option>
        <option value="paid">Đã thanh toán</option>
        <option value="pending">Chờ thanh toán</option>
        <option value="cancelled">Đã hủy</option>
    </select>
    <input type="date" class="form-control">
    <button class="btn btn-primary"><i class="fas fa-search"></i> Lọc</button>
</div>

<div class="card">
    <div class="card-header">
        <h3>Danh sách đơn đặt vé</h3>
        <span style="color: var(--text-secondary); font-size: 0.9rem;">Tổng: 128 đơn</span>
    </div>
    <div class="card-body">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Phim</th>
                    <th>Ghế</th>
                    <th>Suất chiếu</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>VC20261201001</strong></td>
                    <td>
                        <div>Nguyễn Văn A</div>
                        <small style="color: var(--text-secondary);">0901234567</small>
                    </td>
                    <td>Avengers: Endgame</td>
                    <td>C4, C5</td>
                    <td>19:30 - 01/12<br><small style="color: var(--text-secondary);">Phòng 3</small></td>
                    <td><strong>180.000đ</strong></td>
                    <td>MoMo</td>
                    <td><span class="badge badge-success">Đã thanh toán</span></td>
                    <td>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-print"></i></a>
                    </td>
                </tr>
                <tr>
                    <td><strong>VC20261201002</strong></td>
                    <td>
                        <div>Trần Thị B</div>
                        <small style="color: var(--text-secondary);">0912345678</small>
                    </td>
                    <td>Spider-Man</td>
                    <td>D2, D3, D4</td>
                    <td>16:00 - 01/12<br><small style="color: var(--text-secondary);">Phòng 1</small></td>
                    <td><strong>360.000đ</strong></td>
                    <td>VNPay</td>
                    <td><span class="badge badge-success">Đã thanh toán</span></td>
                    <td>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-print"></i></a>
                    </td>
                </tr>
                <tr>
                    <td><strong>VC20261201003</strong></td>
                    <td>
                        <div>Lê Văn C</div>
                        <small style="color: var(--text-secondary);">0923456789</small>
                    </td>
                    <td>Dune: Part Two</td>
                    <td>B5</td>
                    <td>21:00 - 01/12<br><small style="color: var(--text-secondary);">Phòng 2</small></td>
                    <td><strong>150.000đ</strong></td>
                    <td>—</td>
                    <td><span class="badge badge-warning">Chờ thanh toán</span></td>
                    <td>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                        <a href="#" class="btn btn-danger btn-sm"><i class="fas fa-times"></i></a>
                    </td>
                </tr>
                <tr>
                    <td><strong>VC20261201004</strong></td>
                    <td>
                        <div>Phạm Thị D</div>
                        <small style="color: var(--text-secondary);">0934567890</small>
                    </td>
                    <td>Inside Out 2</td>
                    <td>A1, A2, E3, E4</td>
                    <td>14:30 - 01/12<br><small style="color: var(--text-secondary);">Phòng 4</small></td>
                    <td><strong>420.000đ</strong></td>
                    <td>ZaloPay</td>
                    <td><span class="badge badge-danger">Đã hủy</span></td>
                    <td>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                    </td>
                </tr>
                <tr>
                    <td><strong>VC20261130088</strong></td>
                    <td>
                        <div>Hoàng Văn E</div>
                        <small style="color: var(--text-secondary);">0945678901</small>
                    </td>
                    <td>Avengers: Endgame</td>
                    <td>F1, F2</td>
                    <td>22:15 - 30/11<br><small style="color: var(--text-secondary);">Phòng 3</small></td>
                    <td><strong>240.000đ</strong></td>
                    <td>MoMo</td>
                    <td><span class="badge badge-success">Đã thanh toán</span></td>
                    <td>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                        <a href="#" class="btn btn-outline btn-sm"><i class="fas fa-print"></i></a>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/admin-layout-end.php'; ?>
