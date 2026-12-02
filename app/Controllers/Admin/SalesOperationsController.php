<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Booking\SalesOperations;
use App\Models\Exhibition\Exhibition;
use App\Services\Booking\BookingService;
use App\Services\Booking\TicketQr;

final class SalesOperationsController extends AdminController
{
    private const TITLES = ['bookings' => 'Đơn đặt vé', 'payments' => 'Thanh toán', 'tickets' => 'Kiểm tra vé'];

    public function __construct(
        private readonly SalesOperations $sales = new SalesOperations(),
        private readonly Exhibition $exhibition = new Exhibition(),
        private readonly BookingService $bookings = new BookingService(),
    ) {
    }

    public function orders(Request $request): Response
    {
        return $this->listing($request, 'bookings', $this->sales->orders(...));
    }

    public function payments(Request $request): Response
    {
        return $this->listing($request, 'payments', $this->sales->payments(...));
    }

    public function tickets(Request $request): Response
    {
        return $this->listing($request, 'tickets', $this->sales->tickets(...));
    }

    public function order(Request $request): Response
    {
        $code = $this->code($request);
        $order = $code === null ? null : $this->sales->order($code);
        if ($order === null) {
            return Response::error(404);
        }
        if ($request->method === 'POST') {
            try {
                $state = $this->bookings->cancel((string) $order['ma_nguoi_dung'], $code, allowLockedOwner: true);
                return $this->saved('/admin/bookings/' . $code,
                    $state === 'CANCELLED' ? 'Đã hủy đơn giữ ghế.' : 'Đơn đã hết hạn.');
            } catch (\DomainException $problem) {
                Session::flash('error', $problem->getMessage());
                return new Response('', 303, ['Location' => '/admin/bookings/' . $code]);
            }
        }
        $id = (string) $order['ma_don'];
        return $this->admin('admin/sales/order', [
            'title' => 'Chi tiết đơn', 'order' => $order, 'payments' => $this->exhibition->orderPayments($id),
            'seats' => $this->exhibition->bookingDetails($id), 'combos' => $this->exhibition->comboDetails($id),
            'tickets' => $this->exhibition->tickets($id),
        ]);
    }

    public function ticketQr(Request $request): Response
    {
        $code = $this->code($request);
        $token = $code === null ? null : $this->sales->ticketQrToken($code);
        return $token === null ? Response::error(404) : TicketQr::response($token);
    }

    public function ticket(Request $request): Response
    {
        $code = $this->code($request);
        $ticket = $code === null ? null : $this->sales->ticket($code);
        if ($ticket === null) {
            return Response::error(404);
        }
        if ($request->method === 'POST') {
            if ($this->sales->useTicket($code)) {
                return $this->saved('/admin/tickets/' . $code, 'Đã ghi nhận sử dụng vé.');
            }
            $ticket = $this->sales->ticket($code) ?? $ticket;
            return $this->admin('admin/sales/ticket', [
                'title' => 'Kiểm tra vé', 'ticket' => $ticket, 'problem' => 'Vé đã sử dụng, hết hạn hoặc không hợp lệ.',
            ], 409);
        }
        return $this->admin('admin/sales/ticket', ['title' => 'Kiểm tra vé', 'ticket' => $ticket, 'problem' => null]);
    }

    private function listing(Request $request, string $resource, callable $fetch): Response
    {
        $search = trim($request->input('q'));
        if (preg_match('/\A.{0,100}\z/us', $search) !== 1) {
            return Response::error(400);
        }
        $page = max(1, min(100000, (int) $request->input('page', '1')));
        $rows = $fetch($search, $page);
        return $this->admin('admin/sales/activity', [
            'title' => self::TITLES[$resource], 'resource' => $resource,
            'rows' => array_slice($rows, 0, 25), 'search' => $search, 'page' => $page, 'hasNext' => count($rows) > 25,
        ]);
    }

    private function code(Request $request): ?string
    {
        $code = $request->parameter('code');
        return $code !== null && preg_match('/\A[A-F0-9]{32}\z/D', $code) === 1 ? $code : null;
    }
}
