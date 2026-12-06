<?php use App\Core\View; ?>
<?php if ($combos !== []) : ?>
    <div class="order-customer">
        <h3>Combo</h3>
        <?php foreach ($combos as $combo) : ?>
            <?php $quantity = (int) $combo['so_luong']; $price = (int) $combo['gia']; ?>
            <p><?= $quantity ?> × <?= View::escape($combo['ten_combo']) ?>
                · Đơn giá <?= number_format($price, 0, ',', '.') ?> ₫
                · Thành tiền <?= number_format($quantity * $price, 0, ',', '.') ?> ₫</p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
