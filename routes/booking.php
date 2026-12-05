<?php
declare(strict_types=1);

use App\Controllers\Booking\BookingController;
use App\Middleware\RequireAccess;

$booking = new BookingController();
$login = [RequireAccess::login()];
$router->add('GET', '/booking', [$booking, 'index']);
$router->add('GET', '/showtimes/{id}/seats', [$booking, 'seats']);
$router->add('POST', '/booking/holds', [$booking, 'hold'], $login);
$router->add('GET', '/booking/orders/{code}/checkout', [$booking, 'checkout'], $login);
$router->add('POST', '/booking/orders/{code}/checkout', [$booking, 'updateCheckout'], $login);
$router->add('POST', '/booking/orders/{code}/pay', [$booking, 'pay'], $login);
$router->add('GET', '/booking/orders/{code}/payment', [$booking, 'payment'], $login);
$router->add('POST', '/booking/orders/{code}/payment', [$booking, 'selectPayment'], $login);
$router->add('POST', '/booking/orders/{code}/payment/notify', [$booking, 'notifyTransfer'], $login);
$router->add('GET', '/booking/orders/{code}/payment/status', [$booking, 'paymentStatus'], $login);
$router->add('GET', '/booking/orders/{code}/payment/qr', [$booking, 'paymentQr'], $login);
$router->add('POST', '/booking/orders/{code}/cancel', [$booking, 'cancel'], $login);
$router->add('POST', '/booking/orders/{code}/review', [$booking, 'review'], $login);
$router->add('GET', '/booking/orders/{code}', [$booking, 'order'], $login);
$router->add('GET', '/booking/orders/{code}/tickets/{ticket}/qr', [$booking, 'qr'], $login);


$router->add('GET', '/booking/orders/{code}/print', [$booking, 'printTickets'], $login);
