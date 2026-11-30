<?php
declare(strict_types=1);

use App\Controllers\Admin\DashboardController;
use App\Middleware\RequireAccess;

// PHUONG: public demo is distinct from the real administration boundary.
$dashboard = new DashboardController();
$router->add('GET', '/admin/demo', [$dashboard, 'demo']);
$router->add('GET', '/admin', [$dashboard, 'index'], [RequireAccess::admin()]);
