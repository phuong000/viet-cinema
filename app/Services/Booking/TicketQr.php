<?php
declare(strict_types=1);

namespace App\Services\Booking;

use App\Core\Response;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

final class TicketQr
{
    public static function response(string $binaryToken): Response
    {
        $token = rtrim(strtr(base64_encode($binaryToken), '+/', '-_'), '=');
        $svg = (new SvgWriter())->write(QrCode::create('VC:' . $token)->setSize(220)->setMargin(22));
        return new Response($svg->getString(), 200, [
            'Content-Type' => $svg->getMimeType(), 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
