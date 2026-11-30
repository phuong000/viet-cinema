<?php use App\Core\View; ?>
<section class="empty-state error-page">
    <h1>Truy cập bị từ chối</h1>
    <p><?= View::escape($reason) ?></p>
    <?php if ($currentUser === null) : ?><a class="button" href="/login">Đăng nhập</a><?php endif; ?>
    <p><a class="text-link" href="/">Về trang chủ</a></p>
</section>
