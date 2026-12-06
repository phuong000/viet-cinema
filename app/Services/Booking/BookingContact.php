<?php
declare(strict_types=1);

namespace App\Services\Booking;

final class BookingContact
{
    public static function validate(array $input): array
    {
        $name = self::text($input, 'nguoi_dat_ho_ten');
        $email = self::text($input, 'nguoi_dat_email');
        $phone = self::text($input, 'nguoi_dat_so_dien_thoai');
        $note = self::text($input, 'nguoi_dat_ghi_chu');

        if (preg_match('/\A[^<>\p{C}]{1,150}\z/u', $name) !== 1 || preg_match('/[^\s\p{Z}]/u', $name) !== 1) {
            throw new \InvalidArgumentException('Nhập họ và tên người đặt từ 1 đến 150 ký tự, không chứa thẻ HTML.');
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Nhập email người đặt hợp lệ, tối đa 254 ký tự.');
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (preg_match('/\A\+?[0-9 ().-]{1,24}\z/D', $phone) !== 1
            || strlen($phone) > 24 || strlen($digits) < 8 || strlen($digits) > 15) {
            throw new \InvalidArgumentException('Nhập số điện thoại người đặt hợp lệ, từ 8 đến 15 chữ số.');
        }
        if (preg_match('/\A.{0,1000}\z/us', $note) !== 1
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $note) === 1) {
            throw new \InvalidArgumentException('Ghi chú tối đa 1.000 ký tự và chỉ hỗ trợ văn bản.');
        }
        return [$name, $email, $phone, $note === '' ? null : $note];
    }

    private static function text(array $input, string $field): string
    {
        $value = $input[$field] ?? '';
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Thông tin người đặt không đúng định dạng.');
        }
        return trim($value);
    }
}
