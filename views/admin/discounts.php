<?php
$pageTitle = 'Quản lý Mã giảm giá';
$currentPage = 'discounts';
require_once __DIR__ . '/../../includes/admin-layout-start.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div class="filter-bar" style="margin: 0;">
        <input type="text" class="form-control" placeholder="Tìm mã giảm giá...">
        <select class="form-control">
            <option value="">Tất cả trạng thái</option>
            <option value="active">Đang hoạt động</option>
            <option value="expired">Hết hạn</option>
        </select>
    </div>
    <button class="btn btn-primary"><i class="fas fa-plus"></i> Tạo mã mới</button>
</div>

<div class="card">
    <div class="card-body">
        <table>
            <thead>
                <tr>
                    <th>Mã code</th>
                    <th>Loại giảm</th>
                    <th>Giá trị</th>
                    <th>Đã dùng / Giới hạn</th>
                    <th>Hạn sử dụng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong style="color: var(--primary);">VIET2026</strong></td>
                    <td>Giảm cố định</td>
                    <td>30.000đ</td>
                    <td>45 / 100</td>
                    <td>31/12/2026</td>
                    <td><span class="badge badge-success">Đang hoạt động</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <tr>
                    <td><strong style="color: var(--primary);">COMBO50</strong></td>
                    <td>Phần trăm</td>
                    <td>50%</td>
                    <td>12 / 50</td>
                    <td>15/12/2026</td>
                    <td><span class="badge badge-success">Đang hoạt động</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <tr>
                    <td><strong style="color: var(--primary);">NEWUSER</strong></td>
                    <td>Giảm cố định</td>
                    <td>20.000đ</td>
                    <td>89 / 200</td>
                    <td>30/11/2026</td>
                    <td><span class="badge badge-danger">Hết hạn</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <tr>
                    <td><strong style="color: var(--primary);">WEEKEND</strong></td>
                    <td>Phần trăm</td>
                    <td>15%</td>
                    <td>// 0 / Không giới hạn</td>
                    <td>31/01/2027</td>
                    <td><span class="badge badge-success">Đang hoạt động</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/admin-layout-end.php'; ?>