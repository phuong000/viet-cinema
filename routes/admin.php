<?php
declare(strict_types=1);

use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExhibitionController;
use App\Controllers\Admin\MovieController;
use App\Controllers\Admin\SalesCatalogController;
use App\Controllers\Admin\SalesOperationsController;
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

$exhibition = new ExhibitionController();
$router->add('GET', '/admin/rooms', [$exhibition, 'rooms'], $admin);
$router->add('GET', '/admin/seats', [$exhibition, 'seatRooms'], $admin);
$router->add('POST', '/admin/rooms/{id}/close-sales', [$exhibition, 'closeSales'], $admin);
$router->add('GET', '/admin/rooms/new', [$exhibition, 'room'], $admin);
$router->add('POST', '/admin/rooms/new', [$exhibition, 'room'], $admin);
$router->add('GET', '/admin/rooms/{id}/edit', [$exhibition, 'room'], $admin);
$router->add('POST', '/admin/rooms/{id}/edit', [$exhibition, 'room'], $admin);
$router->add('GET', '/admin/rooms/{id}/delete', [$exhibition, 'deleteRoom'], $admin);
$router->add('POST', '/admin/rooms/{id}/delete', [$exhibition, 'deleteRoom'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats', [$exhibition, 'seats'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats/new', [$exhibition, 'seat'], $admin);
$router->add('POST', '/admin/rooms/{room}/seats/new', [$exhibition, 'seat'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats/{id}/edit', [$exhibition, 'seat'], $admin);
$router->add('POST', '/admin/rooms/{room}/seats/{id}/edit', [$exhibition, 'seat'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats/{id}/delete', [$exhibition, 'deleteSeat'], $admin);
$router->add('POST', '/admin/rooms/{room}/seats/{id}/delete', [$exhibition, 'deleteSeat'], $admin);
$router->add('GET', '/admin/showtimes', [$exhibition, 'showtimes'], $admin);
$router->add('GET', '/admin/showtimes/new', [$exhibition, 'showtime'], $admin);
$router->add('POST', '/admin/showtimes/new', [$exhibition, 'showtime'], $admin);
$router->add('GET', '/admin/showtimes/{id}/edit', [$exhibition, 'showtime'], $admin);
$router->add('POST', '/admin/showtimes/{id}/edit', [$exhibition, 'showtime'], $admin);
$router->add('GET', '/admin/showtimes/{id}/delete', [$exhibition, 'deleteShowtime'], $admin);
$router->add('POST', '/admin/showtimes/{id}/delete', [$exhibition, 'deleteShowtime'], $admin);

foreach (['combos', 'discounts'] as $resource) {
    $catalog = new SalesCatalogController($resource);
    $base = '/admin/' . $resource;
    $router->add('GET', $base, [$catalog, 'index'], $admin);
    foreach (['GET', 'POST'] as $method) {
        $router->add($method, $base . '/new', [$catalog, 'create'], $admin);
        $router->add($method, $base . '/{id}/edit', [$catalog, 'edit'], $admin);
        $router->add($method, $base . '/{id}/delete', [$catalog, 'delete'], $admin);
    }
}

$sales = new SalesOperationsController();
$router->add('GET', '/admin/bookings', [$sales, 'orders'], $admin);
$router->add('GET', '/admin/payments', [$sales, 'payments'], $admin);
$router->add('GET', '/admin/tickets', [$sales, 'tickets'], $admin);
$router->add('GET', '/admin/tickets/{code}/qr', [$sales, 'ticketQr'], $admin);
foreach (['GET', 'POST'] as $method) {
    $router->add($method, '/admin/bookings/{code}', [$sales, 'order'], $admin);
    $router->add($method, '/admin/tickets/{code}', [$sales, 'ticket'], $admin);
}
