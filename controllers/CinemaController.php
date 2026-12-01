<?php

require_once __DIR__ . '/../legacy/deny-entry-point.php';

require_once __DIR__ . '/../models/Cinema.php';
require_once __DIR__ . '/../models/Movie.php';

class CinemaController
{
    private $cinema;
    private $movie;

    public function __construct()
    {
        $this->cinema = new Cinema();
        $this->movie = new Movie();
    }

    public function rooms()
    {
        return $this->cinema->getRooms();
    }

    public function createRoom($data)
    {
        $name = $data['name'] ?? null;
        if (!is_string($name)) {
            throw new InvalidArgumentException("Tên phòng không hợp lệ");
        }
        $name = trim($name);
        if ($name === '' || strlen($name) > 100) {
            throw new InvalidArgumentException("Tên phòng phải có từ 1 đến 100 ký tự");
        }

        return $this->cinema->createRoom($name);
    }

    public function seats($roomId, $showtimeId = null)
    {
        $roomId = $this->positiveInteger($roomId, 'Phòng chiếu');
        if ($showtimeId !== null) {
            $showtimeId = $this->positiveInteger($showtimeId, 'Suất chiếu');
            $showtime = $this->cinema->getShowtime($showtimeId);
            if (!$showtime) {
                throw new RuntimeException("Không tìm thấy suất chiếu");
            }
            if ((int)$showtime['room_id'] !== $roomId) {
                throw new InvalidArgumentException(
                    "Phòng chiếu không khớp với suất chiếu"
                );
            }
        }

        return $this->cinema->getSeats($roomId, $showtimeId);
    }

    public function addSeat($data)
    {
        $roomId = $this->positiveInteger($data['room_id'] ?? null, 'Phòng chiếu');
        $seatNumber = $data['seat_number'] ?? null;
        if (!is_string($seatNumber)) {
            throw new InvalidArgumentException("Mã ghế không hợp lệ");
        }
        $seatNumber = trim($seatNumber);
        $seatType = $data['seat_type'] ?? 'standard';

        if ($seatNumber === '' || strlen($seatNumber) > 10) {
            throw new InvalidArgumentException("Mã ghế phải có từ 1 đến 10 ký tự");
        }
        if (!in_array($seatType, ['standard', 'vip'], true)) {
            throw new InvalidArgumentException("Loại ghế phải là standard hoặc vip");
        }

        return $this->cinema->addSeat($roomId, $seatNumber, $seatType);
    }

    public function showtimes($movieId = null, $date = null)
    {
        if ($movieId !== null) {
            $movieId = $this->positiveInteger($movieId, 'Phim');
        }
        if ($date !== null
            && (!is_string($date) || !$this->validDate($date, 'Y-m-d'))) {
            throw new InvalidArgumentException("Ngày lọc phải có định dạng YYYY-MM-DD");
        }

        return $this->cinema->getShowtimes($movieId, $date);
    }

    public function showtime($id)
    {
        $showtime = $this->cinema->getShowtime($id);
        if (!$showtime) {
            throw new RuntimeException("Không tìm thấy suất chiếu");
        }

        return $showtime;
    }

    public function createShowtime($data)
    {
        $movieId = $this->positiveInteger($data['movie_id'] ?? null, 'Phim');
        $roomId = $this->positiveInteger($data['room_id'] ?? null, 'Phòng chiếu');
        $startsAt = $data['starts_at'] ?? '';
        $endsAt = $data['ends_at'] ?? '';
        $price = $data['price'] ?? null;

        if (!$this->movie->getById($movieId)) {
            throw new InvalidArgumentException("Phim không tồn tại");
        }
        if (!$this->validDate($startsAt, 'Y-m-d H:i:s')
            || !$this->validDate($endsAt, 'Y-m-d H:i:s')
            || strtotime($endsAt) <= strtotime($startsAt)) {
            throw new InvalidArgumentException(
                "Thời gian suất chiếu phải hợp lệ và kết thúc sau khi bắt đầu"
            );
        }
        if (!is_numeric($price) || (float)$price <= 0) {
            throw new InvalidArgumentException("Giá vé phải là số dương");
        }

        return $this->cinema->createShowtime([
            'movie_id' => $movieId,
            'room_id' => $roomId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price' => $price
        ]);
    }

    public function reviews($movieId)
    {
        $movieId = $this->positiveInteger($movieId, 'Phim');
        if (!$this->movie->getById($movieId)) {
            throw new RuntimeException("Không tìm thấy phim");
        }

        return $this->cinema->getReviews($movieId);
    }

