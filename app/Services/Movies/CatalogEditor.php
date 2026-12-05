<?php
declare(strict_types=1);

namespace App\Services\Movies;

use App\Core\Database;
use App\Helpers\UnsignedId;
use App\Models\Movies\Category;
use App\Models\Movies\Movie;

final class CatalogEditor
{
    public const STATUSES = ['DRAFT' => 'Bản nháp', 'PUBLISHED' => 'Đang công bố', 'ARCHIVED' => 'Đã lưu trữ'];

    public function __construct(private readonly PosterStorage $posters = new PosterStorage())
    {
    }

    public function saveMovie(?string $id, array $input, ?array $upload): string
    {
        $fields = $this->movieFields($input);
        $selection = $this->categoryIds($input['categories'] ?? [], $fields['trang_thai']);
        $pdo = Database::connection();
        $movies = new Movie($pdo);
        $categories = new Category($pdo);
        $poster = $this->posters->store($upload);
        $previous = null;

        try {
            $pdo->beginTransaction();
            if (!$categories->lockSelected($selection)) {
                throw new \InvalidArgumentException('Một thể loại đã chọn không còn tồn tại.');
            }

            if ($id === null) {
                $movies->insert($fields, $poster);
                $id = $pdo->lastInsertId();
            } else {
                $movie = $movies->find($id, lock: true) ?? throw new \OutOfBoundsException();
                $previous = $movie['poster'];
                $release = $fields['ngay_khoi_chieu'];
                $end = $fields['ngay_ket_thuc'];
                $laterRelease = $release !== null && ($movie['ngay_khoi_chieu'] === null || $release > $movie['ngay_khoi_chieu']);
                $earlierEnd = $end !== null && ($movie['ngay_ket_thuc'] === null || $end < $movie['ngay_ket_thuc']);
                if (($laterRelease || $earlierEnd) && $movies->scheduleOutside($id, $laterRelease ? $release : null, $earlierEnd ? $end : null)) {
                    throw new \InvalidArgumentException('Khoảng chiếu mới xung đột với suất chiếu đã lên lịch hoặc có lịch sử đặt vé.');
                }
                $movies->update($id, $fields, $poster ?? $previous);
            }
            $movies->replaceCategories($id, $selection);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->discardUnused($movies, $poster);
            throw $failure;
        }

        if ($poster !== null) {
            $this->discardUnused($movies, $previous);
        }
        return $id;
    }

    public function deleteMovie(string $id): void
    {
        $pdo = Database::connection();
        $movies = new Movie($pdo);
        $pdo->beginTransaction();
        try {
            $movie = $movies->find($id, lock: true) ?? throw new \OutOfBoundsException();
            if ($movies->hasHistory($id)) {
                throw new \DomainException('Phim có suất chiếu hoặc đánh giá. Hãy chuyển phim sang trạng thái lưu trữ.');
            }
            $movies->delete($id);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
        $this->discardUnused($movies, $movie['poster']);
    }

    public function saveCategory(?string $id, array $input): void
    {
        $name = $this->text($input, 'ten_the_loai', 'Tên thể loại', 100);
        if ($name === null) {
            throw new \InvalidArgumentException('Vui lòng nhập tên thể loại.');
        }

        $categories = new Category();
        if ($id === null) {
            $categories->add($name);
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $categories->find($id, lock: true) ?? throw new \OutOfBoundsException();
            $categories->update($id, $name);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function deleteCategory(string $id): void
    {
        $pdo = Database::connection();
        $categories = new Category($pdo);
        $pdo->beginTransaction();
        try {
            $categories->find($id, lock: true) ?? throw new \OutOfBoundsException();
            if ($categories->used($id)) {
                throw new \DomainException('Thể loại còn được gán cho phim. Hãy gỡ liên kết trước khi xóa.');
            }
            $categories->delete($id);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    private function discardUnused(Movie $movies, ?string $poster): void
    {
        if (PosterStorage::url($poster) === null) {
            return;
        }

        try {
            if (!$movies->referencesPoster($poster)) {
                $this->posters->remove($poster);
            }
        } catch (\Throwable $failure) {
            // Keep the file if the persisted reference cannot be verified.
            error_log('Cannot verify poster references for cleanup: ' . get_class($failure));
        }
    }

    private function movieFields(array $input): array
    {
        $title = $this->text($input, 'ten_phim', 'Tên phim', 200);
        $duration = filter_var($input['thoi_luong'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        $rawAge = $input['gioi_han_tuoi'] ?? '';
        $age = $rawAge === '' ? null : filter_var($rawAge, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 255],
        ]);
        $status = $input['trang_thai'] ?? '';
        if ($title === null || $duration === false || $age === false
            || !is_string($status) || !isset(self::STATUSES[$status])) {
            throw new \InvalidArgumentException('Tên phim, thời lượng, giới hạn tuổi hoặc trạng thái không hợp lệ.');
        }
        $release = $this->date($input, 'ngay_khoi_chieu');
        $end = $this->date($input, 'ngay_ket_thuc');
        if ($release !== null && $end !== null && $release > $end) {
            throw new \InvalidArgumentException('Ngày kết thúc phải từ ngày khởi chiếu trở đi.');
        }

        return [
            'ten_phim' => $title,
            'thoi_luong' => $duration,
            'ngay_khoi_chieu' => $release,
            'gioi_han_tuoi' => $age,
            'dao_dien' => $this->text($input, 'dao_dien', 'Đạo diễn', 255),
            'dien_vien' => $this->text($input, 'dien_vien', 'Diễn viên', 4000),
            'mo_ta' => $this->text($input, 'mo_ta', 'Mô tả', 5000),
            'trang_thai' => $status,
            'ngay_ket_thuc' => $end,
        ];
    }

    private function text(array $input, string $key, string $label, int $maximum): ?string
    {
        $raw = $input[$key] ?? '';
        $value = is_string($raw) ? trim($raw) : null;
        if ($value === null || preg_match('/\A.{0,' . $maximum . '}\z/us', $value) !== 1) {
            throw new \InvalidArgumentException($label . ' không hợp lệ hoặc vượt quá ' . $maximum . ' ký tự.');
        }
        return $value === '' ? null : $value;
    }

    private function date(array $input, string $key): ?string
    {
        $value = $input[$key] ?? '';
        if ($value === '') {
            return null;
        }
        $date = is_string($value) && preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $value) === 1
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException('Ngày khởi chiếu hoặc ngày kết thúc không hợp lệ.');
        }
        return $value;
    }

    private function categoryIds(mixed $selection, string $status): array
    {
        if (!is_array($selection) || count($selection) > 100) {
            throw new \InvalidArgumentException('Danh sách thể loại không hợp lệ.');
        }
        foreach ($selection as $id) {
            if (!UnsignedId::valid($id)) {
                throw new \InvalidArgumentException('Thể loại không hợp lệ.');
            }
        }
        if ($selection === [] && $status === 'PUBLISHED') {
            throw new \InvalidArgumentException('Phim đang công bố phải có ít nhất một thể loại.');
        }
        return array_values(array_unique($selection));
    }
}
