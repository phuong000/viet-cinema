<?php
declare(strict_types=1);

namespace App\Controllers\Booking;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\UnsignedId;
use App\Helpers\CinemaDates;
use App\Helpers\ShowtimeSchedule;
use App\Models\Exhibition\Exhibition;
use App\Models\Booking\SalesOperations;
use App\Services\Auth\SessionAccess;
use App\Services\Booking\BookingService;
use App\Services\Booking\PaymentMode;
use App\Services\Booking\PaymentSettings;
use App\Services\Booking\TicketQr;

final class BookingController extends Controller
{
    public function __construct(
        private readonly Exhibition $exhibition = new Exhibition(),
        private readonly BookingService $bookings = new BookingService(),
        private readonly SessionAccess $access = new SessionAccess(),
        private readonly SalesOperations $sales = new SalesOperations(),
        private readonly PaymentSettings $paymentSettings = new PaymentSettings(),
    ) {
    }

    public function index(Request $request): Response
    {
        $userId = $this->access->currentUserId();
        $tab = $request->input('view');
        if ($tab !== '' && !isset(Exhibition::HISTORY_TABS[$tab])) {
            return Response::error(400);
        }
        $history = $userId === null ? ['bookings' => [], 'page' => 1, 'pages' => 1, 'total' => 0, 'comboNames' => []]
            : $this->exhibition->history($userId, $tab, (int) $request->input('page', '1'));
        return $this->view('booking/index', $history + ['title' => 'Vé của tôi', 'tab' => $tab, 'tabs' => Exhibition::HISTORY_TABS]);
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
            'scheduleReturn' => ShowtimeSchedule::returnUrl($request->input('return'), (string) $showtime['ma_phim'], true)
                ?? ShowtimeSchedule::url('/showtimes', ['movie' => (string) $showtime['ma_phim'],
                    'day' => CinemaDates::local($showtime['gio_bat_dau'])->format('Y-m-d'), 'selected' => $id]),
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
        if ($this->sales->manualForOrder((string) $booking['ma_don']) !== null) {
            return new Response('', 303, ['Location' => '/booking/orders/' . $code . '/payment']);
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
            'simulation' => PaymentMode::mockEnabled(),
            'methods' => PaymentMode::manualEnabled() ? $this->paymentSettings->methods() : [],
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
        if (!PaymentMode::mockEnabled()) {
            return Response::error(403);
        }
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

    public function selectPayment(Request $request): Response
    {
        if (!PaymentMode::manualEnabled()) {
            return Response::error(403);
        }
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        $base = '/booking/orders/' . $code;
        try {
            $this->bookings->startManualPayment((string) $this->access->currentUserId(), $code,
                $request->input('method'), $request->input('tong_da_xem'));
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException|\DomainException $problem) {
            Session::flash('error', $problem->getMessage());
            return new Response('', 303, ['Location' => $base . '/checkout']);
        }
        return new Response('', 303, ['Location' => $base . '/payment']);
    }

    public function payment(Request $request): Response
    {
        $context = $this->paymentContext($request);
        if ($context === null) {
            return Response::error(404);
        }
        [$booking, $payment] = $context;
        $id = (string) $booking['ma_don'];
        $enabled = PaymentMode::manualEnabled();
        $profile = $enabled && $this->awaitingPayment($booking, $payment)
            ? $this->paymentSettings->snapshot($payment['phien_cau_hinh']) : null;
        return $this->view('booking/payment', [
            'title' => 'Thanh toán đặt vé', 'booking' => $booking, 'payment' => $payment,
            'profile' => $profile, 'enabled' => $enabled, 'fixture' => PaymentMode::manualTest(),
            'seats' => $this->exhibition->bookingDetails($id), 'combos' => $this->exhibition->comboDetails($id),
        ]);
    }

    public function notifyTransfer(Request $request): Response
    {
        if (!PaymentMode::manualEnabled()) {
            return Response::error(403);
        }
        $code = $this->code($request);
        if ($code === null) {
            return Response::error(404);
        }
        try {
            $this->bookings->reportBankTransfer((string) $this->access->currentUserId(), $code);
            Session::flash('success', 'Đã gửi yêu cầu đối soát chuyển khoản.');
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $problem) {
            Session::flash('error', $problem->getMessage());
        }
        return new Response('', 303, ['Location' => '/booking/orders/' . $code . '/payment']);
    }

    public function paymentStatus(Request $request): Response
    {
        $context = $this->paymentContext($request);
        if ($context === null) {
            return Response::error(404, ['Cache-Control' => 'private, no-store']);
        }
        [$booking, $payment] = $context;
        $confirmed = $booking['trang_thai'] === 'CONFIRMED' && $payment['trang_thai'] === 'SUCCESS';
        $json = Response::json([
            'order' => $booking['trang_thai'], 'payment' => $payment['trang_thai'],
            'awaiting_payment' => PaymentMode::manualEnabled() && $this->awaitingPayment($booking, $payment),
            'order_url' => $confirmed ? '/booking/orders/' . $booking['ma_dat_ve'] : null,
        ]);
        return new Response($json->body, $json->status, $json->headers + ['Cache-Control' => 'private, no-store']);
    }

    public function paymentQr(Request $request): Response
    {
        $context = PaymentMode::manualEnabled() ? $this->paymentContext($request) : null;
        if ($context !== null) {
            [$booking, $payment] = $context;
            if ($payment['phuong_thuc'] === PaymentMode::BANK_QR && $this->awaitingPayment($booking, $payment)) {
                $profile = $this->paymentSettings->snapshot($payment['phien_cau_hinh']);
                if ($profile !== null) {
                    return $this->paymentSettings->qr($profile);
                }
            }
        }
        return Response::error(404, ['Cache-Control' => 'private, no-store']);
    }

    private function paymentContext(Request $request): ?array
    {
        $code = $this->code($request);
        $booking = $code === null ? null : $this->exhibition->booking($code, (string) $this->access->currentUserId());
        $payment = $booking === null ? null : $this->sales->manualForOrder((string) $booking['ma_don']);
        return $payment === null ? null : [$booking, $payment];
    }

    private function awaitingPayment(array $booking, array $payment): bool
    {
        return $booking['trang_thai'] === 'HELD' && $payment['trang_thai'] === 'PENDING'
            && $booking['show_status'] === 'OPEN' && CinemaDates::local($booking['gio_bat_dau']) > new \DateTimeImmutable();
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
            'manualPayment' => $this->sales->manualForOrder((string) $booking['ma_don']),
            'review' => $review,
            'reviewEligible' => $review === null && $this->exhibition->reviewOrder(
                (string) $booking['ma_phim'], (string) $booking['ma_nguoi_dung'], $code
            ) !== null,
            'canPrint' => $this->printable($booking) && in_array('ISSUED', array_column($tickets, 'trang_thai'), true),
        ]);
    }

    public function printTickets(Request $request): Response
    {
        $code = $this->code($request);
        $booking = $code === null ? null : $this->exhibition->booking($code, (string) $this->access->currentUserId());
        if ($booking === null || !$this->printable($booking)) {
            return Response::error(404);
        }
        $tickets = array_filter($this->exhibition->tickets((string) $booking['ma_don']),
            static fn (array $ticket): bool => $ticket['trang_thai'] === 'ISSUED');
        if ($tickets === []) {
            return Response::error(404);
        }
        return $this->view('booking/print', ['title' => 'In vé điện tử', 'booking' => $booking, 'tickets' => $tickets, 'printLayout' => true]);
    }

    private function printable(array $booking): bool
    {
        return $booking['trang_thai'] === 'CONFIRMED' && !$booking['show_ended'] && $booking['show_status'] !== 'CANCELLED';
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
