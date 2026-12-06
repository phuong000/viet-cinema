<?php
declare(strict_types=1);

use App\Controllers\Auth\AuthController;
use App\Controllers\Auth\AccountController;
use App\Middleware\RequireAccess;

$auth = new AuthController();
foreach (['GET', 'POST'] as $method) {
    $router->add($method, '/login', [$auth, 'login']);
    $router->add($method, '/register', [$auth, 'register']);
}
$router->add('POST', '/logout', [$auth, 'logout']);


$account = new AccountController();
$login = [RequireAccess::login()];
$router->add('GET', '/account', [$account, 'profile'], $login);
$router->add('GET', '/account/reviews', [$account, 'reviews'], $login);
