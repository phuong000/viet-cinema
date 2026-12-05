<?php
use App\Core\View;
use App\Services\Booking\PaymentMode;

$manualRevenue = PaymentMode::reportsManualRevenue();
$money = static fn (int $amount): string => number_format($amount, 0, ',', '.') . ' ₫';
$totals = array_column($dailyRevenue, 'revenue');
$combos = array_column($dailyRevenue, 'combo');
$rangeLink = static fn (int $window): string => '/admin?' . http_build_query(['days' => $window, 'q' => $search, 'status' => $status]);
$chartData = [];
foreach ($dailyRevenue as $day => $revenue) {
    $chartData[] = [$revenue['revenue'], $revenue['combo'], substr($day, 8, 2) . '/' . substr($day, 5, 2)];
}
$statusNames = ['HELD' => 'Đang giữ ghế', 'CONFIRMED' => 'Đã xác nhận', 'EXPIRED' => 'Đã hết hạn',
    'CANCELLED' => 'Đã hủy', 'REFUNDED' => 'Đã hoàn tiền'];
?>
<section class="panel admin-welcome">
    <div><h1>Xin chào, <?= View::escape($adminName ?? 'Quản trị viên') ?></h1>
        <p><span class="welcome-dot" aria-hidden="true"></span> <?= $manualRevenue ? 'Tổng quan đặt vé và tiền đã xác nhận' : 'Tổng quan đặt vé và lịch sử thanh toán mô phỏng' ?> · giờ Việt Nam</p></div>
    <a class="button" href="/admin/movies/new"><span class="vc-icon" aria-hidden="true">movie</span> Thêm phim mới</a>
</section>

<div class="dashboard-kpis" aria-label="Chỉ số hệ thống">
    <?php foreach ([
        [$manualRevenue ? 'Doanh thu đã xác nhận hôm nay' : 'Doanh thu mô phỏng hôm nay', $money((int) end($totals)),
            'trending_up', 'Tích lũy ' . $money((int) $sales['revenue']), '/admin/payments'],
        ['Vé đã phát hành', (string) (int) $sales['tickets'], 'confirmation_number', 'Còn hiệu lực hoặc đã dùng', '/admin/tickets'],
        ['Đơn đặt vé', (string) (int) $sales['orders'], 'shopping_basket', 'Tất cả trạng thái', '/admin/bookings'],
        ['Doanh thu combo hôm nay', $money((int) end($combos)), 'fastfood', 'Từ các đơn đã thanh toán', '/admin/combos'],
    ] as [$label, $value, $icon, $context, $url]) : ?>
        <a class="panel admin-stat dashboard-kpi" href="<?= $url ?>">
            <span><?= $label ?></span><span class="vc-icon kpi-icon" aria-hidden="true"><?= $icon ?></span>
            <strong><?= $value ?></strong><small><?= $context ?></small>
        </a>
    <?php endforeach; ?>
</div>

