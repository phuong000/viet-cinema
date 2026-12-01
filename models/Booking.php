<?php

use App\Core\Database;

require_once __DIR__ . '/../legacy/deny-entry-point.php';
require_once __DIR__ . '/../bootstrap.php';

class Booking
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::connection();
    }

    public function create($data)
    {
        $this->conn->beginTransaction();

        try {
            $stmt = $this->conn->prepare(
                "SELECT id, room_id, price, starts_at
                 FROM showtimes
                WHERE id = :id AND status = 'scheduled'
                  AND starts_at > NOW()
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $data['showtime_id']]);
            $showtime = $stmt->fetch();
            if (!$showtime) {
                throw new DomainException("Suất chiếu không còn khả dụng");
            }

            $releaseDiscounts = $this->conn->prepare(
                "UPDATE discounts d
                 INNER JOIN (
                    SELECT discount_id, COUNT(*) AS expired_count
                    FROM bookings
                    WHERE status = 'pending' AND expires_at <= NOW()
                      AND discount_id IS NOT NULL
                    GROUP BY discount_id
                 ) expired ON expired.discount_id = d.id
                 SET d.used_count = GREATEST(0, d.used_count - expired.expired_count)"
            );
            $releaseDiscounts->execute();
            $expire = $this->conn->prepare(
                "UPDATE bookings SET status = 'expired'
                 WHERE status = 'pending' AND expires_at <= NOW()"
            );
            $expire->execute();
            $removeExpiredSeats = $this->conn->prepare(
                "DELETE bs FROM booking_seats bs
                 INNER JOIN bookings b ON b.id = bs.booking_id
                 WHERE b.status = 'expired'"
            );
            $removeExpiredSeats->execute();

            $seatIds = $data['seat_ids'];
            $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
            $seatQuery = $this->conn->prepare(
                "SELECT id FROM seats
                 WHERE room_id = ? AND id IN ($placeholders)"
            );
            $seatQuery->execute(array_merge([$showtime['room_id']], $seatIds));
            if (count($seatQuery->fetchAll()) !== count($seatIds)) {
                throw new InvalidArgumentException(
                    "Một hoặc nhiều ghế không thuộc phòng của suất chiếu"
                );
            }

            $occupiedQuery = $this->conn->prepare(
                "SELECT seat_id FROM booking_seats
                 WHERE showtime_id = ?
                   AND seat_id IN ($placeholders)"
            );
            $occupiedQuery->execute(array_merge(
                [$showtime['id']],
                $seatIds
            ));
            if ($occupiedQuery->fetch()) {
                throw new DomainException("Một hoặc nhiều ghế vừa được đặt");
            }

            $subtotal = (float)$showtime['price'] * count($seatIds);
            $comboRows = [];
            foreach ($data['combos'] as $combo) {
                $comboQuery = $this->conn->prepare(
                    "SELECT id, price FROM combos
                     WHERE id = :id AND is_active = 1 FOR UPDATE"
                );
                $comboQuery->execute(['id' => $combo['combo_id']]);
                $comboInfo = $comboQuery->fetch();
                if (!$comboInfo) {
                    throw new InvalidArgumentException("Combo không tồn tại hoặc đã ngừng bán");
                }

                $comboRows[] = [
                    'combo_id' => $comboInfo['id'],
                    'quantity' => $combo['quantity'],
                    'unit_price' => $comboInfo['price']
                ];
                $subtotal += (float)$comboInfo['price'] * $combo['quantity'];
            }

            $discount = 0;
            $discountId = null;
            if ($data['discount_code'] !== null) {
                $discountQuery = $this->conn->prepare(
                    "SELECT * FROM discounts
                     WHERE code = :code AND is_active = 1
                       AND starts_at <= NOW() AND ends_at >= NOW()
                       AND (max_uses IS NULL OR used_count < max_uses)
                     FOR UPDATE"
                );
                $discountQuery->execute(['code' => $data['discount_code']]);
                $discountInfo = $discountQuery->fetch();
                if (!$discountInfo) {
                    throw new InvalidArgumentException("Mã giảm giá không hợp lệ hoặc đã hết hạn");
                }
                if ($subtotal < (float)$discountInfo['min_order']) {
                    throw new InvalidArgumentException("Đơn hàng chưa đạt giá trị tối thiểu");
                }

                $discount = $discountInfo['discount_type'] === 'percent'
                    ? round($subtotal * (float)$discountInfo['discount_value'] / 100, 2)
                    : (float)$discountInfo['discount_value'];
                $discount = min($subtotal, $discount);
                $discountId = $discountInfo['id'];
            }

            $total = max(0, round($subtotal - $discount, 2));
            $bookingCode = strtoupper(bin2hex(random_bytes(5)));
            $insertBooking = $this->conn->prepare(
                "INSERT INTO bookings
                    (booking_code, showtime_id, customer_name, customer_email,
                     subtotal, discount_amount, total, status, discount_id, expires_at)
                 VALUES
                    (:booking_code, :showtime_id, :customer_name, :customer_email,
                     :subtotal, :discount_amount, :total, 'pending', :discount_id,
                     DATE_ADD(NOW(), INTERVAL 15 MINUTE))"
            );
            $insertBooking->execute([
                'booking_code' => $bookingCode,
                'showtime_id' => $showtime['id'],
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total' => $total,
                'discount_id' => $discountId
            ]);
            $bookingId = $this->conn->lastInsertId();

            $insertSeat = $this->conn->prepare(
                "INSERT INTO booking_seats (booking_id, showtime_id, seat_id, price)
                 VALUES (:booking_id, :showtime_id, :seat_id, :price)"
            );
            foreach ($seatIds as $seatId) {
                $insertSeat->execute([
                    'booking_id' => $bookingId,
                    'showtime_id' => $showtime['id'],
                    'seat_id' => $seatId,
                    'price' => $showtime['price']
                ]);
            }

            $insertCombo = $this->conn->prepare(
                "INSERT INTO booking_combos
                    (booking_id, combo_id, quantity, unit_price)
                 VALUES (:booking_id, :combo_id, :quantity, :unit_price)"
            );
            foreach ($comboRows as $combo) {
                $insertCombo->execute([
                    'booking_id' => $bookingId,
                    'combo_id' => $combo['combo_id'],
                    'quantity' => $combo['quantity'],
                    'unit_price' => $combo['unit_price']
                ]);
            }

            if ($data['discount_code'] !== null) {
                $updateDiscount = $this->conn->prepare(
                    "UPDATE discounts SET used_count = used_count + 1
                     WHERE id = :id"
                );
                $updateDiscount->execute(['id' => $discountInfo['id']]);
            }

            $expiryQuery = $this->conn->prepare(
                "SELECT DATE_FORMAT(expires_at, '%Y-%m-%d %H:%i:%s')
                 FROM bookings WHERE id = :id"
            );
            $expiryQuery->execute(['id' => $bookingId]);
            $expiresAt = $expiryQuery->fetchColumn();
            $this->conn->commit();

            return [
                'booking_code' => $bookingCode,
                'status' => 'pending',
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'discount_amount' => number_format($discount, 2, '.', ''),
                'total' => number_format($total, 2, '.', ''),
                'expires_at' => $expiresAt,
                'qr_payload' => 'VIETCINEMA|MOCKPAY|' . $bookingCode . '|' .
                    number_format($total, 2, '.', '')
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function mockPay($bookingCode)
    {
        $stmt = $this->conn->prepare(
            "UPDATE bookings
             SET status = 'paid', paid_at = NOW()
             WHERE booking_code = :booking_code
               AND status = 'pending' AND expires_at > NOW()"
        );
        $stmt->execute(['booking_code' => $bookingCode]);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException(
                "Đơn không tồn tại, đã hết hạn hoặc không còn chờ thanh toán"
            );
        }

        return [
            'booking_code' => $bookingCode,
            'status' => 'paid',
            'payment_mode' => 'mock'
        ];
    }
}