    public function createReview($data)
    {
        $movieId = $this->positiveInteger($data['movie_id'] ?? null, 'Phim');
        $reviewerName = $data['reviewer_name'] ?? null;
        if (!is_string($reviewerName)) {
            throw new InvalidArgumentException("Tên người đánh giá không hợp lệ");
        }
        $reviewerName = trim($reviewerName);
        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);

        if (!$this->movie->getById($movieId)) {
            throw new InvalidArgumentException("Phim không tồn tại");
        }
        if ($reviewerName === '' || strlen($reviewerName) > 100) {
            throw new InvalidArgumentException("Tên người đánh giá không hợp lệ");
        }
        if ($rating === false || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException("Điểm đánh giá phải từ 1 đến 5");
        }
        $comment = $data['comment'] ?? null;
        if ($comment !== null && !is_string($comment)) {
            throw new InvalidArgumentException("Nội dung đánh giá không hợp lệ");
        }
        if (strlen($comment ?? '') > 2000) {
            throw new InvalidArgumentException("Nội dung đánh giá tối đa 2000 ký tự");
        }

        return $this->cinema->createReview([
            'movie_id' => $movieId,
            'reviewer_name' => $reviewerName,
            'rating' => $rating,
            'comment' => $comment
        ]);
    }

    public function combos()
    {
        return $this->cinema->getCombos();
    }

    public function createCombo($data)
    {
        $name = $data['name'] ?? null;
        if (!is_string($name)) {
            throw new InvalidArgumentException("Tên combo không hợp lệ");
        }
        $name = trim($name);
        $price = $data['price'] ?? null;
        if ($name === '' || strlen($name) > 150) {
            throw new InvalidArgumentException("Tên combo không hợp lệ");
        }
        if (!is_numeric($price) || (float)$price <= 0) {
            throw new InvalidArgumentException("Giá combo phải là số dương");
        }
        $description = $data['description'] ?? null;
        if ($description !== null
            && (!is_string($description) || strlen($description) > 500)) {
            throw new InvalidArgumentException("Mô tả combo tối đa 500 ký tự");
        }

        return $this->cinema->createCombo([
            'name' => $name,
            'description' => $description,
            'price' => $price
        ]);
    }

    public function discounts()
    {
        return $this->cinema->getDiscounts();
    }

    public function createDiscount($data)
    {
        $code = $data['code'] ?? null;
        if (!is_string($code)) {
            throw new InvalidArgumentException("Mã giảm giá không hợp lệ");
        }
        $code = strtoupper(trim($code));
        $type = $data['discount_type'] ?? '';
        $value = $data['discount_value'] ?? null;
        $startsAt = $data['starts_at'] ?? '';
        $endsAt = $data['ends_at'] ?? '';
        $minOrder = $data['min_order'] ?? 0;
        $maxUses = $data['max_uses'] ?? null;

        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            throw new InvalidArgumentException("Mã giảm giá phải có 3-30 ký tự A-Z, 0-9, _ hoặc -");
        }
        if (!in_array($type, ['percent', 'fixed'], true)
            || !is_numeric($value) || (float)$value <= 0
            || ($type === 'percent' && (float)$value > 100)) {
            throw new InvalidArgumentException("Mức giảm giá không hợp lệ");
        }
        if (!is_numeric($minOrder) || (float)$minOrder < 0) {
            throw new InvalidArgumentException("Giá trị đơn tối thiểu không hợp lệ");
        }
        if (!$this->validDate($startsAt, 'Y-m-d H:i:s')
            || !$this->validDate($endsAt, 'Y-m-d H:i:s')
            || strtotime($endsAt) <= strtotime($startsAt)) {
            throw new InvalidArgumentException("Khoảng thời gian giảm giá không hợp lệ");
        }
        if ($maxUses !== null && $this->positiveInteger($maxUses, 'Số lượt sử dụng') < 1) {
            throw new InvalidArgumentException("Số lượt sử dụng phải là số dương");
        }

        return $this->cinema->createDiscount([
            'code' => $code,
            'discount_type' => $type,
            'discount_value' => $value,
            'min_order' => $minOrder,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'max_uses' => $maxUses
        ]);
    }

    private function positiveInteger($value, $label)
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer <= 0) {
            throw new InvalidArgumentException($label . " không hợp lệ");
        }

        return $integer;
    }

    private function validDate($value, $format)
    {
        if (!is_string($value)) {
            return false;
        }
        $date = DateTime::createFromFormat('!' . $format, $value);
        return $date && $date->format($format) === $value;
    }
}
