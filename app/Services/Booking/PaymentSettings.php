<?php
declare(strict_types=1);

namespace App\Services\Booking;

use App\Core\Response;

final class PaymentSettings
{
    private const DIRECTORY = __DIR__ . '/../../../storage/uploads/payment-settings';
    private const MAX_UPLOAD = 2 * 1024 * 1024;
    private const MAX_PNG = 4 * 1024 * 1024;

    private function directory(): string
    {
        return self::DIRECTORY . '/' . PaymentMode::settingsScope();
    }

    public function current(): array
    {
        $version = $this->read('active', 64);
        return $this->snapshot($version) ?? [
            'version' => '', 'bank' => '', 'account' => '', 'holder' => '', 'instructions' => '',
            'bank_enabled' => false, 'cash_enabled' => false, 'qr' => '',
        ];
    }

    public function snapshot(?string $version): ?array
    {
        if ($version === null || !preg_match('/\A[a-f0-9]{64}\z/D', $version)) {
            return null;
        }
        $raw = $this->read("profile-$version.json", 8192);
        if ($raw === null || !hash_equals($version, hash('sha256', $raw))) {
            return null;
        }
        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR) + ['version' => $version];
    }

    public function save(array $input, ?array $upload): void
    {
        $values = [
            'bank' => $this->text($input, 'bank', 100),
            'account' => $this->text($input, 'account', 32),
            'holder' => $this->text($input, 'holder', 150),
            'instructions' => $this->text($input, 'instructions', 1000, true),
            'bank_enabled' => ($input['bank_enabled'] ?? null) === '1',
            'cash_enabled' => ($input['cash_enabled'] ?? null) === '1',
        ];
        if ($values['account'] !== '' && preg_match('/\A[0-9]{4,32}\z/D', $values['account']) !== 1) {
            throw new \InvalidArgumentException('Số tài khoản phải có từ 4 đến 32 chữ số.');
        }
        $png = $this->validateQr($upload);
        $directory = $this->directory();
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create the private payment settings directory.');
        }
        $lock = fopen($directory . '/settings.lock', 'c+b');
        if ($lock === false) {
            throw new \RuntimeException('Cannot open the payment settings lock.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Cannot lock payment settings.');
            }
            $current = $this->current();
            if (($input['version'] ?? '') !== $current['version']) {
                throw new \DomainException('Cài đặt đã thay đổi. Hãy tải lại trước khi lưu.');
            }
            $values['qr'] = $png === null ? $current['qr'] : hash('sha256', $png);
            if ($values['bank_enabled'] && ($values['bank'] === '' || $values['account'] === ''
                || $values['holder'] === '' || $values['qr'] === '')) {
                throw new \InvalidArgumentException('Cần tên ngân hàng, số tài khoản, chủ tài khoản và ảnh QR để bật chuyển khoản.');
            }
            if ($png !== null) {
                $this->write("qr-{$values['qr']}.png", $png);
            }
            $json = json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $version = hash('sha256', $json);
            $this->write("profile-$version.json", $json);
            $this->write('active', $version);
        } finally {
            fclose($lock);
        }
    }

    public function qr(array $profile): Response
    {
        $hash = $profile['qr'] ?? '';
        $png = preg_match('/\A[a-f0-9]{64}\z/D', $hash) ? $this->read("qr-$hash.png", self::MAX_PNG) : null;
        if ($png === null || !hash_equals($hash, hash('sha256', $png))) {
            return Response::error(404, ['Cache-Control' => 'private, no-store']);
        }
        return new Response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store']);
    }

    public function methods(): array
    {
        $profile = $this->current();
        return array_filter(PaymentMode::MANUAL_METHODS, static fn (string $method): bool =>
            $method === PaymentMode::BANK_QR ? $profile['bank_enabled'] : $profile['cash_enabled'], ARRAY_FILTER_USE_KEY);
    }

    private function validateQr(?array $upload): ?string
    {
        if ($upload === null || ($upload['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $upload['tmp_name'] ?? null;
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file) || !is_uploaded_file($file)) {
            throw new \InvalidArgumentException('Không thể tải ảnh QR lên.');
        }
        $raw = file_get_contents($file, false, null, 0, self::MAX_UPLOAD + 1);
        if (!is_string($raw) || $raw === '' || strlen($raw) > self::MAX_UPLOAD) {
            throw new \InvalidArgumentException('Ảnh QR phải nhỏ hơn hoặc bằng 2 MiB.');
        }
        $size = @getimagesizefromstring($raw);
        if (!$size || !in_array($size['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)
            || min($size[0], $size[1]) < 160 || max($size[0], $size[1]) > 2048
            || (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw) !== $size['mime']) {
            throw new \InvalidArgumentException('Ảnh QR phải là PNG, JPEG hoặc WebP hợp lệ, mỗi cạnh từ 160 đến 2.048 px.');
        }
        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            throw new \InvalidArgumentException('Ảnh QR không thể giải mã.');
        }
        imagesavealpha($image, true);
        ob_start();
        try {
            $encoded = imagepng($image);
            $png = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (!$encoded || !is_string($png) || strlen($png) > self::MAX_PNG) {
            throw new \InvalidArgumentException('Ảnh QR sau khi xác thực vượt giới hạn lưu trữ.');
        }
        return $png;
    }

    private function text(array $input, string $key, int $limit, bool $multiline = false): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value, 'UTF-8') > $limit
            || preg_match('/[<>\p{C}]/u', $multiline ? str_replace(["\r", "\n"], '', $value) : $value)) {
            throw new \InvalidArgumentException('Thông tin cấu hình chứa ký tự không hợp lệ hoặc vượt giới hạn.');
        }
        return trim($value);
    }

    private function read(string $name, int $max): ?string
    {
        $path = $this->directory() . '/' . $name;
        $body = is_file($path) && !is_link($path) ? @file_get_contents($path, false, null, 0, $max + 1) : false;
        return is_string($body) && strlen($body) <= $max ? $body : null;
    }

    private function write(string $name, string $body): void
    {
        $path = $this->directory() . '/' . $name;
        $temp = tempnam($this->directory(), 'vc-');
        if ($temp === false) {
            throw new \RuntimeException('Cannot create a private payment settings file.');
        }
        try {
            if (file_put_contents($temp, $body) !== strlen($body) || !rename($temp, $path)) {
                throw new \RuntimeException('Cannot publish payment settings.');
            }
            chmod($path, 0600);
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }
}
