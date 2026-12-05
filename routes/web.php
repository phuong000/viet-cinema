<?php
declare(strict_types=1);

use App\Controllers\HomeController;
use App\Core\Response;
use App\Core\Router;

/** @var Router $router */
$home = new HomeController();
$router->add('GET', '/', [$home, 'index']);
$router->add('GET', '/offers', [$home, 'offers']);
$router->add('GET', '/booking-guide', [$home, 'guide']);
$router->add('GET', '/health', static fn (): Response => Response::json(['status' => 'ok']));

foreach (['auth', 'movies', 'booking', 'admin'] as $module) {
    require __DIR__ . '/' . $module . '.php';
}
