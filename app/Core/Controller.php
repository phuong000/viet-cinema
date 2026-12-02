<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\Auth\SessionAccess;

abstract class Controller
{
    protected function view(string $name, array $data = [], int $status = 200, string $layout = 'main',
        bool $allowHttpsImages = false): Response
    {
        $data['currentUser'] = (new SessionAccess())->currentUser();
        return new Response(View::page($name, $data, $layout), $status, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ], $allowHttpsImages);
    }
}
