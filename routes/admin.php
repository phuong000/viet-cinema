<?php
declare(strict_types=1);

use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\MovieController;
use App\Controllers\Admin\UserController;
use App\Middleware\RequireAccess;

// The public demo remains separate from the real administration boundary.
$dashboard = new DashboardController();
$admin = [RequireAccess::admin()];
$router->add('GET', '/admin/demo', [$dashboard, 'demo']);
$router->add('GET', '/admin', [$dashboard, 'index'], $admin);

foreach (['movies' => new MovieController(), 'categories' => new CategoryController()] as $resource => $controller) {
    $base = '/admin/' . $resource;
    $router->add('GET', $base, [$controller, 'index'], $admin);
    $router->add('GET', $base . '/new', [$controller, 'create'], $admin);
    $router->add('POST', $base, [$controller, 'create'], $admin);
    foreach (['GET', 'POST'] as $method) {
        $router->add($method, $base . '/{id}/edit', [$controller, 'edit'], $admin);
        $router->add($method, $base . '/{id}/delete', [$controller, 'delete'], $admin);
    }
}

$users = new UserController();
$router->add('GET', '/admin/users', [$users, 'index'], $admin);
foreach (['GET', 'POST'] as $method) {
    $router->add($method, '/admin/users/{id}/edit', [$users, 'edit'], $admin);
}
