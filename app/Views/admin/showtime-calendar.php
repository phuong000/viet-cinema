<?php
use App\Core\View;
use App\Services\Admin\TableCell;

$first = new DateTimeImmutable($window[0]);
$end = new DateTimeImmutable($window[1]);
$span = $first->diff($end);
$days = new DatePeriod($first, new DateInterval('P1D'), $end);
$weekday = ['Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy', 'Chủ nhật'];
$byDay = [];
foreach ($rows as $row) {
    $byDay[$row['day']][] = $row;
}
?>
<div class="dt-calendar">
    <nav class="dt-mode" aria-label="Điều hướng lịch chiếu">
        <a class="button button-outline button-small" href="<?= $escape($url(['date' => $first->sub($span)->format('Y-m-d'), 'page' => null])) ?>">Kỳ trước</a>
        <strong><?= $first->format('d/m/Y') ?><?= $span->days > 1 ? ' – ' . $end->modify('-1 day')->format('d/m/Y') : '' ?></strong>
        <a class="button button-outline button-small" href="<?= $escape($url(['date' => $window[1], 'page' => null])) ?>">Kỳ sau</a>
    </nav>
    <div class="dt-calendar-grid <?= $span->days > 1 ? 'dt-calendar-week' : '' ?>">
        <?php foreach ($days as $day) : ?>
            <section>
                <h2><?= $weekday[(int) $day->format('N') - 1] ?> <span><?= $day->format('d/m') ?></span></h2>
                <?php if (empty($byDay[$day->format('Y-m-d')])) : ?><p class="muted">—</p><?php endif; ?>
                <?php foreach ($byDay[$day->format('Y-m-d')] ?? [] as $row) : ?>
                    <article>
                        <p class="dt-event-time"><?= TableCell::text('start', 'time', $row) ?> – <?= TableCell::text('end', 'end-time', $row) ?></p>
                        <h3><?= $escape($row['movie']) ?></h3>
                        <p class="muted"><?= $escape($row['room']) ?> · <?= $escape($row['format']) ?></p>
                        <?= TableCell::html('status', 'badge', $row) ?>
                        <?= View::render('admin/data-actions', $actionData + ['row' => $row, 'calendar' => true]) ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</div>
