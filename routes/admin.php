<?php
declare(strict_types=1);

use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExhibitionController;
use App\Controllers\Admin\MovieController;
use App\Controllers\Admin\PaymentSettingsController;
use App\Controllers\Admin\SalesCatalogController;
use App\Controllers\Admin\SalesOperationsController;
use App\Controllers\Admin\TableController;
use App\Controllers\Admin\UserController;
use App\Middleware\RequireAccess;

// The public demo remains separate from the real administration boundary.
$dashboard = new DashboardController();
$admin = [RequireAccess::admin()];
$router->add('GET', '/admin/demo', [$dashboard, 'demo']);
$router->add('GET', '/admin', [$dashboard, 'index'], $admin);
$tables = new TableController();
foreach (['movies', 'categories', 'rooms', 'seats', 'showtimes', 'combos', 'discounts', 'bookings', 'payments', 'tickets', 'users'] as $resource) {
    $router->add('GET', '/admin/' . $resource, static fn (\App\Core\Request $request) => $tables->index($request, $resource), $admin);
}

foreach (['movies' => new MovieController(), 'categories' => new CategoryController()] as $resource => $controller) {
    $base = '/admin/' . $resource;
    $router->add('GET', $base . '/new', [$controller, 'create'], $admin);
    $router->add('POST', $base, [$controller, 'create'], $admin);
    foreach (['GET', 'POST'] as $method) {
        $router->add($method, $base . '/{id}/edit', [$controller, 'edit'], $admin);
        $router->add($method, $base . '/{id}/delete', [$controller, 'delete'], $admin);
    }
}

$users = new UserController();
foreach (['GET', 'POST'] as $method) {
    $router->add($method, '/admin/users/{id}/edit', [$users, 'edit'], $admin);
}

$exhibition = new ExhibitionController();
$router->add('GET', '/admin/rooms/{id}/close-sales', [$exhibition, 'closeSales'], $admin);
$router->add('POST', '/admin/rooms/{id}/close-sales', [$exhibition, 'closeSales'], $admin);
$router->add('GET', '/admin/rooms/new', [$exhibition, 'room'], $admin);
$router->add('POST', '/admin/rooms/new', [$exhibition, 'room'], $admin);
$router->add('GET', '/admin/rooms/{id}/edit', [$exhibition, 'room'], $admin);
$router->add('POST', '/admin/rooms/{id}/edit', [$exhibition, 'room'], $admin);
$router->add('GET', '/admin/rooms/{id}/delete', [$exhibition, 'deleteRoom'], $admin);
$router->add('POST', '/admin/rooms/{id}/delete', [$exhibition, 'deleteRoom'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats', static fn (\App\Core\Request $request) => $tables->index($request, 'seats'), $admin);
$router->add('GET', '/admin/rooms/{room}/seats/new', [$exhibition, 'seat'], $admin);
$router->add('POST', '/admin/rooms/{room}/seats/new', [$exhibition, 'seat'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats/{id}/edit', [$exhibition, 'seat'], $admin);
$router->add('POST', '/admin/rooms/{room}/seats/{id}/edit', [$exhibition, 'seat'], $admin);
$router->add('GET', '/admin/rooms/{room}/seats/{id}/delete', [$exhibition, 'deleteSeat'], $admin);
$router->add('POST', '/admin/rooms/{room}/seats/{id}/delete', [$exhibition, 'deleteSeat'], $admin);
$router->add('GET', '/admin/showtimes/new', [$exhibition, 'showtime'], $admin);
$router->add('POST', '/admin/showtimes/new', [$exhibition, 'showtime'], $admin);
$router->add('GET', '/admin/showtimes/{id}/edit', [$exhibition, 'showtime'], $admin);
$router->add('POST', '/admin/showtimes/{id}/edit', [$exhibition, 'showtime'], $admin);
$router->add('GET', '/admin/showtimes/{id}/delete', [$exhibition, 'deleteShowtime'], $admin);
$router->add('POST', '/admin/showtimes/{id}/delete', [$exhibition, 'deleteShowtime'], $admin);

foreach (['combos', 'discounts'] as $resource) {
    $catalog = new SalesCatalogController($resource);
    $base = '/admin/' . $resource;
    foreach (['GET', 'POST'] as $method) {
        $router->add($method, $base . '/new', [$catalog, 'create'], $admin);
        $router->add($method, $base . '/{id}/edit', [$catalog, 'edit'], $admin);
        $router->add($method, $base . '/{id}/delete', [$catalog, 'delete'], $admin);
    }
}

$sales = new SalesOperationsController();
$paymentSettings = new PaymentSettingsController();
$router->add('GET', '/admin/payment-settings', [$paymentSettings, 'form'], $admin);
$router->add('POST', '/admin/payment-settings', [$paymentSettings, 'form'], $admin);
$router->add('GET', '/admin/payment-settings/qr', [$paymentSettings, 'qr'], $admin);
$router->add('GET', '/admin/payments/{id}', [$sales, 'payment'], $admin);
$router->add('POST', '/admin/payments/{id}/confirm', [$sales, 'confirmPayment'], $admin);
$router->add('POST', '/admin/tickets/lookup', [$sales, 'lookup'], $admin);
$router->add('GET', '/admin/tickets/{code}/qr', [$sales, 'ticketQr'], $admin);
foreach (['GET', 'POST'] as $method) {
    $router->add($method, '/admin/bookings/{code}', [$sales, 'order'], $admin);
    $router->add($method, '/admin/tickets/{code}', [$sales, 'ticket'], $admin);
}
