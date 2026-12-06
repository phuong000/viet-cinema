<?php
declare(strict_types=1);

namespace App\Services\Exhibition;

use App\Core\Database;
use App\Helpers\UnsignedId;
use App\Models\Exhibition\Exhibition;

final class ExhibitionEditor
{
    public const SHOWTIME_STATUSES = [
        'DRAFT' => 'Bản nháp',
        'OPEN' => 'Đang mở bán',
        'CLOSED' => 'Đã đóng',
        'CANCELLED' => 'Đã hủy',
    ];

    public function saveRoom(?string $id, array $input): string
    {
        $name = $this->requiredText($input, 'ten_phong', 'Tên phòng', 100);
        $rows = $this->integer($input, 'so_hang', 1, 200);
        $columns = $this->integer($input, 'so_ghe_moi_hang', 1, 200);
        $status = $input['trang_thai'] ?? null;
        if (array_key_exists('trang_thai', $input)
            && (!is_string($status) || !isset(Exhibition::ROOM_STATUSES[$status]))) {
            throw new \InvalidArgumentException('Trạng thái phòng chiếu không hợp lệ.');
        }
        $pdo = Database::connection();
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        $rooms = new Exhibition($pdo);
        try {
            if ($id === null) {
                $this->execute($pdo,
                    'INSERT INTO PHONG_CHIEU (ten_phong, so_hang, so_ghe_moi_hang, trang_thai) VALUES (?, ?, ?, ?)',
                    [$name, $rows, $columns, $status ?? 'ACTIVE']);
                $id = $pdo->lastInsertId();
            } else {
                $room = $rooms->room($id, true) ?? throw new \OutOfBoundsException();
                if ((int) $room['so_hang'] !== $rows || (int) $room['so_ghe_moi_hang'] !== $columns) {
                    foreach ($rooms->seats($id) as $seat) {
                        if ($this->rowNumber($seat['hang_ghe']) > $rows || (int) $seat['so_ghe'] > $columns) {
                            throw new \DomainException('Kích thước mới không chứa được toàn bộ ghế hiện tại.');
                        }
                    }
                }
                $this->execute($pdo,
                    'UPDATE PHONG_CHIEU SET ten_phong = ?, so_hang = ?, so_ghe_moi_hang = ?, trang_thai = ?
                     WHERE ma_phong = CAST(? AS UNSIGNED)', [$name, $rows, $columns, $status ?? $room['trang_thai'], $id]);
            }
            $pdo->commit();
            return $id;
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function deleteRoom(string $id): void
    {
        $pdo = Database::connection();
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            (new Exhibition($pdo))->room($id, true) ?? throw new \OutOfBoundsException();
            if ($this->scalar($pdo,
                'SELECT EXISTS (SELECT 1 FROM GHE WHERE ma_phong = CAST(? AS UNSIGNED))
                    OR EXISTS (SELECT 1 FROM SUAT_CHIEU WHERE ma_phong = CAST(? AS UNSIGNED))',
                [$id, $id])) {
                throw new \DomainException('Phòng còn ghế hoặc lịch chiếu; hãy xóa dữ liệu liên quan trước.');
            }
            $this->execute($pdo, 'DELETE FROM PHONG_CHIEU WHERE ma_phong = CAST(? AS UNSIGNED)', [$id]);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function closeRoomSales(string $id): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            (new Exhibition($pdo))->room($id, true) ?? throw new \OutOfBoundsException();
            $statement = $pdo->prepare(
                "UPDATE SUAT_CHIEU SET trang_thai = 'CLOSED'
                 WHERE ma_phong = CAST(? AS UNSIGNED) AND trang_thai = 'OPEN' AND gio_bat_dau > UTC_TIMESTAMP(6)"
            );
            $statement->execute([$id]);
            $pdo->commit();
            return $statement->rowCount();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function saveSeat(?string $id, array $input): void
    {
        $roomId = $input['ma_phong'] ?? null;
        if (!UnsignedId::valid($roomId)) {
            throw new \InvalidArgumentException('Phòng chiếu không hợp lệ.');
        }
        $row = strtoupper($this->requiredText($input, 'hang_ghe', 'Hàng ghế', 8));
        if (preg_match('/\A[A-Z]{1,8}\z/D', $row) !== 1) {
            throw new \InvalidArgumentException('Hàng ghế chỉ được dùng chữ cái A-Z.');
        }
        $number = $this->integer($input, 'so_ghe', 1, 200);
        $type = $this->requiredText($input, 'loai_ghe', 'Loại ghế', 40);
        $pdo = Database::connection();
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            $room = (new Exhibition($pdo))->room($roomId, true) ?? throw new \OutOfBoundsException();
            if ($this->rowNumber($row) > (int) $room['so_hang'] || $number > (int) $room['so_ghe_moi_hang']) {
                throw new \InvalidArgumentException('Vị trí ghế vượt quá kích thước phòng.');
            }
            if ($this->scalar($pdo,
                'SELECT EXISTS (SELECT 1 FROM GHE WHERE ma_phong = CAST(? AS UNSIGNED)
                    AND hang_ghe = ? AND so_ghe = ? AND (? IS NULL OR ma_ghe <> CAST(? AS UNSIGNED)))',
                [$roomId, $row, $number, $id, $id])) {
                throw new \InvalidArgumentException('Vị trí hàng ghế đã được sử dụng.');
            }
            if ($id === null) {
                $this->execute($pdo,
                    'INSERT INTO GHE (ma_phong, hang_ghe, so_ghe, loai_ghe)
                     VALUES (CAST(? AS UNSIGNED), ?, ?, ?)', [$roomId, $row, $number, $type]);
            } else {
                $seat = $this->one($pdo,
                    'SELECT ma_ghe, ma_phong, hang_ghe, so_ghe, loai_ghe FROM GHE
                     WHERE ma_ghe = CAST(? AS UNSIGNED) FOR UPDATE', [$id]);
                if ($seat === null || (string) $seat['ma_phong'] !== $roomId) {
                    throw new \OutOfBoundsException();
                }
                if ($this->scalar($pdo,
                    'SELECT EXISTS (SELECT 1 FROM CHI_TIET_GHE WHERE ma_ghe = CAST(? AS UNSIGNED))', [$id])) {
                    throw new \DomainException('Ghế có lịch sử đặt; không thể thay đổi hoặc xóa.');
                }
                $this->execute($pdo,
                    'UPDATE GHE SET hang_ghe = ?, so_ghe = ?, loai_ghe = ?
                     WHERE ma_ghe = CAST(? AS UNSIGNED)', [$row, $number, $type, $id]);
            }
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function deleteSeat(string $id, string $roomId): void
    {
        if (!UnsignedId::valid($roomId)) {
            throw new \OutOfBoundsException();
        }
        $pdo = Database::connection();
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            (new Exhibition($pdo))->room($roomId, true) ?? throw new \OutOfBoundsException();
            $seat = $this->one($pdo,
                'SELECT ma_ghe, ma_phong FROM GHE WHERE ma_ghe = CAST(? AS UNSIGNED) FOR UPDATE', [$id]);
            if ($seat === null || (string) $seat['ma_phong'] !== $roomId) {
                throw new \OutOfBoundsException();
            }
            if ($this->scalar($pdo,
                'SELECT EXISTS (SELECT 1 FROM CHI_TIET_GHE WHERE ma_ghe = CAST(? AS UNSIGNED))', [$id])) {
                throw new \DomainException('Ghế có lịch sử đặt; không thể thay đổi hoặc xóa.');
            }
            $wouldEmptyOpenRoom = $this->scalar($pdo,
                "SELECT NOT EXISTS (SELECT 1 FROM GHE WHERE ma_phong = CAST(? AS UNSIGNED) AND ma_ghe <> CAST(? AS UNSIGNED))
                    AND EXISTS (SELECT 1 FROM SUAT_CHIEU WHERE ma_phong = CAST(? AS UNSIGNED)
                        AND trang_thai = 'OPEN' AND gio_bat_dau > UTC_TIMESTAMP(6))",
                [$roomId, $id, $roomId]);
            if ($wouldEmptyOpenRoom) {
                throw new \DomainException('Phòng phải còn ghế khi có suất tương lai đang mở bán.');
            }
            $this->execute($pdo, 'DELETE FROM GHE WHERE ma_ghe = CAST(? AS UNSIGNED)', [$id]);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function saveShowtime(?string $id, array $input): string
    {
        $movieId = $input['ma_phim'] ?? null;
        $roomId = $input['ma_phong'] ?? null;
        if (!UnsignedId::valid($movieId) || !UnsignedId::valid($roomId)) {
            throw new \InvalidArgumentException('Phim hoặc phòng chiếu không hợp lệ.');
        }
        $start = $this->localDateTime($input['gio_bat_dau'] ?? null);
        $format = $this->requiredText($input, 'dinh_dang', 'Định dạng', 40);
        $price = $this->money($input['gia_ve'] ?? null);
        $status = $input['trang_thai'] ?? null;
        if (!is_string($status) || !isset(self::SHOWTIME_STATUSES[$status])) {
            throw new \InvalidArgumentException('Trạng thái suất chiếu không hợp lệ.');
        }

        $pdo = Database::connection();
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            $previous = $id === null ? null : $this->one($pdo,
                'SELECT ma_suat, ma_phong, ma_phim, gio_bat_dau, gio_ket_thuc,
                    dinh_dang, gia_ve, trang_thai
                 FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED)', [$id]);
            if ($id !== null && $previous === null) {
                throw new \OutOfBoundsException();
            }
            $roomIds = array_values(array_unique(array_filter([$roomId, $previous['ma_phong'] ?? null])));
            sort($roomIds, SORT_STRING);
            $exhibition = new Exhibition($pdo);
            $lockedRooms = [];
            foreach ($roomIds as $lockId) {
                $lockedRooms[$lockId] = $exhibition->room($lockId, true) ?? throw new \OutOfBoundsException();
            }

            if ($id !== null) {
                $locked = $this->one($pdo,
                    'SELECT ma_suat, ma_phong, ma_phim, gio_bat_dau, gio_ket_thuc,
                        dinh_dang, gia_ve, trang_thai
                     FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED) FOR UPDATE', [$id]);
                if ($locked === null || (string) $locked['ma_phong'] !== (string) $previous['ma_phong']) {
                    throw new \DomainException('Suất chiếu vừa được cập nhật; vui lòng tải lại trang.');
                }
                $previous = $locked;
                if ($previous['trang_thai'] === 'CANCELLED' && $status !== 'CANCELLED') {
                    throw new \DomainException('Suất đã hủy. Hãy tạo suất mới để mở bán.');
                }
            }
            $assigningRoom = $previous === null || (string) $previous['ma_phong'] !== $roomId;
            if ($lockedRooms[$roomId]['trang_thai'] !== 'ACTIVE' && ($assigningRoom || $status === 'OPEN')) {
                throw new \DomainException('Phòng chiếu phải hoạt động để tiếp nhận suất mới hoặc mở bán.');
            }
            $movie = $this->one($pdo,
                'SELECT ma_phim, thoi_luong, trang_thai, ngay_khoi_chieu, ngay_ket_thuc FROM PHIM
                 WHERE ma_phim = CAST(? AS UNSIGNED) FOR UPDATE', [$movieId]);
            if ($movie === null) {
                throw new \InvalidArgumentException('Phim đã chọn không còn tồn tại.');
            }
            $categoryCount = (int) $this->scalar($pdo,
                'SELECT COUNT(*) FROM PHIM_THE_LOAI WHERE ma_phim = CAST(? AS UNSIGNED)', [$movieId]);
            $seatCount = (int) $this->scalar($pdo,
                'SELECT COUNT(*) FROM GHE WHERE ma_phong = CAST(? AS UNSIGNED)', [$roomId]);
            if ($status === 'OPEN' && ($movie['trang_thai'] !== 'PUBLISHED' || $categoryCount === 0 || $seatCount === 0)) {
                throw new \InvalidArgumentException('Chỉ mở bán phim đã công bố, có thể loại và phòng có ghế.');
            }
            $end = $start->modify('+' . (int) $movie['thoi_luong'] . ' minutes');
            $startSql = $start->format('Y-m-d H:i:s.u');
            $localDay = $start->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d');
            $rescheduled = $previous === null || (string) $previous['ma_phim'] !== $movieId
                || $previous['gio_bat_dau'] !== $startSql;
            if ($rescheduled && $status !== 'CANCELLED' && (
                ($movie['ngay_khoi_chieu'] !== null && $localDay < $movie['ngay_khoi_chieu'])
                || ($movie['ngay_ket_thuc'] !== null && $localDay > $movie['ngay_ket_thuc']))) {
                throw new \InvalidArgumentException('Ngày suất chiếu phải nằm trong khoảng chiếu đã cấu hình của phim.');
            }
            $endSql = $end->format('Y-m-d H:i:s.u');
            $dbNow = (string) $this->scalar($pdo, 'SELECT UTC_TIMESTAMP(6)');
            if ($startSql <= $dbNow) {
                throw new \InvalidArgumentException('Suất chiếu phải bắt đầu trong tương lai.');
            }

            if ($id !== null && $this->scalar($pdo,
                'SELECT EXISTS (SELECT 1 FROM DON_DAT_VE WHERE ma_suat = CAST(? AS UNSIGNED))', [$id])) {
                $sameExceptStatus = (string) $previous['ma_phim'] === $movieId
                    && (string) $previous['ma_phong'] === $roomId
                    && substr($previous['gio_bat_dau'], 0, 19) === substr($startSql, 0, 19)
                    && (string) $previous['dinh_dang'] === $format
                    && (string) $previous['gia_ve'] === $price;
                if (!$sameExceptStatus || !in_array($status, ['OPEN', 'CLOSED', 'CANCELLED'], true)) {
                    throw new \DomainException('Suất chiếu đã có đơn; chỉ được đóng hoặc hủy mà không đổi thông tin.');
                }
                if ($status === 'CANCELLED') {
                    $activeHold = $this->scalar($pdo,
                        "SELECT EXISTS (SELECT 1 FROM DON_DAT_VE
                         WHERE ma_suat = CAST(? AS UNSIGNED) AND trang_thai = 'HELD' AND giu_den > UTC_TIMESTAMP(6))",
                        [$id]);
                    $activeTickets = $this->scalar($pdo,
                        "SELECT EXISTS (SELECT 1 FROM VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don)
                         WHERE o.ma_suat = CAST(? AS UNSIGNED) AND v.trang_thai IN ('ISSUED', 'USED'))", [$id]);
                    if ($activeHold || $activeTickets) {
                        throw new \DomainException('Không thể hủy suất còn giữ ghế hoặc vé còn hiệu lực.');
                    }
                }
                $this->execute($pdo,
                    'UPDATE SUAT_CHIEU SET trang_thai = ? WHERE ma_suat = CAST(? AS UNSIGNED)', [$status, $id]);
                $pdo->commit();
                return $id;
            }

            $conflict = $status !== 'CANCELLED' && $this->scalar($pdo,
                "SELECT EXISTS (
                    SELECT 1 FROM SUAT_CHIEU s
                    WHERE s.ma_phong = CAST(? AS UNSIGNED) AND s.trang_thai <> 'CANCELLED'
                        AND (? IS NULL OR s.ma_suat <> CAST(? AS UNSIGNED))
                        AND s.gio_bat_dau < TIMESTAMPADD(MINUTE, 15, ?)
                        AND TIMESTAMPADD(MINUTE, 15, s.gio_ket_thuc) > ?
                )",
                [$roomId, $id, $id, $endSql, $startSql]);
            if ($conflict) {
                throw new \DomainException('Suất chiếu trùng lịch hoặc chưa đủ 15 phút đổi phòng.');
            }
            if ($id === null) {
                $this->execute($pdo,
                    'INSERT INTO SUAT_CHIEU
                        (ma_phim, ma_phong, gio_bat_dau, gio_ket_thuc, dinh_dang, gia_ve, trang_thai)
                     VALUES (CAST(? AS UNSIGNED), CAST(? AS UNSIGNED), ?, ?, ?, ?, ?)',
                    [$movieId, $roomId, $startSql, $endSql, $format, $price, $status]);
                $id = $pdo->lastInsertId();
            } else {
                $this->execute($pdo,
                    'UPDATE SUAT_CHIEU SET ma_phim = CAST(? AS UNSIGNED), ma_phong = CAST(? AS UNSIGNED),
                        gio_bat_dau = ?, gio_ket_thuc = ?, dinh_dang = ?, gia_ve = ?, trang_thai = ?
                     WHERE ma_suat = CAST(? AS UNSIGNED)',
                    [$movieId, $roomId, $startSql, $endSql, $format, $price, $status, $id]);
            }
            $pdo->commit();
            return $id;
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function deleteShowtime(string $id): void
    {
        $pdo = Database::connection();
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            $preliminary = $this->one($pdo,
                'SELECT ma_phong FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED)', [$id]);
            if ($preliminary === null) {
                throw new \OutOfBoundsException();
            }
            (new Exhibition($pdo))->room((string) $preliminary['ma_phong'], true) ?? throw new \OutOfBoundsException();
            $locked = $this->one($pdo,
                'SELECT ma_phong FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED) FOR UPDATE', [$id])
                ?? throw new \OutOfBoundsException();
            if ((string) $locked['ma_phong'] !== (string) $preliminary['ma_phong']) {
                throw new \DomainException('Suất chiếu vừa được chuyển phòng. Vui lòng tải lại trang.');
            }
            if ($this->scalar($pdo,
                'SELECT EXISTS (SELECT 1 FROM DON_DAT_VE WHERE ma_suat = CAST(? AS UNSIGNED))', [$id])) {
                throw new \DomainException('Suất chiếu có lịch sử đặt; hãy đóng hoặc hủy thay vì xóa.');
            }
            $this->execute($pdo, 'DELETE FROM SUAT_CHIEU WHERE ma_suat = CAST(? AS UNSIGNED)', [$id]);
            $pdo->commit();
        } catch (\Throwable $failure) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $failure;
        }
    }

    private function requiredText(array $input, string $key, string $label, int $max): string
    {
        $value = $input[$key] ?? null;
        $value = is_string($value) ? trim($value) : '';
        if ($value === '' || preg_match('/\A.{1,' . $max . '}\z/us', $value) !== 1) {
            throw new \InvalidArgumentException($label . ' không hợp lệ hoặc vượt quá ' . $max . ' ký tự.');
        }
        return $value;
    }

    private function integer(array $input, string $key, int $min, int $max): int
    {
        $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < $min || $value > $max) {
            throw new \InvalidArgumentException('Giá trị số không hợp lệ.');
        }
        return $value;
    }

    private function money(mixed $value): string
    {
        if ((!is_string($value) && !is_int($value))
            || preg_match('/\A(?:0|[1-9][0-9]{0,13})\z/D', (string) $value) !== 1) {
            throw new \InvalidArgumentException('Giá vé phải là số VND nguyên trong giới hạn cho phép.');
        }
        return (string) $value;
    }

    private function localDateTime(mixed $value): \DateTimeImmutable
    {
        $zone = new \DateTimeZone('Asia/Ho_Chi_Minh');
        $format = is_string($value) && strlen($value) === 19 ? 'Y-m-d\TH:i:s' : 'Y-m-d\TH:i';
        $date = is_string($value) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}(?::[0-9]{2})?\z/D', $value)
            ? \DateTimeImmutable::createFromFormat('!' . $format, $value, $zone) : false;
        if ($date === false || $date->format($format) !== $value) {
            throw new \InvalidArgumentException('Thời điểm bắt đầu không hợp lệ.');
        }
        return $date->setTimezone(new \DateTimeZone('UTC'));
    }

    private function rowNumber(string $row): int
    {
        $number = 0;
        foreach (str_split($row) as $letter) {
            $number = $number * 26 + ord($letter) - 64;
        }
        return $number;
    }

    private function execute(\PDO $pdo, string $sql, array $values): void
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
    }

    private function one(\PDO $pdo, string $sql, array $values): ?array
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    private function scalar(\PDO $pdo, string $sql, array $values = []): mixed
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        return $statement->fetchColumn();
    }
}
