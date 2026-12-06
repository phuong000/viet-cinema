<?php
use App\Core\View;
use App\Helpers\CinemaDates;
$total = (int) $reviewSummary['total'];
$base = '/movies/' . $id;
?>
<section class="panel film-reviews detail-section" id="danh-gia">
    <div class="section-heading"><h2>Đánh giá phim</h2>
        <?php if ($reviewOrder !== null) : ?><a class="button button-outline button-small"
            href="/booking/orders/<?= View::escape($reviewOrder) ?>#viet-danh-gia">Viết đánh giá</a><?php endif; ?>
    </div>
    <?php if ($total === 0) : ?><p class="muted">Chưa có đánh giá.</p><?php else : ?>
        <div class="review-breakdown">
            <div class="review-score"><strong><?= number_format((float) $reviewSummary['average'], 1, ',', '.') ?>/5</strong>
                <p><?= number_format($total, 0, ',', '.') ?> lượt đánh giá</p></div>
            <div class="review-bars" aria-label="Phân bố số sao">
                <?php for ($stars = 5; $stars >= 1; $stars--) : ?>
                    <?php $count = (int) $reviewSummary['stars' . $stars]; ?>
                    <div><span><?= $stars ?> sao</span><meter min="0" max="<?= $total ?>" value="<?= $count ?>"
                            aria-label="<?= $stars ?> sao, <?= $count ?> lượt"></meter><span><?= $count ?></span></div>
                <?php endfor; ?>
            </div>
        </div>
        <form class="review-sort" method="get" action="<?= View::escape($base) ?>#danh-gia">
            <label>Sắp xếp đánh giá<select name="reviews">
                <?php foreach (['new' => 'Mới nhất', 'high' => 'Điểm cao nhất', 'low' => 'Điểm thấp nhất'] as $key => $label) : ?>
                    <option value="<?= $key ?>" <?= $key === $reviewSort ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></label>
            <button class="button button-outline button-small" type="submit">Áp dụng</button>
        </form>
        <?php foreach ($reviews['rows'] as $review) : ?>
            <article>
                <h3><?= View::escape($review['ho_ten']) ?> <span class="customer-rating">· <?= (int) $review['so_sao'] ?>/5</span></h3>
                <time class="muted"><?= CinemaDates::local($review['ngay_tao'])->format('d/m/Y') ?></time>
                <?php if ($review['binh_luan'] !== null) : ?><p><?= View::escape($review['binh_luan']) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?= View::render('partials/pagination', ['page' => $reviews['page'], 'pages' => $reviews['pages'], 'base' => $base,
            'filters' => ['reviews' => $reviewSort], 'fragment' => '#danh-gia']) ?>
    <?php endif; ?>
</section>
