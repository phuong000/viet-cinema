<?php
use App\Core\Csrf;
use App\Core\View;

$register = $mode === 'register';
$fields = $register
    ? [
        ['ho_ten', 'Họ và tên', 'text', 'name', true, 150],
        ['email', 'Email', 'email', 'email', true, 254],
        ['so_dien_thoai', 'Số điện thoại (không bắt buộc)', 'tel', 'tel', false, 24],
        ['ngay_sinh', 'Ngày sinh (không bắt buộc)', 'date', 'bday', false, null],
    ]
    : [['email', 'Email', 'email', 'email', true, 254]];
?>
<section class="form-shell">
    <div class="auth-art" aria-hidden="true"></div>
    <form class="panel auth-form" method="post" action="/<?= View::escape($mode) ?>" data-auth-form>
        <div class="auth-intro">
            <h1><?= View::escape($title) ?></h1>
            <p class="muted"><?= $register ? 'Tạo tài khoản để đặt vé và lưu lịch sử xem phim.' : 'Đăng nhập để đặt vé và xem mã QR của bạn.' ?></p>
        </div>
        <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
        <?php if ($fieldErrors !== []) : ?>
            <div class="alert alert-error" role="alert">
                <?= View::escape($fieldErrors['login'] ?? 'Vui lòng kiểm tra các trường được đánh dấu.') ?>
            </div>
        <?php endif; ?>
        <?php foreach ($fields as [$name, $label, $type, $autocomplete, $required, $max]) : ?>
            <label for="<?= View::escape($name) ?>"><?= View::escape($label) ?></label>
            <input id="<?= View::escape($name) ?>" name="<?= View::escape($name) ?>"
                type="<?= View::escape($type) ?>" autocomplete="<?= View::escape($autocomplete) ?>"
                value="<?= View::escape($formValues[$name]) ?>"<?= $required ? ' required' : '' ?>
                <?= $max === null ? '' : 'maxlength="' . $max . '"' ?>
                <?php if (isset($fieldErrors[$name])) : ?> aria-invalid="true" aria-describedby="<?= $name ?>-error"<?php endif; ?>>
            <?php if (isset($fieldErrors[$name])) : ?>
                <p class="auth-field-error" id="<?= $name ?>-error"><?= View::escape($fieldErrors[$name]) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
        <label for="password">Mật khẩu</label>
        <div class="password-field">
            <input id="password" name="password" type="password" required maxlength="72"
                autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
                <?= $register ? 'minlength="8"' : '' ?>
                <?php if (isset($fieldErrors['password'])) : ?> aria-invalid="true" aria-describedby="password-error"<?php endif; ?>>
            <button class="password-toggle" type="button" data-password-toggle aria-controls="password"
                aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button>
        </div>
        <?php if (isset($fieldErrors['password'])) : ?>
            <p class="auth-field-error" id="password-error"><?= View::escape($fieldErrors['password']) ?></p>
        <?php endif; ?>
        <?php if ($register) : ?>
            <label for="password_confirmation">Xác nhận mật khẩu</label>
            <div class="password-field">
                <input id="password_confirmation" name="password_confirmation" type="password"
                    required minlength="8" maxlength="72" autocomplete="new-password"
                    <?php if (isset($fieldErrors['password_confirmation'])) : ?>
                        aria-invalid="true" aria-describedby="password_confirmation-error"
                    <?php endif; ?>>
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password_confirmation"
                    aria-pressed="false" aria-label="Hiện mật khẩu xác nhận" data-confirmation>Hiện</button>
            </div>
            <?php if (isset($fieldErrors['password_confirmation'])) : ?>
                <p class="auth-field-error" id="password_confirmation-error">
                    <?= View::escape($fieldErrors['password_confirmation']) ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
        <button class="button" type="submit"><?= View::escape($title) ?></button>
        <p><?= $register ? 'Đã có tài khoản?' : 'Chưa có tài khoản?' ?>
            <a class="text-link" href="/<?= $register ? 'login' : 'register' ?>"><?= $register ? 'Đăng nhập' : 'Đăng ký' ?></a>
        </p>
    </form>
</section>