<section aria-labelledby="operations-alert-title">
    <h2 class="dt-alert-heading" id="operations-alert-title">Cảnh báo vận hành</h2>
    <div class="dt-alerts-grid">
        <?php foreach ($alerts as [$label, $count, $url]) : ?>
            <a class="panel dt-alert<?= $count ? ' has-alert' : '' ?>" href="<?= View::escape($url) ?>">
                <span><?= View::escape($label) ?></span><strong><?= number_format((int) $count, 0, ',', '.') ?></strong>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<div class="dashboard-data">
    <section class="panel admin-chart" aria-labelledby="revenue-title">
        <div class="chart-heading">
            <div><p class="eyebrow">Doanh thu mô phỏng</p><h2 id="revenue-title"><?= $money(array_sum($totals)) ?></h2>
                <p class="muted"><?= $days ?> ngày gần nhất · thanh toán thành công</p></div>
            <nav class="range-links" aria-label="Khoảng thống kê">
                <?php foreach ([7, 14, 30] as $window) : ?>
                    <a href="<?= View::escape($rangeLink($window)) ?>" <?= $days === $window ? 'aria-current="page"' : '' ?>><?= $window ?> ngày</a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="chart-plot" data-revenue="<?= View::escape(json_encode($chartData, JSON_THROW_ON_ERROR)) ?>">
            <canvas class="revenue-canvas" role="img" aria-label="Biểu đồ doanh thu mô phỏng và phần combo theo ngày" hidden></canvas>
            <div class="chart-fallback">
                <?php foreach ($chartData as [$amount, $combo, $day]) : ?>
                    <div class="chart-day"><meter value="<?= $amount ?>" min="0" max="<?= max(1, max($totals)) ?>"
                        aria-label="<?= $day ?> <?= $money($amount) ?>"></meter><span aria-hidden="true"><?= $day ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="chart-key">
            <span><i></i> Tổng <?= $money(array_sum($totals)) ?></span><span><i></i> Combo <?= $money(array_sum($combos)) ?></span>
        </div>
        <details class="revenue-data">
            <summary>Xem số liệu theo ngày</summary>
            <dl class="revenue-lines">
                <?php foreach ($chartData as [$amount, $combo, $day]) : ?>
                    <div><dt><?= $day ?></dt><dd><?= $money($amount) ?> <small>Combo <?= $money($combo) ?></small></dd></div>
                <?php endforeach; ?>
            </dl>
        </details>
    </section>
    <section class="panel dashboard-top" aria-labelledby="top-movies-title">
        <div class="section-heading"><h2 id="top-movies-title"><span aria-hidden="true"></span> Top phim</h2>
            <a class="text-link" href="/admin/movies">Danh mục →</a></div>
        <p class="muted">Theo vé phát hành trong <?= $days ?> ngày gần nhất.</p>
        <?php if ($topMovies === []) : ?>
            <p class="dashboard-empty">Chưa có vé hợp lệ trong khoảng này.</p>
        <?php else : ?>
            <ol class="top-movies">
                <?php foreach ($topMovies as $i => $film) : ?>
                    <li>
                        <span class="top-rank"><?= $i + 1 ?></span>
                        <a class="top-thumb" href="/admin/movies/<?= View::escape((string) $film['ma_phim']) ?>/edit" aria-label="<?= View::escape($film['ten_phim']) ?>">
                            <?= View::render('partials/poster', ['movie' => $film]) ?></a>
                        <div><a href="/admin/movies/<?= View::escape((string) $film['ma_phim']) ?>/edit"><?= View::escape($film['ten_phim']) ?></a>
                            <small><?= (int) $film['tickets'] ?> vé</small></div>
                        <meter value="<?= (int) $film['tickets'] ?>" max="<?= (int) $topMovies[0]['tickets'] ?>" aria-label="<?= (int) $film['tickets'] ?> vé"></meter>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<section class="panel admin-recent" aria-labelledby="recent-title">
    <div class="section-heading"><h2 id="recent-title">Đơn đặt vé gần đây</h2><a class="text-link" href="/admin/bookings">Xem tất cả →</a></div>
    <form method="get" action="/admin" class="dashboard-filter">
        <input type="hidden" name="days" value="<?= $days ?>">
        <input type="search" name="q" maxlength="100" aria-label="Tìm đơn gần đây" placeholder="Tìm theo mã đơn, khách hoặc phim" value="<?= View::escape($search) ?>">
        <select name="status" aria-label="Trạng thái đơn đặt vé">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statusNames as $value => $label) : ?>
                <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button button-outline button-small" type="submit">Lọc</button>
    </form>
    <?php if ($recent === []) : ?>
        <p class="empty-state">Chưa có đơn đặt vé phù hợp.</p>
    <?php else : ?>
        <table class="admin-table dashboard-table">
            <thead><tr><th scope="col">Mã đơn</th><th scope="col">Khách hàng</th><th scope="col">Phim &amp; phòng</th>
                <th scope="col">Suất &amp; ghế</th><th scope="col">Tổng tiền</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
                <?php foreach ($recent as $record) : ?>
                    <?php $code = View::escape($record['ma_dat_ve']);
                    $local = (new DateTimeImmutable($record['gio_bat_dau'], new DateTimeZone('UTC')))
                        ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh')); ?>
                    <tr>
                        <th scope="row" class="order-code"><?= $code ?></th>
                        <td data-label="Khách hàng"><?= View::escape($record['nguoi_dat_ho_ten'] ?? $record['ho_ten']) ?></td>
                        <td data-label="Phim &amp; phòng"><?= View::escape($record['ten_phim']) ?><small><?= View::escape($record['ten_phong']) ?></small></td>
                        <td data-label="Suất &amp; ghế"><?= $local->format('H:i · d/m') ?><small><?= View::escape($record['seat_labels'] ?? '') ?></small></td>
                        <td data-label="Tổng tiền"><strong><?= $money((int) $record['tong_tien']) ?></strong></td>
                        <td data-label="Trạng thái"><?= View::render('partials/status', ['status' => $record['trang_thai']]) ?></td>
                        <td data-label="Thao tác"><a class="text-link" href="/admin/bookings/<?= $code ?>">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
