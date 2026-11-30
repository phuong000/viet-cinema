<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        return $this->view('admin/index', ['title' => 'Khu vực quản trị'], 200, 'admin');
    }

    public function demo(): Response
    {
        return $this->view('admin/dashboard', ['title' => 'Dashboard mẫu', 'demo' => true], 200, 'admin');
    }
}
