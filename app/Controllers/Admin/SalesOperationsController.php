<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Admin\DataTable;
use App\Models\Booking\SalesOperations;
use App\Models\Exhibition\Exhibition;
use App\Services\Booking\BookingService;
use App\Services\Booking\PaymentMode;
use App\Services\Auth\SessionAccess;
use App\Services\Booking\TicketQr;
use App\Services\Admin\ListLocation;

final class SalesOperationsController extends AdminController
{
    public function __construct(
        private readonly SalesOperations $sales = new SalesOperations(),
        private readonly Exhibition $exhibition = new Exhibition(),
        private readonly BookingService $bookings = new BookingService(),
    ) {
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
                    $state === 'CANCELLED' ? 'Đã hủy đơn giữ ghế.' : 'Đơn đã hết hạn.', '/admin/bookings');
            } catch (\DomainException $problem) {
                Session::flash('error', $problem->getMessage());
                return new Response('', 303, ['Location' => ListLocation::carry('/admin/bookings/' . $code, '/admin/bookings')]);
            }
        }
        $id = (string) $order['ma_don'];
        return $this->admin('admin/sales/order', [
            'title' => 'Chi tiết đơn', 'order' => $order, 'payments' => $this->exhibition->orderPayments($id),
            'seats' => $this->exhibition->bookingDetails($id), 'combos' => $this->exhibition->comboDetails($id),
            'tickets' => $this->exhibition->tickets($id),
            'action' => '/admin/bookings/' . $code, 'back' => '/admin/bookings',
        ]);
    }

    public function payment(Request $request): Response
    {
        $payment = $this->sales->payment($this->id($request));
        return $payment === null ? Response::error(404) : $this->paymentView($payment);
    }

    public function confirmPayment(Request $request): Response
    {
        if (!PaymentMode::manualEnabled()) {
            return Response::error(403);
        }
        $id = $this->id($request);
        $payment = $this->sales->payment($id);
        if ($payment === null || !isset(PaymentMode::MANUAL_METHODS[$payment['phuong_thuc']])) {
            return Response::error(404);
        }
        if ($request->input('checked_receipt') !== '1') {
            return $this->paymentView($payment, 'Hãy xác nhận đã kiểm tra khoản tiền thực nhận.');
        }
        try {
            $status = $this->bookings->confirmManualPayment((string) (new SessionAccess())->currentUserId(), $id,
                $request->input('amount_received'), $request->input('bank_reference'), $request->input('evidence'));
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException|\DomainException $error) {
            return $this->paymentView($payment, $error->getMessage());
        }
        $message = match ($status) {
            'SUCCESS' => 'Thanh toán đã được xác nhận và vé đã được phát hành.',
            'REVIEW_REQUIRED' => 'Đã ghi nhận khoản tiền cần đối soát. Giao dịch này chưa đủ điều kiện phát hành vé.',
            default => 'Giao dịch đã được xử lý.',
        };
        return $this->saved('/admin/payments/' . $id, $message, '/admin/payments');
    }

    private function paymentView(array $payment, ?string $problem = null): Response
    {
        $manual = isset(PaymentMode::MANUAL_METHODS[$payment['phuong_thuc']]);
        return $this->admin('admin/sales/payment', [
            'title' => 'Chi tiết thanh toán', 'payment' => $payment, 'manual' => $manual,
            'canConfirm' => $manual && PaymentMode::manualEnabled() && in_array($payment['trang_thai'], ['PENDING', 'FAILED'], true),
            'back' => '/admin/payments', 'problem' => $problem,
            'action' => '/admin/payments/' . $payment['ma_thanh_toan'] . '/confirm',
        ], $problem === null ? 200 : 422);
    }

    public function lookup(Request $request): Response
    {
        $token = DataTable::qrToken(trim($request->input('token')));
        $code = $token === null ? null : $this->sales->ticketCodeForQr($token);
        if ($code === null) {
            Session::flash('error', 'Không tìm thấy vé từ nội dung quét.');
        }
        return new Response('', 303, ['Location' => '/admin/tickets' . ($code === null ? '' : '/' . $code), 'Cache-Control' => 'no-store']);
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
        $data = ['title' => 'Kiểm tra vé', 'action' => '/admin/tickets/' . $code, 'back' => '/admin/tickets'];
        if ($request->method === 'POST') {
            if ($this->sales->useTicket($code)) {
                return $this->saved('/admin/tickets/' . $code, 'Đã ghi nhận sử dụng vé.', '/admin/tickets');
            }
            $ticket = $this->sales->ticket($code) ?? $ticket;
            return $this->admin('admin/sales/ticket', $data + [
                'ticket' => $ticket, 'problem' => 'Vé đã sử dụng, hết hạn hoặc không hợp lệ.',
            ], 409);
        }
        return $this->admin('admin/sales/ticket', $data + ['ticket' => $ticket, 'problem' => null]);
    }

    private function code(Request $request): ?string
    {
        $code = $request->parameter('code');
        return $code !== null && preg_match('/\A[A-F0-9]{32}\z/D', $code) === 1 ? $code : null;
    }
}
