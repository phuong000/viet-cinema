<?php
use App\Core\View;

$local = new DateTimeZone('Asia/Ho_Chi_Minh');
$utc = new DateTimeZone('UTC');
$byDay = [];
foreach ($showtimes as $showtime) {
    $start = (new DateTimeImmutable($showtime['gio_bat_dau'], $utc))->setTimezone($local);
    $byDay[$start->format('Y-m-d')][] = [$showtime, $start];
}
?>
<?php if ($byDay === []) : ?>
    <div class="panel empty-state">
        <h3>Lịch chiếu đang được cập nhật</h3>
        <p>Hiện chưa có suất chiếu sắp tới được mở bán.</p>
        <?php if (!empty($canReset)) : ?><a class="button button-outline" href="/showtimes">Xem tất cả lịch chiếu</a><?php endif; ?>
    </div>
<?php else : ?>
    <?php if (count($byDay) > 1) : ?>
        <nav aria-label="Đi đến ngày chiếu" class="date-links">
            <?php foreach (array_keys($byDay) as $day) : ?>
                <a class="button button-outline button-small" href="#ngay-<?= $day ?>"><?= substr($day, 8, 2) ?>/<?= substr($day, 5, 2) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div class="showtime-list">
        <?php foreach ($byDay as $day => $sessions) : ?>
            <section class="showtime-day" id="ngay-<?= $day ?>">
                <h3><?= $sessions[0][1]->format('d/m/Y') ?></h3>
                <?php foreach ($sessions as [$showtime, $start]) : ?>
                    <article class="panel showtime-card">
                        <time class="showtime-time" datetime="<?= $start->format(DATE_ATOM) ?>"><?= $start->format('H:i') ?></time>
                        <div class="showtime-info">
                            <?php if (empty($hideMovie)) : ?><h4><?= View::escape($showtime['ten_phim']) ?></h4><?php endif; ?>
                            <p><?= View::escape($showtime['ten_phong']) ?> · <?= View::escape($showtime['dinh_dang']) ?>
                                · <?= (int) $showtime['thoi_luong'] ?> phút</p>
                        </div>
                        <div class="showtime-action">
                            <?= View::render('partials/status', ['status' => $showtime['trang_thai']]) ?>
                            <strong><?= number_format((int) $showtime['gia_ve'], 0, ',', '.') ?> ₫</strong>
                            <a class="button" href="/showtimes/<?= View::escape((string) $showtime['ma_suat']) ?>/seats">Chọn ghế</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
