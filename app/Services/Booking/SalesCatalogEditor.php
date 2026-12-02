<?php
declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Booking\SalesCatalog;

final class SalesCatalogEditor
{
    public function __construct(private readonly SalesCatalog $catalog = new SalesCatalog())
    {
    }

    public function save(string $resource, ?string $id, array $input): void
    {
        $active = ($input['hoat_dong'] ?? null) === '1' ? 1 : 0;
        $values = $resource === 'combos' ? $this->combo($input) : $this->discount($input);
        try {
            $this->catalog->save($resource, $id, $values + ['hoat_dong' => $active]);
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            throw new \DomainException('Mã giảm giá này đã tồn tại.');
        }
    }

    public function delete(string $resource, string $id): void
    {
        try {
            $this->catalog->delete($resource, $id);
        } catch (\PDOException $error) {
            if (!in_array($error->errorInfo[1] ?? null, [1217, 1451], true)) {
                throw $error;
            }
            throw new \DomainException('Mục này đã được dùng trong đơn đặt vé. Hãy tắt hoạt động để giữ lịch sử.');
        }
    }

    private function combo(array $input): array
    {
        $name = $this->text($input, 'ten_combo');
        $description = $this->text($input, 'mo_ta');
        $price = $this->text($input, 'gia');
        $image = $this->text($input, 'hinh_anh');
        if (preg_match('/\A.{1,150}\z/us', $name) !== 1 || preg_match('/\A.{0,1000}\z/us', $description) !== 1
            || preg_match('/\A(?:0|[1-9][0-9]{0,13})\z/D', $price) !== 1) {
            throw new \InvalidArgumentException('Kiểm tra tên, mô tả và giá combo.');
        }
        if ($image !== '' && (strlen($image) > 2048 || !str_starts_with($image, 'https://')
            || filter_var($image, FILTER_VALIDATE_URL) === false)) {
            throw new \InvalidArgumentException('Đường dẫn ảnh phải là URL HTTPS hợp lệ.');
        }
        return ['ten_combo' => $name, 'mo_ta' => $description ?: null, 'gia' => $price, 'hinh_anh' => $image ?: null];
    }

    private function discount(array $input): array
    {
        $code = strtoupper($this->text($input, 'ma_code'));
        $type = $this->text($input, 'loai_giam');
        $value = $this->text($input, 'gia_tri_giam');
        $local = $this->text($input, 'han_su_dung');
        $limit = filter_var($input['so_lan_toi_da'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        $expires = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/D', $local) === 1
            ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $local, new \DateTimeZone('Asia/Ho_Chi_Minh'))
            : false;
        $validValue = match ($type) {
            'FIXED' => preg_match('/\A[1-9][0-9]{0,13}\z/D', $value) === 1,
            'PERCENT' => preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/D', $value) === 1
                && (float) $value > 0 && (float) $value <= 100,
            default => false,
        };
        if (preg_match('/\A[A-Z0-9_-]{1,40}\z/D', $code) !== 1 || !$validValue
            || !$expires || $expires->format('Y-m-d\TH:i') !== $local || $limit === false) {
            throw new \InvalidArgumentException('Kiểm tra mã, giá trị giảm, hạn sử dụng và số lượt.');
        }
        return ['ma_code' => $code, 'loai_giam' => $type, 'gia_tri_giam' => $value,
            'han_su_dung' => $expires->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'so_lan_toi_da' => $limit];
    }

    private function text(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Dữ liệu không hợp lệ.');
        }
        return trim($value);
    }
}
