<?php
use App\Core\View;
use App\Helpers\CinemaDates;
use App\Helpers\ShowtimeSchedule;

[$state, $label] = ShowtimeSchedule::status($show);
$bookable = ShowtimeSchedule::onSale($show);
$start = CinemaDates::local($show['gio_bat_dau']);
$end = CinemaDates::local($show['gio_ket_thuc']);
$time = $start->format('H:i');
$room = $show['ten_phong'];
$labelText = $time . ' · ' . $room . ' · ' . $label;
$info = 'schedule-info-' . $id;
?>
<div class="schedule-slot slot-<?= $state ?>" data-slot="<?= $id ?>" data-slot-state="<?= $state ?>">
    <?php if ($bookable) : ?>
        <a class="schedule-book" href="<?= View::escape(ShowtimeSchedule::url('/showtimes/' . $id . '/seats', ['return' => $returnUrl])) ?>"
            aria-label="<?= View::escape('Chọn ghế · ' . $labelText) ?>" aria-describedby="<?= $info ?>"
            <?= $selected ? 'aria-current="true"' : '' ?>>
            <time datetime="<?= $start->format(DATE_ATOM) ?>"><?= $time ?></time>
            <span><?= View::escape($room) ?></span><small><?= $selected ? 'Đang chọn' : $label ?></small>
        </a>
    <?php else : ?>
        <div class="schedule-disabled" aria-label="<?= View::escape($labelText) ?>">
            <time datetime="<?= $start->format(DATE_ATOM) ?>"><?= $time ?></time>
            <span><?= View::escape($room) ?></span><small><?= $label ?></small>
        </div>
    <?php endif; ?>
    <details class="schedule-slot-details" data-slot-details>
        <summary aria-label="<?= View::escape('Thông tin suất ' . $labelText) ?>" aria-controls="<?= $info ?>"><span aria-hidden="true">i</span></summary>
        <div class="schedule-slot-info" id="<?= $info ?>">
            <dl>
                <div><dt>Giờ chiếu</dt><dd><?= $time ?>–<?= $end->format($start->format('Y-m-d') === $end->format('Y-m-d') ? 'H:i' : 'H:i (d/m)') ?></dd></div>
                <div><dt>Phòng</dt><dd><?= View::escape($room) ?></dd></div>
                <div><dt>Định dạng</dt><dd><?= View::escape($show['dinh_dang']) ?></dd></div>
                <div><dt>Giá vé cơ bản</dt><dd><?= number_format((int) $show['gia_ve'], 0, ',', '.') ?> ₫</dd></div>
                <?php if ((bool) $show['on_sale']) : ?><div><dt>Ghế trống</dt><dd data-available-seats><?= (int) $show['available_seats'] ?></dd></div><?php endif; ?>
            </dl>
            <p>Chưa gồm phụ phí theo loại ghế và combo.</p>
        </div>
    </details>
</div>
