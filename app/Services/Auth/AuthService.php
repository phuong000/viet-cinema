<?php
declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Validator;
use App\Models\Auth\DuplicateEmail;
use App\Models\Auth\User;
use App\Models\Auth\UserRepository;
use DateTimeImmutable;
use DateTimeZone;
use PDOException;

final class AuthService
{
    // Public bcrypt test vector used only to equalize the missing-account work.
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    private const MAX_PASSWORD_BYTES = 72;

    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly LoginThrottle $throttle = new LoginThrottle(),
    ) {
    }

    public function register(array $input): array
    {
        $name = $this->field($input, 'ho_ten');
        $email = UserRepository::normalizeEmail($this->field($input, 'email'));
        $phone = $this->field($input, 'so_dien_thoai');
        $birthDate = $this->field($input, 'ngay_sinh');
        $password = $input['password'] ?? null;
        $errors = [];

        if (preg_match('/\A[^\p{C}]{1,150}\z/u', $name) !== 1) {
            $errors['ho_ten'] = 'Nhập họ và tên từ 1 đến 150 ký tự.';
        }
        if (!$this->validEmail($email)) {
            $errors['email'] = 'Nhập địa chỉ email hợp lệ, tối đa 254 ký tự ASCII.';
        }
        if (!$this->validPassword($password) || preg_match('/\A.{8,}\z/us', $password) !== 1) {
            $errors['password'] = 'Mật khẩu cần ít nhất 8 ký tự và tối đa 72 byte.';
        }
        if (!is_string($password) || ($input['password_confirmation'] ?? null) !== $password) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
        }
        if ((isset($input['so_dien_thoai']) && !is_string($input['so_dien_thoai']))
            || ($phone !== '' && preg_match('/\A\+?(?=[0-9 ().-]*[0-9])[0-9 ().-]{1,24}\z/D', $phone) !== 1)
            || strlen($phone) > 24
        ) {
            $errors['so_dien_thoai'] = 'Nhập số điện thoại hợp lệ, tối đa 24 ký tự.';
        }
        if ((isset($input['ngay_sinh']) && !is_string($input['ngay_sinh']))
            || ($birthDate !== '' && !$this->validBirthDate($birthDate))
        ) {
            $errors['ngay_sinh'] = 'Nhập ngày sinh hợp lệ và không ở tương lai.';
        }
        if ($errors !== []) {
            return $errors;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        for ($attempt = 1; ; $attempt++) {
            try {
                $this->users->createCustomer($name, $email, $hash,
                    $phone === '' ? null : $phone, $birthDate === '' ? null : $birthDate);
                return [];
            } catch (DuplicateEmail) {
                return ['email' => 'Không thể đăng ký bằng địa chỉ email này.'];
            } catch (PDOException $error) {
                // Registration is one autocommit insert. InnoDB has rolled it back on 1213.
                if ($attempt >= 3 || ($error->errorInfo[0] ?? null) !== '40001'
                    || (int) ($error->errorInfo[1] ?? 0) !== 1213
                ) {
                    throw $error;
                }
                usleep($attempt * 20000);
            }
        }
    }

    public function login(array $input, string $address): ?User
    {
        $email = UserRepository::normalizeEmail($this->field($input, 'email'));
        $password = $input['password'] ?? null;
        if (!$this->validEmail($email) || !$this->validPassword($password)) {
            return null;
        }

        return $this->throttle->authenticate($address, $email, function () use ($email, $password): ?User {
            $credentials = $this->users->credentialsByEmail($email);
            $hash = $credentials['hash'] ?? self::DUMMY_HASH;
            $correct = password_verify($password, $hash);
            $user = $credentials['user'] ?? null;
            if (!$correct || $user === null || $user->locked) {
                return null;
            }
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)
                && !$this->users->replacePasswordHash($user->id, $hash, password_hash($password, PASSWORD_DEFAULT))
            ) {
                return null;
            }
            return $user;
        });
    }

    private function field(array $input, string $name): string
    {
        return is_string($input[$name] ?? null) ? trim($input[$name]) : '';
    }

    private function validEmail(string $email): bool
    {
        return Validator::errors(['email' => $email], ['email' => ['required', 'email', 'max:254']]) === [];
    }

    private function validPassword(mixed $password): bool
    {
        return is_string($password) && $password !== '' && strlen($password) <= self::MAX_PASSWORD_BYTES
            && !str_contains($password, "\0");
    }

    private function validBirthDate(string $date): bool
    {
        return preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/D', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            && $date <= (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    }
}
