<?php

require_once __DIR__ . '/../legacy/deny-entry-point.php';

require_once __DIR__ . '/../models/Booking.php';

class BookingController
{
    private $booking;

    public function __construct()
    {
        $this->booking = new Booking();
    }

    public function create($data)
    {
        $showtimeId = $this->positiveInteger($data['showtime_id'] ?? null);
        $seatIds = $data['seat_ids'] ?? null;
        if (!is_array($seatIds) || count($seatIds) < 1 || count($seatIds) > 10) {
            throw new InvalidArgumentException("Chọn từ 1 đến 10 ghế cho mỗi đơn");
        }

        $normalizedSeats = [];
        foreach ($seatIds as $seatId) {
            $normalizedSeats[] = $this->positiveInteger($seatId);
        }
        if (count(array_unique($normalizedSeats)) !== count($normalizedSeats)) {
            throw new InvalidArgumentException("Danh sách ghế bị trùng");
        }

        $customerName = $data['customer_name'] ?? null;
        $customerEmail = $data['customer_email'] ?? null;
        if (!is_string($customerName) || !is_string($customerEmail)) {
            throw new InvalidArgumentException("Thông tin khách hàng không hợp lệ");
        }
        $customerName = trim($customerName);
        $customerEmail = trim($customerEmail);
        if ($customerName === '' || strlen($customerName) > 150) {
            throw new InvalidArgumentException("Tên khách hàng không hợp lệ");
        }
        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)
            || strlen($customerEmail) > 190) {
            throw new InvalidArgumentException("Email khách hàng không hợp lệ");
        }

        $combos = $data['combos'] ?? [];
        if (!is_array($combos)) {
            throw new InvalidArgumentException("Danh sách combo không hợp lệ");
        }
        $normalizedCombos = [];
        foreach ($combos as $combo) {
            if (!is_array($combo)) {
                throw new InvalidArgumentException("Thông tin combo không hợp lệ");
            }
            $comboId = $this->positiveInteger($combo['combo_id'] ?? null);
            $quantity = filter_var(
                $combo['quantity'] ?? null,
                FILTER_VALIDATE_INT
            );
            if ($quantity === false || $quantity < 1 || $quantity > 20) {
                throw new InvalidArgumentException("Số lượng combo phải từ 1 đến 20");
            }
            $normalizedCombos[] = [
                'combo_id' => $comboId,
                'quantity' => $quantity
            ];
        }

        $discountCode = $data['discount_code'] ?? null;
        if ($discountCode !== null) {
            if (!is_string($discountCode)
                || !preg_match('/^[A-Za-z0-9_-]{3,30}$/', $discountCode)) {
                throw new InvalidArgumentException("Mã giảm giá không hợp lệ");
            }
            $discountCode = strtoupper($discountCode);
        }

        return $this->booking->create([
            'showtime_id' => $showtimeId,
            'seat_ids' => $normalizedSeats,
            'combos' => $normalizedCombos,
            'discount_code' => $discountCode,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail
        ]);
    }

    public function mockPay($data)
    {
        $bookingCode = $data['booking_code'] ?? null;
        if (!is_string($bookingCode)) {
            throw new InvalidArgumentException("Mã đặt vé không hợp lệ");
        }
        $bookingCode = strtoupper(trim($bookingCode));
        if (!preg_match('/^[A-F0-9]{10}$/', $bookingCode)) {
            throw new InvalidArgumentException("Mã đặt vé không hợp lệ");
        }

        return $this->booking->mockPay($bookingCode);
    }

    private function positiveInteger($value)
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer <= 0) {
            throw new InvalidArgumentException("ID không hợp lệ");
        }

        return $integer;
    }
}
