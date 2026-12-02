<?php
use App\Core\View;

$money = static fn (int $amount): string => number_format($amount, 0, ',', '.') . ' ₫';
?>
<section class="page-heading">
    <h1>Khu vực quản trị</h1>
</section>
<div class="stat-grid">
    <a class="panel admin-stat stat-primary" href="/admin/payments">
        <span>Doanh thu mô phỏng hôm nay</span><strong><?= $money((int) $sales['today']) ?></strong>
        <small>Tổng tích lũy <?= $money((int) $sales['revenue']) ?></small>
    </a>
    <a class="panel admin-stat" href="/admin/bookings">
        <span>Đơn đặt vé</span><strong><?= (int) $sales['orders'] ?></strong>
    </a>
    <a class="panel admin-stat" href="/admin/tickets">
        <span>Vé còn hiệu lực hoặc đã dùng</span><strong><?= (int) $sales['tickets'] ?></strong>
    </a>
    <a class="panel admin-stat" href="/admin/movies">
        <span>Phim</span><strong><?= (int) $stats['movies'] ?></strong>
        <small><?= (int) $stats['published'] ?> đã công bố</small>
    </a>
    <a class="panel admin-stat" href="/admin/categories">
        <span>Thể loại</span><strong><?= (int) $stats['categories'] ?></strong>
    </a>
    <a class="panel admin-stat" href="/admin/users">
        <span>Người dùng</span><strong><?= (int) $stats['users'] ?></strong>
    </a>
</div>
<section class="panel admin-chart" aria-labelledby="revenue-title">
    <div class="section-heading">
        <div><h2 id="revenue-title">Doanh thu mô phỏng</h2><p class="muted">Thanh toán thành công · 14 ngày gần nhất · giờ Việt Nam</p></div>
        <strong><?= $money(array_sum($dailyRevenue)) ?></strong>
    </div>
    <?php if (max($dailyRevenue) === 0) : ?>
        <p class="empty-state">Chưa có thanh toán thành công trong khoảng này.</p>
    <?php else : ?>
        <div class="chart-plot" aria-label="Doanh thu theo ngày">
            <?php foreach ($dailyRevenue as $day => $amount) : ?>
                <?php $shortDay = substr($day, 8, 2) . '/' . substr($day, 5, 2); ?>
                <div class="chart-day">
                    <meter value="<?= $amount ?>" min="0" max="<?= max($dailyRevenue) ?>"
                        aria-label="<?= $shortDay ?>: <?= $money($amount) ?>" title="<?= $shortDay ?> · <?= $money($amount) ?>"></meter>
                    <span aria-hidden="true"><?= $shortDay ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <details class="revenue-data">
            <summary>Xem số liệu theo ngày</summary>
            <dl class="revenue-lines">
                <?php foreach ($dailyRevenue as $day => $amount) : ?>
                    <div><dt><?= substr($day, 8, 2) ?>/<?= substr($day, 5, 2) ?></dt><dd><?= $money($amount) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </details>
    <?php endif; ?>
</section>
<section class="panel admin-recent" aria-labelledby="recent-title">
    <div class="section-heading"><h2 id="recent-title">Đơn đặt vé gần đây</h2><a class="text-link" href="/admin/bookings">Xem tất cả</a></div>
    <?php if ($recent === []) : ?>
        <p class="empty-state">Chưa có đơn đặt vé.</p>
    <?php else : ?>
        <table class="admin-table">
            <thead><tr><th scope="col">Phim</th><th scope="col">Khách hàng</th><th scope="col">Tổng đơn</th><th scope="col">Trạng thái</th></tr></thead>
            <tbody>
                <?php foreach ($recent as $record) : ?>
                    <tr>
                        <th scope="row"><a href="/admin/bookings/<?= View::escape($record['ma_dat_ve']) ?>"><?= View::escape($record['ten_phim']) ?></a></th>
                        <td data-label="Khách hàng"><?= View::escape($record['ho_ten']) ?></td>
                        <td data-label="Tổng đơn"><?= $money((int) $record['tong_tien']) ?></td>
                        <td data-label="Trạng thái"><?= View::render('partials/status', ['status' => $record['trang_thai']]) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
