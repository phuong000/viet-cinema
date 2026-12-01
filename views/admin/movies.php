<?php
$pageTitle = 'Quản lý Phim';
$currentPage = 'movies';
require_once __DIR__ . '/../../includes/admin-layout-start.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div class="filter-bar" style="margin: 0;">
        <input type="text" class="form-control" placeholder="Tìm tên phim...">
        <select class="form-control">
            <option value="">Tất cả trạng thái</option>
            <option value="showing">Đang chiếu</option>
            <option value="coming">Sắp chiếu</option>
            <option value="stopped">Ngừng chiếu</option>
        </select>
    </div>
    <button class="btn btn-primary"><i class="fas fa-plus"></i> Thêm phim</button>
</div>

<div class="card">
    <div class="card-body">
        <table>
            <thead>
                <tr>
                    <th>Poster</th>
                    <th>Tên phim</th>
                    <th>Thể loại</th>
                    <th>Thời lượng</th>
                    <th>Ngày khởi chiếu</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="width: 50px; height: 70px; background: var(--surface-2); border-radius: 6px;"></div>
                    </td>
                    <td><strong>Avengers: Endgame</strong></td>
                    <td>Hành động, Khoa học viễn tưởng</td>
                    <td>181 phút</td>
                    <td>26/04/2019</td>
                    <td><span class="badge badge-success">Đang chiếu</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="width: 50px; height: 70px; background: var(--surface-2); border-radius: 6px;"></div>
                    </td>
                    <td><strong>Spider-Man: No Way Home</strong></td>
                    <td>Hành động</td>
                    <td>148 phút</td>
                    <td>17/12/2021</td>
                    <td><span class="badge badge-success">Đang chiếu</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="width: 50px; height: 70px; background: var(--surface-2); border-radius: 6px;"></div>
                    </td>
                    <td><strong>Dune: Part Two</strong></td>
                    <td>Khoa học viễn tưởng</td>
                    <td>166 phút</td>
                    <td>01/03/2024</td>
                    <td><span class="badge badge-info">Sắp chiếu</span></td>
                    <td>
                        <button class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="width: 50px; height: 70px; background: var(--surface-2); border-radius: 6px;"></div>
                    </td>
                    <td><strong>Inside Out 2</strong></td>
                    <td>Hoạt hình</td>
                    <td>96 phút</td>
                    <td>14/06/2024</td>
                    <td><span class="badge badge-success">Đang chiếu</span></td>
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