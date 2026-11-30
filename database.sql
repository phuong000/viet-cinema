
CREATE DATABASE viet_cinema
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE viet_cinema;

-- Bảng thể loại phim
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng phim
CREATE TABLE movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    director VARCHAR(150),
    duration INT NOT NULL,
    release_date DATE,
    poster VARCHAR(255),
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_movie_category
    FOREIGN KEY (category_id)
    REFERENCES categories(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
);

-- Dữ liệu mẫu thể loại
INSERT INTO categories (name, description) VALUES
('Hành động', 'Phim hành động'),
('Kinh dị', 'Phim kinh dị'),
('Tình cảm', 'Phim tình cảm'),
('Hoạt hình', 'Phim hoạt hình');

-- Dữ liệu mẫu phim
INSERT INTO movies
(title, description, director, duration, release_date, poster, category_id)
VALUES
('Avengers: Endgame', 'Biệt đội siêu anh hùng', 'Anthony Russo', 181, '2019-04-26', '', 1),
('Conjuring', 'Bộ phim kinh dị nổi tiếng', 'James Wan', 112, '2013-07-19', '', 2);

-- Phòng chiếu và ghế
CREATE TABLE cinema_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    seat_type ENUM('standard', 'vip') NOT NULL DEFAULT 'standard',
    UNIQUE KEY uq_room_seat (room_id, seat_number),
    CONSTRAINT fk_seat_room FOREIGN KEY (room_id)
        REFERENCES cinema_rooms(id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

-- Suất chiếu
CREATE TABLE showtimes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    room_id INT NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    status ENUM('scheduled', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_showtime_movie_date (movie_id, starts_at),
    INDEX idx_showtime_room_date (room_id, starts_at, ends_at),
    CONSTRAINT fk_showtime_movie FOREIGN KEY (movie_id)
        REFERENCES movies(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_showtime_room FOREIGN KEY (room_id)
        REFERENCES cinema_rooms(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Đánh giá phim
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    reviewer_name VARCHAR(100) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(2000),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_review_movie_date (movie_id, created_at),
    CONSTRAINT fk_review_movie FOREIGN KEY (movie_id)
        REFERENCES movies(id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

-- Combo bắp nước và mã giảm giá
CREATE TABLE combos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(500),
    price DECIMAL(10, 2) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE discounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    discount_type ENUM('percent', 'fixed') NOT NULL,
    discount_value DECIMAL(10, 2) NOT NULL,
    min_order DECIMAL(10, 2) NOT NULL DEFAULT 0,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    max_uses INT UNSIGNED NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

-- Đặt vé: ghế được giữ 15 phút trong trạng thái pending
CREATE TABLE bookings (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    booking_code CHAR(10) NOT NULL UNIQUE,
    showtime_id INT NOT NULL,
    customer_name VARCHAR(150) NOT NULL,
    customer_email VARCHAR(190) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid', 'expired') NOT NULL DEFAULT 'pending',
    discount_id INT NULL,
    expires_at DATETIME NOT NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_booking_expiry (showtime_id, status, expires_at),
    CONSTRAINT fk_booking_showtime FOREIGN KEY (showtime_id)
        REFERENCES showtimes(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_booking_discount FOREIGN KEY (discount_id)
        REFERENCES discounts(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE booking_seats (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT NOT NULL,
    showtime_id INT NOT NULL,
    seat_id INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    UNIQUE KEY uq_showtime_seat (showtime_id, seat_id),
    CONSTRAINT fk_booking_seat_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_booking_seat_showtime FOREIGN KEY (showtime_id)
        REFERENCES showtimes(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_booking_seat_seat FOREIGN KEY (seat_id)
        REFERENCES seats(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE booking_combos (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT NOT NULL,
    combo_id INT NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_booking_combo_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_booking_combo_combo FOREIGN KEY (combo_id)
        REFERENCES combos(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);
