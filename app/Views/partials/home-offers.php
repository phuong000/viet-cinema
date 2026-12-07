<?php
use App\Core\View;
use App\Helpers\VisualAssets;

$money = static fn (int $amount): string => number_format($amount, 0, ',', '.') . ' ₫';
$standalone = $standalone ?? false;
$buy = $standalone ? '/showtimes' : '#quick-booking';
$promotion = VisualAssets::campaign('promotions');
?>
<section class="home-offers" id="uu-dai" aria-labelledby="offers-title">
    <div class="container">
        <div class="section-heading"><div><p class="eyebrow">Ưu đãi hiện có</p><h2 id="offers-title">Ưu đãi &amp; bắp nước VietCinema</h2></div>
            <a class="text-link" href="<?= $standalone ? '/showtimes' : '/offers' ?>"><?= $standalone ? 'Xem lịch chiếu' : 'Tất cả ưu đãi' ?> <span aria-hidden="true">→</span></a></div>
        <?php if ($promotedCombos === [] && $discounts === []) : ?>
            <p class="panel empty-state">Chưa có combo hoặc ưu đãi đang mở bán.</p>
        <?php else : ?>
            <div class="offers-grid">
                <?php foreach ($promotedCombos as $combo) : ?>
                    <article class="offer-card">
                        <div class="offer-art"><?= View::render('partials/combo-image', ['combo' => $combo]) ?>
                            <span class="tag">Bắp nước</span></div>
                        <div class="offer-body"><h3><?= View::escape($combo['ten_combo']) ?></h3>
                            <?php if (!empty($combo['mo_ta'])) : ?><p><?= View::escape($combo['mo_ta']) ?></p><?php endif; ?>
                            <div><strong><?= $money((int) $combo['gia']) ?></strong><a class="button button-outline button-small" href="<?= $buy ?>">Chọn suất</a></div></div>
                    </article>
                <?php endforeach; ?>
                <?php foreach (($standalone ? $discounts : array_slice($discounts, 0, max(0, 3 - count($promotedCombos)))) as $offer) : ?>
                    <?php
                    $amount = $offer['loai_giam'] === 'PERCENT'
                        ? rtrim(rtrim(number_format((float) $offer['gia_tri_giam'], 2, ',', '.'), '0'), ',') . '%'
                        : $money((int) $offer['gia_tri_giam']);
                    $expires = (new DateTimeImmutable($offer['han_su_dung'], new DateTimeZone('UTC')))
                        ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
                    ?>
                    <article class="offer-card">
                        <div class="offer-art offer-discount">
                            <?php if ($promotion !== null) : ?>
                                <img class="offer-promotion-art" src="<?= View::escape($promotion['url']) ?>" alt=""
                                    width="<?= $promotion['width'] ?>" height="<?= $promotion['height'] ?>"
                                    <?php if ($promotion['srcset'] !== null) : ?>srcset="<?= View::escape($promotion['srcset']) ?>" sizes="(max-width: 767px) 100vw, 33vw"<?php endif; ?>
                                    loading="lazy" decoding="async" data-premium-image>
                            <?php endif; ?>
                            <span class="tag">Mã giảm giá</span><strong><?= $amount ?></strong>
                        </div>
                        <div class="offer-body"><h3><?= View::escape($offer['ma_code']) ?></h3>
                            <p>Nhập mã khi thanh toán vé. Hạn dùng <?= $expires->format('H:i · d/m/Y') ?>.</p>
                            <div><a class="button button-outline button-small" href="<?= $buy ?>">Chọn suất</a></div></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
