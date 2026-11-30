<?php
declare(strict_types=1);

use App\Controllers\Auth\AuthController;

$auth = new AuthController();
foreach (['GET', 'POST'] as $method) {
    $router->add($method, '/login', [$auth, 'login']);
    $router->add($method, '/register', [$auth, 'register']);
}
$router->add('POST', '/logout', [$auth, 'logout']);
