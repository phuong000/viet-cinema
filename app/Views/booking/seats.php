<?php
use App\Core\Csrf;
use App\Core\View;

$start = (new DateTimeImmutable($showtime['gio_bat_dau'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
$rows = [];
foreach ($seats as $seat) {
    $rows[$seat['hang_ghe']][] = $seat;
}
$states = ['AVAILABLE' => ['Ghế trống', '○'], 'HELD' => ['Đang giữ', '–'], 'SOLD' => ['Đã bán', '×']];
$seatTypes = array_unique(array_column($seats, 'loai_ghe'));
$canChoose = in_array('AVAILABLE', array_column($seats, 'availability'), true);
?>
<?= View::render('booking/steps', ['step' => 2]) ?>
<section class="page-heading">
    <h1>Chọn ghế</h1>
    <p class="lead"><?= View::escape($showtime['ten_phim']) ?> · <?= View::escape($showtime['ten_phong']) ?>
        · <?= $start->format('d/m/Y H:i') ?></p>
    <p><a class="text-link" href="<?= View::escape($scheduleReturn) ?>">Đổi suất chiếu</a></p>
</section>
<form method="post" action="/booking/holds" class="seat-layout" data-seat-form>
    <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
    <input type="hidden" name="ma_suat" value="<?= View::escape((string) $showtime['ma_suat']) ?>">
    <input type="hidden" name="ma_dat_ve" value="<?= View::escape($requestCode) ?>">
    <section class="panel seat-map" aria-label="Sơ đồ ghế">
        <div class="seat-screen">Màn hình</div>
        <ul class="seat-legend" aria-label="Chú thích ghế">
            <?php foreach ($states + ['SELECTED' => ['Đang chọn', '✓']] as $state => [$label, $symbol]) : ?>
                <li class="<?= strtolower($state) ?>"><span aria-hidden="true"><?= $symbol ?></span><?= $label ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="seat-rows">
            <?php foreach ($rows as $row => $positions) : ?>
                <fieldset class="booking-seat-row">
                    <legend class="sr-only">Hàng <?= View::escape((string) $row) ?></legend>
                    <div class="seat-row-items">
                        <span class="seat-row-label" aria-hidden="true"><?= View::escape((string) $row) ?></span>
                        <?php foreach ($positions as $seat) : ?>
                            <?php
                            $label = $seat['hang_ghe'] . $seat['so_ghe'];
                            [$state, $symbol] = $states[$seat['availability']];
                            ?>
                            <label class="seat-tile <?= strtolower($seat['availability']) ?> <?= $seat['loai_ghe'] === 'VIP' ? 'seat-vip' : '' ?>">
                                <input type="checkbox" name="ghe[]" value="<?= View::escape((string) $seat['ma_ghe']) ?>"
                                    aria-label="<?= View::escape($label . ' · ' . $seat['loai_ghe'] . ' · ' . $state) ?>"
                                    data-seat-label="<?= View::escape($label) ?>"
                                    <?= $seat['availability'] !== 'AVAILABLE' ? 'disabled' : '' ?>>
                                <span class="seat-face">
                                    <?= View::escape((string) $seat['so_ghe']) ?>
                                    <?php if ($seat['availability'] !== 'AVAILABLE') : ?><small aria-hidden="true"><?= $symbol ?></small><?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <?php if ($rows === []) : ?><p>Suất này chưa có sơ đồ ghế.</p><?php endif; ?>
        </div>
        <?php if (in_array('STANDARD', $seatTypes, true)) : ?><p class="seat-vip-key seat-standard-key muted"><span aria-hidden="true"></span>Ghế thường</p><?php endif; ?>
        <?php if (in_array('VIP', $seatTypes, true)) : ?><p class="seat-vip-key muted"><span aria-hidden="true"></span>Ghế VIP</p><?php endif; ?>
    </section>
    <section class="panel form-stack seat-summary" aria-labelledby="seat-summary-title">
        <h2 id="seat-summary-title">Tóm tắt đặt vé</h2>
        <dl class="summary-lines">
            <div><dt>Giá mỗi ghế</dt><dd><?= number_format((int) $showtime['gia_ve'], 0, ',', '.') ?> ₫</dd></div>
            <div><dt>Ghế đã chọn</dt><dd data-selected-seats role="status">Chưa chọn</dd></div>
        </dl>
        <?php if (!$canChoose && $rows !== []) : ?>
            <p role="status">Suất chiếu hiện đã hết ghế trống.</p>
        <?php elseif ($canChoose && $currentUser === null) : ?>
            <a class="button" href="/login">Đăng nhập để giữ ghế</a>
        <?php elseif ($canChoose) : ?>
            <p class="muted">Chọn tối đa 8 ghế. Mỗi lượt giữ ghế kéo dài tối đa 10 phút.</p>
            <button class="button">Giữ ghế và chọn combo</button>
        <?php endif; ?>
    </section>
</form>
