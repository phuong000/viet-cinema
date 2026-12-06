<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Booking\SalesOperations;
use App\Models\Admin\TableCatalog;

final class DashboardController extends AdminController
{
    public function index(Request $request): Response
    {
        $sales = new SalesOperations();
        $days = (int) $request->input('days', '7');
        $days = in_array($days, [7, 14, 30], true) ? $days : 7;
        $search = trim($request->input('q'));
        $status = $request->input('status');
        if (preg_match('/\A.{0,100}\z/us', $search) !== 1
            || ($status !== '' && !in_array($status, SalesOperations::ORDER_STATUSES, true))) {
            return Response::error(400);
        }
        return $this->admin('admin/index', [
            'title' => 'Tổng quan hệ thống', 'sales' => $sales->metrics(), 'dailyRevenue' => $sales->dailyRevenue($days),
            'topMovies' => $sales->topMovies($days), 'days' => $days, 'search' => $search, 'status' => $status,
            'recent' => array_slice($sales->orders($search, 1, $status), 0, 6),
            'alerts' => (new TableCatalog())->alerts(),
        ]);
    }

    public function demo(): Response
    {
        return $this->view('admin/dashboard', ['title' => 'Dashboard mẫu', 'demo' => true], 200, 'admin');
    }
}
