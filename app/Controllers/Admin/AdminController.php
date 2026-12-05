<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\UnsignedId;
use App\Models\Auth\UserRepository;
use App\Services\Auth\SessionAccess;
use App\Services\Admin\ListLocation;

abstract class AdminController extends Controller
{
    protected function id(Request $request): string
    {
        $id = $request->parameter('id');
        if (!UnsignedId::valid($id)) {
            throw new HttpException(404);
        }
        return $id;
    }

    protected function admin(string $view, array $data, int $status = 200, bool $allowHttpsImages = false): Response
    {
        $id = (new SessionAccess())->currentUserId();
        $data['adminName'] = $id === null ? null : (new UserRepository())->displayName($id);
        if (isset($data['action'], $data['back'])) {
            $data['action'] = ListLocation::carry($data['action'], $data['back']);
            $data['back'] = ListLocation::back($data['back']);
        }
        return $this->view($view, $data, $status, 'admin', $allowHttpsImages);
    }

    protected function saved(string $path, string $message, ?string $list = null): Response
    {
        Session::flash('success', $message);
        $location = $list === null ? ListLocation::back($path) : ListLocation::carry($path, $list);
        return new Response('', 303, ['Location' => $location, 'Cache-Control' => 'no-store']);
    }
}
