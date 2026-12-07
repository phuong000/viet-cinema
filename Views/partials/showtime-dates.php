<?php
use App\Core\View;
use App\Helpers\ShowtimeSchedule;

$weekdays = ['Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ Nhật'];
$fragment = $fragment ?? '';
?>
<nav class="schedule-calendar" aria-label="Chọn ngày chiếu" data-showtime-calendar>
    <button class="schedule-calendar-arrow icon-button" type="button" data-calendar-prev aria-label="Cuộn về các ngày trước" hidden>‹</button>
    <div class="schedule-calendar-track" data-calendar-track data-scroll-region>
        <?php foreach ($calendar['days'] as $key => $date) : ?>
            <?php $weekday = $weekdays[(int) $date->format('N') - 1]; ?>
            <a class="schedule-date" href="<?= View::escape(ShowtimeSchedule::url($path, ['day' => $key] + $query, $fragment)) ?>"
                aria-label="<?= View::escape(($key === $calendar['today'] ? 'Hôm nay, ' : '') . $weekday . ', ' . $date->format('d/m/Y')) ?>"
                <?= $key === $calendar['day'] ? 'aria-current="date"' : '' ?> data-date="<?= $key ?>">
                <span><?= $key === $calendar['today'] ? 'Hôm nay' : View::escape($weekday) ?></span>
                <time datetime="<?= $key ?>"><?= $date->format('d/m') ?></time>
            </a>
        <?php endforeach; ?>
    </div>
    <button class="schedule-calendar-arrow icon-button" type="button" data-calendar-next aria-label="Cuộn tới các ngày sau" hidden>›</button>
</nav>
