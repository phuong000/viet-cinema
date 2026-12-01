<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Admin\ManagedUser;
use App\Models\Auth\Role;
use App\Services\Auth\SessionAccess;

final class UserController extends AdminController
{
    public function __construct(
        private readonly ManagedUser $users = new ManagedUser(),
        private readonly SessionAccess $access = new SessionAccess(),
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim($request->input('q'));
        if (preg_match('/\A.{0,100}\z/us', $search) !== 1) {
            return Response::error(400);
        }

        return $this->admin('admin/users/index', $this->users->page($search, (int) $request->input('page', '1')) + [
            'title' => 'Quản lý người dùng', 'search' => $search, 'actor' => $this->access->currentUserId(),
        ]);
    }

    public function edit(Request $request): Response
    {
        $id = $this->id($request);
        $actor = $this->access->currentUserId();
        if ($actor === null || $actor === $id) {
            return Response::error(403);
        }
        $user = $this->users->find($id);
        if ($user === null) {
            return Response::error(404);
        }
        $data = ['title' => 'Sửa quyền và trạng thái', 'account' => $user, 'action' => '/admin/users/' . $id . '/edit'];
        if ($request->method !== 'POST') {
            return $this->admin('admin/users/form', $data);
        }

        $input = $request->all();
        $role = is_string($input['vai_tro'] ?? null) ? Role::tryFrom($input['vai_tro']) : null;
        $locked = $input['bi_khoa'] ?? null;
        if ($role === null || !in_array($locked, ['0', '1'], true)) {
            return $this->admin('admin/users/form', $data + ['problem' => 'Vai trò hoặc trạng thái không hợp lệ.'], 422);
        }

        $pdo = Database::connection();
        $users = new ManagedUser($pdo);
        $pdo->beginTransaction();
        try {
            $rows = $users->lockActorAndTarget($actor, $id);
            if (($rows[$actor]['vai_tro'] ?? null) !== Role::Admin->value || (int) $rows[$actor]['bi_khoa'] !== 0) {
                $pdo->rollBack();
                return Response::error(403);
            }
            if (!isset($rows[$id])) {
                $pdo->rollBack();
                return Response::error(404);
            }
            $users->updateAccess($id, $role, $locked === '1');
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }

        return $this->saved('/admin/users', 'Đã cập nhật quyền và trạng thái tài khoản.');
    }
}
