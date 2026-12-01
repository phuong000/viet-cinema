<?php
declare(strict_types=1);

namespace App\Services\Movies;

final class PosterStorage
{
    private const MAX_BYTES = 4 * 1024 * 1024;
    private const MAX_PIXELS = 12_000_000;
    private const TYPES = [
        'image/jpeg' => ['jpg', ['jpg', 'jpeg']],
        'image/png' => ['png', ['png']],
        'image/webp' => ['webp', ['webp']],
    ];

    public static function url(mixed $name): ?string
    {
        return self::validName($name) ? '/posters/' . $name : null;
    }

    private static function validName(mixed $name): bool
    {
        return is_string($name) && preg_match('/\A[0-9a-f]{32}\.(?:jpg|png|webp)\z/', $name) === 1;
    }

    public function store(?array $upload): ?string
    {
        if ($upload === null || ($upload['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $source = $upload['tmp_name'] ?? null;
        $original = $upload['name'] ?? null;
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($source)
            || !is_string($original) || !is_uploaded_file($source)) {
            throw new \InvalidArgumentException('Không thể nhận poster. Chọn một ảnh tối đa 4 MiB.');
        }

        $bytes = filesize($source);
        if ($bytes === false || $bytes < 1 || $bytes > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Poster phải có dung lượng từ 1 byte đến 4 MiB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($source);
        $dimensions = @getimagesize($source);
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!isset(self::TYPES[$mime]) || !in_array($extension, self::TYPES[$mime][1], true)
            || $dimensions === false || $dimensions['mime'] !== $mime
            || $dimensions[0] < 1 || $dimensions[1] < 1
            || $dimensions[0] * $dimensions[1] > self::MAX_PIXELS) {
            throw new \InvalidArgumentException('Poster phải là ảnh JPEG, PNG hoặc WebP đúng định dạng, tối đa 12 megapixel.');
        }

        $raw = file_get_contents($source);
        $image = $raw === false ? false : @imagecreatefromstring($raw);
        if ($image === false) {
            throw new \InvalidArgumentException('Ảnh poster bị lỗi hoặc không thể đọc.');
        }

        $directory = $this->directory();
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Poster directory is unavailable.');
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime][0];
        $target = $directory . DIRECTORY_SEPARATOR . $name;
        $stream = @fopen($target, 'xb');
        if ($stream === false) {
            throw new \RuntimeException('Cannot create poster.');
        }

        $complete = false;
        try {
            imagesavealpha($image, true);
            $encoded = match ($mime) {
                'image/jpeg' => imagejpeg($image, $stream, 88),
                'image/png' => imagepng($image, $stream, 6),
                'image/webp' => imagewebp($image, $stream, 88),
            };
            $size = $encoded && fflush($stream) ? (fstat($stream)['size'] ?? 0) : 0;
            if ($size === 0 || $size > self::MAX_BYTES) {
                throw new \InvalidArgumentException('Không thể lưu poster dưới giới hạn 4 MiB.');
            }
            $complete = true;
            return $name;
        } finally {
            fclose($stream);
            if (!$complete && !@unlink($target)) {
                error_log('Cannot remove incomplete poster.');
            }
        }
    }

    public function read(string $name): ?array
    {
        $path = $this->path($name);
        if ($path === null) {
            return null;
        }

        $body = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if ($body === false || $body === '' || strlen($body) > self::MAX_BYTES) {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
        if (!isset(self::TYPES[$mime]) || pathinfo($name, PATHINFO_EXTENSION) !== self::TYPES[$mime][0]) {
            return null;
        }

        return ['body' => $body, 'mime' => $mime];
    }

    public function remove(string $name): void
    {
        $path = $this->path($name);
        if ($path !== null && !@unlink($path) && is_file($path)) {
            error_log('Cannot remove unused poster.');
        }
    }

    private function path(string $name): ?string
    {
        if (!self::validName($name)) {
            return null;
        }

        $path = $this->directory() . DIRECTORY_SEPARATOR . $name;
        return is_file($path) && !is_link($path) ? $path : null;
    }

    private function directory(): string
    {
        return dirname(__DIR__, 3) . '/storage/uploads/posters';
    }
}
