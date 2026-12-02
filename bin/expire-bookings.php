<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';

try {
    $bookings = new App\Services\Booking\BookingService();
    $total = 0;
    do {
        $released = $bookings->releaseExpired();
        $total += $released;
    } while ($released === 500);
    echo "Đã giải phóng $total đơn hết hạn.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Không thể xử lý các đơn hết hạn (' . get_class($exception) . ").\n");
    exit(1);
}
