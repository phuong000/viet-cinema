<?php
$pageTitle = 'Quản lý Combo';
$currentPage = 'combos';
require_once __DIR__ . '/../../includes/admin-layout-start.php';
?>

<div class="card-header" style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 24px; padding: 18px 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h3 style="font-family: 'Montserrat', sans-serif;">Danh sách Combo</h3>
        <button class="btn btn-primary"><i class="fas fa-plus"></i> Thêm combo</button>
    </div>
</div>

<div class="grid-3">
    <!-- Combo 1 -->
    <div class="card">
        <div style="height: 160px; background: var(--surface-2); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-popcorn" style="font-size: 3rem; color: var(--text-secondary);"></i>
        </div>
        <div style="padding: 20px;">
            <h4 style="margin-bottom: 8px;">Combo Solo</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">1 Bắp vừa + 1 Nước ngọt</p>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--primary); font-weight: 700; font-size: 1.15rem;">89.000đ</span>
                <span class="badge badge-success">Đang bán</span>
            </div>
            <div style="margin-top: 16px; display: flex; gap: 8px;">
                <button class="btn btn-outline btn-sm" style="flex:1;"><i class="fas fa-edit"></i> Sửa</button>
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>

    <!-- Combo 2 -->
    <div class="card">
        <div style="height: 160px; background: var(--surface-2); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-popcorn" style="font-size: 3rem; color: var(--text-secondary);"></i>
        </div>
        <div style="padding: 20px;">
            <h4 style="margin-bottom: 8px;">Combo Couple</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">1 Bắp lớn + 2 Nước ngọt</p>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--primary); font-weight: 700; font-size: 1.15rem;">129.000đ</span>
                <span class="badge badge-success">Đang bán</span>
            </div>
            <div style="margin-top: 16px; display: flex; gap: 8px;">
                <button class="btn btn-outline btn-sm" style="flex:1;"><i class="fas fa-edit"></i> Sửa</button>
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>

    <!-- Combo 3 -->
    <div class="card">
        <div style="height: 160px; background: var(--surface-2); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-popcorn" style="font-size: 3rem; color: var(--text-secondary);"></i>
        </div>
        <div style="padding: 20px;">
            <h4 style="margin-bottom: 8px;">Combo Family</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">2 Bắp lớn + 3 Nước ngọt</p>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--primary); font-weight: 700; font-size: 1.15rem;">189.000đ</span>
                <span class="badge badge-success">Đang bán</span>
            </div>
            <div style="margin-top: 16px; display: flex; gap: 8px;">
                <button class="btn btn-outline btn-sm" style="flex:1;"><i class="fas fa-edit"></i> Sửa</button>
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>

    <!-- Combo 4 -->
    <div class="card">
        <div style="height: 160px; background: var(--surface-2); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-cookie-bite" style="font-size: 3rem; color: var(--text-secondary);"></i>
        </div>
        <div style="padding: 20px;">
            <h4 style="margin-bottom: 8px;">Bắp rang bơ</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 12px;">Bắp lớn</p>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--primary); font-weight: 700; font-size: 1.15rem;">69.000đ</span>
                <span class="badge badge-warning">Tạm ẩn</span>
            </div>
            <div style="margin-top: 16px; display: flex; gap: 8px;">
                <button class="btn btn-outline btn-sm" style="flex:1;"><i class="fas fa-edit"></i> Sửa</button>
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/admin-layout-end.php'; ?>