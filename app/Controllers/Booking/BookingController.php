<?php
declare(strict_types=1);

namespace App\Controllers\Booking;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\UnsignedId;
use App\Models\Exhibition\Exhibition;
use App\Services\Auth\SessionAccess;
use App\Services\Booking\BookingService;
use App\Services\Booking\TicketQr;

final class BookingController extends Controller
{
    public function __construct(
        private readonly Exhibition $exhibition = new Exhibition(),
        private readonly BookingService $bookings = new BookingService(),
        private readonly SessionAccess $access = new SessionAccess(),
    ) {
    }

    public function index(): Response
    {
        $userId = $this->access->currentUserId();
        return $this->view('booking/index', [
            'title' => 'Đặt vé', 'bookings' => $userId === null ? [] : $this->exhibition->history($userId),
        ]);
    }

    public function seats(Request $request): Response
    {
        $id = $request->parameter('id');
        if (!UnsignedId::valid($id)) {
            return Response::error(404);
        }
        $showtime = getenv('DB_DSN') ? $this->exhibition->showtime($id, public: true) : null;
        if ($showtime === null || $showtime['trang_thai'] !== 'OPEN'
            || (new \DateTimeImmutable((string) $showtime['gio_bat_dau'], new \DateTimeZone('UTC')))
                <= new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) {
            return Response::error(404);
        }
        return $this->view('booking/seats', [
            'title' => 'Chọn ghế', 'showtime' => $showtime,
            'seats' => $this->exhibition->seatsForShowtime($id),
            'requestCode' => strtoupper(bin2hex(random_bytes(16))),
        ]);
    }

