<?php
declare(strict_types=1);

namespace App\Models\Auth;

use App\Core\Model;
use PDOException;

final class UserRepository extends Model
{
    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function findById(string $id): ?User
    {
        // Explicit cast preserves the full BIGINT UNSIGNED range without a float comparison.
        if (!self::validId($id)) {
            return null;
        }
        $row = $this->query(
            'SELECT ma_nguoi_dung, vai_tro, bi_khoa FROM NGUOI_DUNG WHERE ma_nguoi_dung = CAST(? AS UNSIGNED)',
            [$id]
        )->fetch();
        return $row === false ? null : $this->user($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->query(
            'SELECT ma_nguoi_dung, vai_tro, bi_khoa FROM NGUOI_DUNG WHERE email = ?',
            [self::normalizeEmail($email)]
        )->fetch();
        return $row === false ? null : $this->user($row);
    }

    public function displayName(string $id): ?string
    {
        $name = $this->query('SELECT ho_ten FROM NGUOI_DUNG WHERE ma_nguoi_dung = CAST(? AS UNSIGNED)', [$id])->fetchColumn();
        return is_string($name) ? $name : null;
    }

    public function profile(string $id): ?array
    {
        return $this->query('SELECT ho_ten, email, so_dien_thoai, ngay_sinh FROM NGUOI_DUNG
            WHERE ma_nguoi_dung = CAST(? AS UNSIGNED) AND bi_khoa = 0', [$id])->fetch() ?: null;
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /** @internal Credential lookup for AuthService only.
     * @return array{user: User, hash: string}|null
     */
    public function credentialsByEmail(string $email): ?array
    {
        $row = $this->query(
            'SELECT ma_nguoi_dung, vai_tro, bi_khoa, mat_khau_ma_hoa FROM NGUOI_DUNG WHERE email = ?',
            [self::normalizeEmail($email)]
        )->fetch();
        $user = $row === false ? null : $this->user($row);
        return $user === null ? null : ['user' => $user, 'hash' => $row['mat_khau_ma_hoa']];
    }

    public function createCustomer(
        string $name,
        string $email,
        string $hash,
        ?string $phone,
        ?string $birthDate,
    ): void {
        try {
            $this->query(
                "INSERT INTO NGUOI_DUNG (ho_ten, email, mat_khau_ma_hoa, so_dien_thoai, ngay_sinh, vai_tro, bi_khoa)
                 VALUES (?, ?, ?, ?, ?, 'CUSTOMER', 0)",
                [$name, self::normalizeEmail($email), $hash, $phone, $birthDate]
            );
        } catch (PDOException $error) {
            // The only insertable unique value is email. MySQL generates the primary key.
            if (($error->errorInfo[0] ?? null) === '23000' && (int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new DuplicateEmail();
            }
            throw $error;
        }
    }

    /** @internal Rehash without overwriting a concurrent credential change. */
    public function replacePasswordHash(string $id, string $oldHash, string $newHash): bool
    {
        return $this->query(
            'UPDATE NGUOI_DUNG SET mat_khau_ma_hoa = ?
             WHERE ma_nguoi_dung = CAST(? AS UNSIGNED) AND mat_khau_ma_hoa = ? AND bi_khoa = 0',
            [$newHash, $id, $oldHash]
        )->rowCount() === 1;
    }

    public static function validId(string $id): bool
    {
        return preg_match('/^[1-9][0-9]{0,19}$/D', $id) === 1
            && (strlen($id) < 20 || strcmp($id, '18446744073709551615') <= 0);
    }

    private function user(array $row): ?User
    {
        $role = Role::tryFrom($row['vai_tro']);
        $locked = (string) $row['bi_khoa'];
        $id = (string) $row['ma_nguoi_dung'];
        return $role !== null && in_array($locked, ['0', '1'], true) && self::validId($id)
            ? new User($id, $role, $locked === '1')
            : null;
    }
}
