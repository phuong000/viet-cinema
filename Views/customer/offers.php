<?php use App\Core\View; ?>
<section class="page-heading"><h1>Ưu đãi và combo</h1></section>
<?= View::render('partials/home-offers', compact('promotedCombos', 'discounts') + ['standalone' => true]) ?>
