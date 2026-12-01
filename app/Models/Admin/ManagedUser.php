<?php
declare(strict_types=1);

namespace App\Models\Admin;

use App\Core\Model;
use App\Models\Auth\Role;

final class ManagedUser extends Model
{
    private const FIELDS = 'ma_nguoi_dung, ho_ten, email, vai_tro, bi_khoa';

    public function page(string $search, int $requestedPage): array
    {
        $where = '';
        $values = [];
        if ($search !== '') {
            $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where = " WHERE ho_ten LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'";
            $values = [$like, $like];
        }

        $total = (int) $this->query('SELECT COUNT(*) FROM NGUOI_DUNG' . $where, $values)->fetchColumn();
        $pages = max(1, (int) ceil($total / 20));
        $page = min(max(1, $requestedPage), $pages);
        $offset = 20 * ($page - 1);
        $users = $this->query(
            'SELECT ' . self::FIELDS . " FROM NGUOI_DUNG$where ORDER BY ma_nguoi_dung DESC LIMIT 20 OFFSET $offset",
            $values
        )->fetchAll();

        return ['users' => $users, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(string $id): ?array
    {
        $user = $this->query(
            'SELECT ' . self::FIELDS . ' FROM NGUOI_DUNG WHERE ma_nguoi_dung = CAST(? AS UNSIGNED)',
            [$id]
        )->fetch();

        return $user === false ? null : $user;
    }

    public function lockActorAndTarget(string $actor, string $target): array
    {
        $rows = $this->query(
            'SELECT ma_nguoi_dung, vai_tro, bi_khoa FROM NGUOI_DUNG
             WHERE ma_nguoi_dung IN (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED))
             ORDER BY ma_nguoi_dung FOR UPDATE',
            [$actor, $target]
        )->fetchAll();

        return array_column($rows, null, 'ma_nguoi_dung');
    }

    public function updateAccess(string $id, Role $role, bool $locked): void
    {
        $this->query(
            'UPDATE NGUOI_DUNG SET vai_tro = ?, bi_khoa = ? WHERE ma_nguoi_dung = CAST(? AS UNSIGNED)',
            [$role->value, (int) $locked, $id]
        );
    }

    public function dashboard(): array
    {
        return $this->query(
            "SELECT (SELECT COUNT(*) FROM PHIM) AS movies,
                (SELECT COUNT(*) FROM PHIM WHERE trang_thai = 'PUBLISHED') AS published,
                (SELECT COUNT(*) FROM THE_LOAI) AS categories,
                (SELECT COUNT(*) FROM NGUOI_DUNG) AS users"
        )->fetch();
    }
}