    public function hold(Request $request): Response
    {
        $input = $request->all();
        $showtimeId = $input['ma_suat'] ?? null;
        if (!UnsignedId::valid($showtimeId)) {
            return Response::error(400);
        }
        $seatIds = $input['ghe'] ?? null;
        if (!is_array($seatIds)) {
            $seatIds = [];
        }
        try {
            $code = $this->bookings->createHold(
                (string) $this->access->currentUserId(),
                $showtimeId,
                $seatIds,
                is_string($input['ma_dat_ve'] ?? null) ? $input['ma_dat_ve'] : ''
            );
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException|\DomainException $problem) {
            Session::flash('error', $problem->getMessage());
            return new Response('', 303, ['Location' => '/showtimes/' . rawurlencode($showtimeId) . '/seats']);
        }
        return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code) . '/checkout']);
    }

    public function checkout(Request $request): Response
    {
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        $userId = (string) $this->access->currentUserId();
        $booking = $this->exhibition->booking($code, $userId);
        if ($booking === null) {
            return Response::error(404);
        }
        if ($booking['trang_thai'] !== 'HELD') {
            return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code)]);
        }
        return $this->checkoutView($booking);
    }

    private function checkoutView(array $booking, ?array $submitted = null, ?string $problem = null): Response
    {
        $id = (string) $booking['ma_don'];
        $coupon = $this->exhibition->couponForBooking($id);
        $payment = $this->exhibition->latestPayment($id);
        $contact = $submitted ?? [
            'nguoi_dat_ho_ten' => $booking['nguoi_dat_ho_ten'] ?? $booking['account_name'],
            'nguoi_dat_email' => $booking['nguoi_dat_email'] ?? $booking['account_email'],
            'nguoi_dat_so_dien_thoai' => $booking['nguoi_dat_so_dien_thoai'] ?? $booking['account_phone'],
            'nguoi_dat_ghi_chu' => $booking['nguoi_dat_ghi_chu'],
        ];
        return $this->view('booking/checkout', [
            'title' => 'Hoàn tất đặt vé', 'booking' => $booking, 'seats' => $this->exhibition->bookingDetails($id),
            'combos' => $this->exhibition->combos(), 'comboDetails' => $this->exhibition->comboDetails($id),
            'couponCode' => $coupon['ma_code'] ?? '', 'contact' => $contact, 'submitted' => $submitted,
            'problem' => $problem, 'hasContact' => $booking['nguoi_dat_ho_ten'] !== null,
            'paymentId' => (string) ($payment['ma_thanh_toan'] ?? '0'),
        ], $problem === null ? 200 : 422, allowHttpsImages: true);
    }

    public function updateCheckout(Request $request): Response
    {
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        $input = $request->all();
        $combos = $input['combos'] ?? [];
        if (!is_array($combos)) {
            return Response::error(400);
        }
        $combos = array_filter($combos, static fn ($quantity): bool => $quantity !== '0' && $quantity !== '');
        $userId = (string) $this->access->currentUserId();
        try {
            $active = $this->bookings->updateHold(
                $userId,
                $code,
                $combos,
                is_string($input['ma_code'] ?? null) ? $input['ma_code'] : '',
                $input,
            );
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException|\DomainException $problem) {
            $booking = $this->exhibition->booking($code, $userId);
            if ($booking === null) {
                return Response::error(404);
            }
            if ($booking['trang_thai'] === 'HELD') {
                return $this->checkoutView($booking, $input, $problem->getMessage());
            }
            $active = false;
        }
        if (!$active) {
            Session::flash('error', 'Giữ ghế đã hết hạn hoặc đơn không còn ở trạng thái chờ thanh toán.');
            return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code)]);
        }
        Session::flash('success', 'Đã lưu thông tin người đặt, combo và mã giảm giá.');
        return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code) . '/checkout']);
    }

    public function pay(Request $request): Response
    {
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        try {
            $result = $this->bookings->pay(
                (string) $this->access->currentUserId(),
                $code,
                $request->input('ket_qua'),
                $request->input('lan_thu_truoc'),
                $request->input('tong_da_xem')
            );
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException|\DomainException $problem) {
            Session::flash('error', $problem->getMessage());
            return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code) . '/checkout']);
        }
        Session::flash($result === 'CONFIRMED' ? 'success' : 'error', match ($result) {
            'CONFIRMED' => 'Thanh toán mô phỏng thành công; vé đã được phát hành.',
            'FAILED' => 'Thanh toán mô phỏng thất bại. Đơn giữ ghế vẫn có thể thử lại trước hạn.',
            'EXPIRED' => 'Giữ ghế đã hết hạn. Vui lòng chọn lại suất và ghế.',
            default => 'Đơn không còn khả dụng để thanh toán.',
        });
        return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code)]);
    }

    public function cancel(Request $request): Response
    {
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        try {
            $result = $this->bookings->cancel((string) $this->access->currentUserId(), $code);
            Session::flash('success', $result === 'CANCELLED' ? 'Đã hủy đơn và nhả ghế.' : 'Đơn đã hết hạn.');
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $problem) {
            Session::flash('error', $problem->getMessage());
        }
        return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code)]);
    }

    public function review(Request $request): Response
    {
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        try {
            $this->bookings->review((string) $this->access->currentUserId(), $code, $request->all());
            Session::flash('success', 'Đánh giá của bạn đã được lưu.');
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException|\DomainException $problem) {
            Session::flash('error', $problem->getMessage());
        }
        return new Response('', 303, ['Location' => '/booking/orders/' . rawurlencode($code)]);
    }

    public function order(Request $request): Response
    {
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        $booking = $this->exhibition->booking($code, (string) $this->access->currentUserId());
        if ($booking === null) {
            return Response::error(404);
        }
        $tickets = $this->exhibition->tickets((string) $booking['ma_don']);
        $review = $booking['ma_danh_gia'] === null ? null : $this->exhibition->review((string) $booking['ma_danh_gia']);
        return $this->view('booking/order', [
            'title' => 'Đơn đặt vé', 'booking' => $booking,
            'seats' => $this->exhibition->bookingDetails((string) $booking['ma_don']),
            'combos' => $this->exhibition->comboDetails((string) $booking['ma_don']),
            'tickets' => $tickets,
            'payments' => $this->exhibition->orderPayments((string) $booking['ma_don']),
            'review' => $review,
            'reviewEligible' => $booking['trang_thai'] === 'CONFIRMED'
                && strcmp((string) $booking['gio_ket_thuc'], gmdate('Y-m-d H:i:s') . '.999999') <= 0
                && array_intersect(array_column($tickets, 'trang_thai'), ['ISSUED', 'USED']) !== [],
        ]);
    }

    public function qr(Request $request): Response
    {
        $code = $this->code($request);
        $ticketCode = $request->parameter('ticket');
        if ($code === null || !is_string($ticketCode) || preg_match('/\A[A-F0-9]{32}\z/D', $ticketCode) !== 1) {
            return Response::error(404);
        }
        $ticket = $this->exhibition->ownedTicket($code, $ticketCode, (string) $this->access->currentUserId());
        if ($ticket === null) {
            return Response::error(404);
        }
        return TicketQr::response($ticket['ma_qr']);
    }

    private function code(Request $request): ?string
    {
        $code = $request->parameter('code');
        return is_string($code) && preg_match('/\A[A-F0-9]{32}\z/D', $code) === 1 ? $code : null;
    }
}
