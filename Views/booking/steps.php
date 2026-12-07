<?php
use App\Core\View;
$labels = [1 => 'Chọn suất', 2 => 'Chọn ghế', 3 => 'Combo và giảm giá', 4 => 'Thanh toán', 5 => 'Nhận vé'];
?>
<nav class="booking-progress" aria-label="Tiến độ đặt vé">
    <ol>
        <?php foreach ($labels as $number => $label) : ?>
            <li class="<?= $number < $step ? 'progress-done' : '' ?>"<?= $number === $step ? ' aria-current="step"' : '' ?>
                <?php if (!empty($checkout) && in_array($number, [3, 4], true)) : ?> data-checkout-step="<?= $number ?>"<?php endif; ?>>
                <?php if ($number < $step) : ?><span class="sr-only">Đã hoàn thành </span><?php endif; ?>
                <span class="progress-number" aria-hidden="true"><?= $number < $step ? '✓' : $number ?></span>
                <?php if (!empty($checkout) && in_array($number, [3, 4], true)) : ?>
                    <a href="<?= $number === 3 ? '#extras' : '#payment' ?>"><?= View::escape($label) ?></a>
                <?php else : ?>
                    <span><?= View::escape($label) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
