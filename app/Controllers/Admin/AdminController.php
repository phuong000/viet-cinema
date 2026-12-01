<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\UnsignedId;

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

    protected function admin(string $view, array $data, int $status = 200): Response
    {
        return $this->view($view, $data, $status, 'admin');
    }

    protected function saved(string $path, string $message): Response
    {
        Session::flash('success', $message);
        return new Response('', 303, ['Location' => $path, 'Cache-Control' => 'no-store']);
    }
}
