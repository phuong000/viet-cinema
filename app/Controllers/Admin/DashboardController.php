<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Admin\ManagedUser;
use App\Models\Booking\SalesOperations;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        $sales = new SalesOperations();
        return $this->view('admin/index', [
            'title' => 'Khu vực quản trị', 'stats' => (new ManagedUser())->dashboard(),
            'sales' => $sales->metrics(), 'dailyRevenue' => $sales->dailyRevenue(),
            'recent' => array_slice($sales->orders('', 1), 0, 6),
        ], 200, 'admin');
    }

    public function demo(): Response
    {
        return $this->view('admin/dashboard', ['title' => 'Dashboard mẫu', 'demo' => true], 200, 'admin');
    }
}
