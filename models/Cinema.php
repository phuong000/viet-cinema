<?php

use App\Core\Database;

require_once __DIR__ . '/../legacy/deny-entry-point.php';
require_once __DIR__ . '/../bootstrap.php';

class Cinema
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::connection();
    }

    public function getRooms()
    {
        $sql = "SELECT r.*, COUNT(s.id) AS seat_count
                FROM cinema_rooms r
                LEFT JOIN seats s ON s.room_id = r.id
                GROUP BY r.id
                ORDER BY r.id";
        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll();
    }

    public function createRoom($name)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO cinema_rooms (name) VALUES (:name)"
        );

        return $stmt->execute(['name' => $name]);
    }

    public function getSeats($roomId, $showtimeId = null)
    {
        $sql = "SELECT s.id, s.room_id, s.seat_number, s.seat_type,
                    CASE WHEN b.id IS NULL THEN 0 ELSE 1 END AS is_booked
                FROM seats s
                LEFT JOIN booking_seats bs ON bs.seat_id = s.id
                    AND bs.showtime_id = :showtime_id
                LEFT JOIN bookings b ON b.id = bs.booking_id
                    AND (b.status = 'paid'
                         OR (b.status = 'pending' AND b.expires_at > NOW()))
                WHERE s.room_id = :room_id
                ORDER BY s.seat_number";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'showtime_id' => $showtimeId,
            'room_id' => $roomId
        ]);

        return $stmt->fetchAll();
    }

    public function addSeat($roomId, $seatNumber, $seatType)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO seats (room_id, seat_number, seat_type)
             VALUES (:room_id, :seat_number, :seat_type)"
        );

        return $stmt->execute([
            'room_id' => $roomId,
            'seat_number' => $seatNumber,
            'seat_type' => $seatType
        ]);
    }

    public function getShowtimes($movieId = null, $date = null)
    {
        $sql = "SELECT st.*, m.title AS movie_title, r.name AS room_name,
                    (SELECT COUNT(*) FROM seats s
                     WHERE s.room_id = st.room_id) AS seat_count,
                    (SELECT COUNT(*) FROM booking_seats bs
                     INNER JOIN bookings b ON b.id = bs.booking_id
                     WHERE bs.showtime_id = st.id
                       AND (b.status = 'paid'
                            OR (b.status = 'pending' AND b.expires_at > NOW()))
                    ) AS booked_seat_count
                FROM showtimes st
                INNER JOIN movies m ON m.id = st.movie_id
                INNER JOIN cinema_rooms r ON r.id = st.room_id
                WHERE st.status = 'scheduled' AND st.starts_at >= NOW()
                    AND (:movie_id IS NULL OR st.movie_id = :movie_filter)
                    AND (:show_date IS NULL OR DATE(st.starts_at) = :date_filter)
                ORDER BY st.starts_at";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'movie_id' => $movieId,
            'movie_filter' => $movieId,
            'show_date' => $date,
            'date_filter' => $date
        ]);

        return $stmt->fetchAll();
    }

    public function getShowtime($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT st.*, m.title AS movie_title, r.name AS room_name
             FROM showtimes st
             INNER JOIN movies m ON m.id = st.movie_id
             INNER JOIN cinema_rooms r ON r.id = st.room_id
             WHERE st.id = :id"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    public function createShowtime($data)
    {
        $this->conn->beginTransaction();
        try {
            $room = $this->conn->prepare(
                "SELECT id FROM cinema_rooms WHERE id = :id FOR UPDATE"
            );
            $room->execute(['id' => $data['room_id']]);
            if (!$room->fetch()) {
                throw new InvalidArgumentException("Phòng chiếu không tồn tại");
            }

            $future = $this->conn->prepare(
                "SELECT :starts_at > NOW()"
            );
            $future->execute(['starts_at' => $data['starts_at']]);
            if (!$future->fetchColumn()) {
                throw new InvalidArgumentException(
                    "Suất chiếu phải bắt đầu trong tương lai"
                );
            }

            $overlap = $this->conn->prepare(
                "SELECT id FROM showtimes
                 WHERE room_id = :room_id AND status = 'scheduled'
                   AND starts_at < :ends_at AND ends_at > :starts_at
                 LIMIT 1"
            );
            $overlap->execute([
                'room_id' => $data['room_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at']
            ]);
            if ($overlap->fetch()) {
                throw new DomainException("Phòng chiếu đã có suất chiếu trùng giờ");
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO showtimes
                    (movie_id, room_id, starts_at, ends_at, price)
                 VALUES
                    (:movie_id, :room_id, :starts_at, :ends_at, :price)"
            );
            $stmt->execute([
                'movie_id' => $data['movie_id'],
                'room_id' => $data['room_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'price' => $data['price']
            ]);
            $this->conn->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function getReviews($movieId)
    {
        $stmt = $this->conn->prepare(
            "SELECT id, movie_id, reviewer_name, rating, comment, created_at
             FROM reviews WHERE movie_id = :movie_id
             ORDER BY created_at DESC"
        );
        $stmt->execute(['movie_id' => $movieId]);

        return $stmt->fetchAll();
    }

    public function createReview($data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO reviews (movie_id, reviewer_name, rating, comment)
             VALUES (:movie_id, :reviewer_name, :rating, :comment)"
        );

        return $stmt->execute([
            'movie_id' => $data['movie_id'],
            'reviewer_name' => $data['reviewer_name'],
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null
        ]);
    }

    public function getCombos()
    {
        return $this->conn->query(
            "SELECT id, name, description, price
             FROM combos WHERE is_active = 1 ORDER BY id"
        )->fetchAll();
    }

    public function createCombo($data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO combos (name, description, price)
             VALUES (:name, :description, :price)"
        );

        return $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price']
        ]);
    }

    public function getDiscounts()
    {
        return $this->conn->query(
            "SELECT code, discount_type, discount_value, min_order,
                    starts_at, ends_at
             FROM discounts
             WHERE is_active = 1 AND starts_at <= NOW() AND ends_at >= NOW()
             ORDER BY ends_at"
        )->fetchAll();
    }

    public function createDiscount($data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO discounts
                (code, discount_type, discount_value, min_order,
                 starts_at, ends_at, max_uses)
             VALUES
                (:code, :discount_type, :discount_value, :min_order,
                 :starts_at, :ends_at, :max_uses)"
        );

        return $stmt->execute([
            'code' => strtoupper($data['code']),
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order' => $data['min_order'] ?? 0,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'max_uses' => $data['max_uses'] ?? null
        ]);
    }
}
