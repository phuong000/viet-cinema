<?php
declare(strict_types=1);

namespace App\Models\Admin;

use App\Core\Model;
use App\Models\Booking\SalesOperations;
use App\Models\Exhibition\Exhibition;
use App\Services\Booking\PaymentMode;
use App\Services\Exhibition\ExhibitionEditor;
use App\Services\Movies\CatalogEditor;

final class TableCatalog extends Model
{
    private const TODAY = 'DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)';
    private const SCREENING = 'CASE WHEN p.ngay_ket_thuc < ' . self::TODAY . " THEN 'ended'
        WHEN p.ngay_khoi_chieu > " . self::TODAY . " THEN 'soon'
        WHEN p.ngay_khoi_chieu <= " . self::TODAY . " THEN 'now' ELSE 'unknown' END";
    private const ENDING = 'p.ngay_khoi_chieu <= ' . self::TODAY . ' AND p.ngay_ket_thuc BETWEEN '
        . self::TODAY . ' AND ' . self::TODAY . ' + INTERVAL 7 DAY';
    private const UNSCHEDULED = "p.trang_thai = 'PUBLISHED' AND NOT EXISTS (SELECT 1 FROM SUAT_CHIEU future
        WHERE future.ma_phim = p.ma_phim AND future.gio_bat_dau > UTC_TIMESTAMP(6) AND future.trang_thai <> 'CANCELLED')";
    private const DISCOUNT_ENDING = 'm.hoat_dong = 1 AND m.han_su_dung > UTC_TIMESTAMP(6)
        AND m.han_su_dung <= UTC_TIMESTAMP(6) + INTERVAL 7 DAY';
    private const SHOWTIME_SOON = "s.trang_thai IN ('OPEN', 'CLOSED') AND s.gio_bat_dau >= UTC_TIMESTAMP(6)
        AND s.gio_bat_dau < UTC_TIMESTAMP(6) + INTERVAL 24 HOUR";
    private const SEAT_HISTORY = 'EXISTS (SELECT 1 FROM CHI_TIET_GHE d WHERE d.ma_ghe = g.ma_ghe)';
    private const DISCOUNT_USED = "(SELECT COUNT(*) FROM DON_DAT_VE d WHERE d.ma_giam_gia = m.ma_giam_gia
        AND d.trang_thai = 'CONFIRMED')";
    private const DISCOUNT_STATUS = "CASE WHEN m.hoat_dong = 0 THEN 'INACTIVE'
        WHEN m.han_su_dung <= UTC_TIMESTAMP(6) THEN 'EXPIRED' ELSE 'ACTIVE' END";

    public const SCREENING_LABELS = ['soon' => 'Sắp chiếu', 'now' => 'Đang chiếu',
        'ended' => 'Đã kết thúc', 'unknown' => 'Chưa xác định'];
    public const SEAT_TYPES = ['STANDARD' => 'Ghế thường', 'VIP' => 'Ghế VIP', 'COUPLE' => 'Ghế đôi'];
    public const METHODS = PaymentMode::MANUAL_METHODS + ['MOCK' => 'Mô phỏng', 'INTERNAL' => 'Nội bộ (0 ₫)'];
    public const DISCOUNT_TYPES = ['FIXED' => 'Theo số tiền', 'PERCENT' => 'Theo phần trăm'];

    public function definition(string $key): array
    {
        $table = match ($key) {
            'movies' => $this->movies(),
            'categories' => $this->categories(),
            'rooms' => $this->rooms(),
            'seats' => $this->seats(),
            'showtimes' => $this->showtimes(),
            'combos' => $this->combos(),
            'discounts' => $this->discounts(),
            'bookings' => $this->bookings(),
            'payments' => $this->payments(),
            'tickets' => $this->tickets(),
            'users' => $this->users(),
        };
        return $table + ['key' => $key];
    }

    public function movieCounts(): array
    {
        $counts = ['total' => 0, 'now' => 0, 'soon' => 0, 'ended' => 0, 'unknown' => 0];
        foreach ($this->query('SELECT ' . self::SCREENING . ' AS screening, COUNT(*) AS count FROM PHIM p GROUP BY screening') as $row) {
            $counts[$row['screening']] = (int) $row['count'];
            $counts['total'] += (int) $row['count'];
        }
        return $counts;
    }

    public function alerts(): array
    {
        $counts = $this->query('SELECT (SELECT COUNT(*) FROM PHIM p WHERE ' . self::ENDING . ') AS ending,
            (SELECT COUNT(*) FROM PHIM p WHERE ' . self::UNSCHEDULED . ') AS unscheduled,
            (SELECT COUNT(*) FROM MA_GIAM_GIA m WHERE ' . self::DISCOUNT_ENDING . ') AS expiry,
            (SELECT COUNT(*) FROM SUAT_CHIEU s WHERE ' . self::SHOWTIME_SOON . ') AS upcoming')->fetch();
        return [
            ['Phim kết thúc trong 7 ngày', $counts['ending'], '/admin/movies?alert=ending'],
            ['Phim công bố chưa có suất tương lai', $counts['unscheduled'], '/admin/movies?alert=unscheduled'],
            ['Mã giảm giá hết hạn trong 7 ngày', $counts['expiry'], '/admin/discounts?alert=expiry'],
            ['Suất chiếu trong 24 giờ tới', $counts['upcoming'], '/admin/showtimes?alert=upcoming'],
        ];
    }

    private function movies(): array
    {
        $category = $this->options('SELECT ma_the_loai, ten_the_loai FROM THE_LOAI ORDER BY ten_the_loai');
        return [
            'title' => 'Quản lý phim', 'create' => 'Thêm phim', 'from' => 'PHIM p', 'total' => 'PHIM',
            'default' => 'release', 'direction' => 'desc', 'export' => true, 'searchLabel' => 'Tên hoặc mã phim',
            'search' => ['p.ten_phim', 'p.ma_phim'],
            'columns' => [
                'id' => ['Mã phim', 'p.ma_phim', 'id'], 'poster' => ['Poster', 'p.poster', 'poster'],
                'name' => ['Tên phim', 'p.ten_phim', 'title'],
                'genres' => ['Thể loại', '(SELECT MIN(t.ten_the_loai) FROM PHIM_THE_LOAI l
                    JOIN THE_LOAI t USING (ma_the_loai) WHERE l.ma_phim = p.ma_phim)'],
                'duration' => ['Thời lượng', 'p.thoi_luong', 'minutes'], 'age' => ['Giới hạn tuổi', 'p.gioi_han_tuoi', 'age'],
                'release' => ['Ngày công chiếu', 'p.ngay_khoi_chieu', 'date'], 'end' => ['Ngày kết thúc', 'p.ngay_ket_thuc', 'date'],
                'screening' => ['Trạng thái chiếu', self::SCREENING, 'screening'],
                'status' => ['Trạng thái công bố', 'p.trang_thai', 'badge'],
            ],
            'filters' => [
                'category' => ['Thể loại', $category, 'EXISTS (SELECT 1 FROM PHIM_THE_LOAI f WHERE f.ma_phim = p.ma_phim AND f.ma_the_loai = CAST(? AS UNSIGNED))'],
                'status' => ['Công bố', CatalogEditor::STATUSES, 'p.trang_thai = ?'],
                'screening' => ['Trạng thái chiếu', self::SCREENING_LABELS, '(' . self::SCREENING . ') = ?'],
                'release_from' => ['Công chiếu từ', 'date', 'p.ngay_khoi_chieu >= ?'],
                'release_to' => ['Công chiếu đến', 'date', 'p.ngay_khoi_chieu <= ?'],
                'end_from' => ['Kết thúc từ', 'date', 'p.ngay_ket_thuc >= ?'],
                'end_to' => ['Kết thúc đến', 'date', 'p.ngay_ket_thuc <= ?'],
                'alert' => ['Cảnh báo', ['ending' => 'Sắp kết thúc', 'unscheduled' => 'Chưa có suất tương lai'],
                    ['ending' => self::ENDING, 'unscheduled' => self::UNSCHEDULED]],
            ],
        ];
    }

    private function categories(): array
    {
        return [
            'title' => 'Quản lý thể loại', 'create' => 'Thêm thể loại', 'from' => 'THE_LOAI t', 'total' => 'THE_LOAI',
            'default' => 'name', 'export' => true, 'searchLabel' => 'Tên hoặc mã thể loại', 'search' => ['t.ten_the_loai', 't.ma_the_loai'],
            'columns' => ['id' => ['Mã thể loại', 't.ma_the_loai', 'id'], 'name' => ['Tên thể loại', 't.ten_the_loai', 'title'],
                'count' => ['Số lượng phim', '(SELECT COUNT(*) FROM PHIM_THE_LOAI l WHERE l.ma_the_loai = t.ma_the_loai)', 'number']],
        ];
    }

    private function rooms(): array
    {
        return [
            'title' => 'Quản lý phòng chiếu', 'create' => 'Thêm phòng', 'from' => 'PHONG_CHIEU r', 'total' => 'PHONG_CHIEU',
            'default' => 'name', 'export' => true, 'searchLabel' => 'Tên hoặc mã phòng', 'search' => ['r.ten_phong', 'r.ma_phong'],
            'columns' => [
                'id' => ['Mã phòng', 'r.ma_phong', 'id'], 'name' => ['Tên phòng', 'r.ten_phong', 'title'],
                'capacity' => ['Sức chứa', '(SELECT COUNT(*) FROM GHE g WHERE g.ma_phong = r.ma_phong)', 'number'],
                'types' => ['Số ghế theo loại', null, 'seat-types'], 'status' => ['Trạng thái', 'r.trang_thai', 'badge'],
            ],
            'extra' => ['open_count' => ['', "(SELECT COUNT(*) FROM SUAT_CHIEU s WHERE s.ma_phong = r.ma_phong
                AND s.trang_thai = 'OPEN' AND s.gio_bat_dau > UTC_TIMESTAMP(6))"]],
            'filters' => ['status' => ['Trạng thái', Exhibition::ROOM_STATUSES, 'r.trang_thai = ?']],
            'description' => 'Sức chứa tính theo số ghế đã cấu hình trong phòng.',
        ];
    }

    private function seats(): array
    {
        $types = $this->query('SELECT DISTINCT loai_ghe FROM GHE ORDER BY loai_ghe')->fetchAll(\PDO::FETCH_COLUMN);
        return [
            'title' => 'Quản lý ghế', 'from' => 'GHE g JOIN PHONG_CHIEU r USING (ma_phong)', 'total' => 'GHE',
            'default' => 'row', 'export' => true, 'searchLabel' => 'Vị trí, phòng hoặc mã ghế',
            'search' => ["CONCAT(g.hang_ghe, g.so_ghe)", 'r.ten_phong', 'g.ma_ghe'],
            'columns' => [
                'id' => ['Mã ghế', 'g.ma_ghe', 'id'], 'room' => ['Phòng chiếu', 'r.ten_phong'],
                'row' => ['Hàng ghế', 'g.hang_ghe', 'title'], 'number' => ['Số ghế', 'g.so_ghe', 'number'],
                'type' => ['Loại ghế', 'g.loai_ghe', 'seat-type'], 'status' => ['Trạng thái cấu hình', self::SEAT_HISTORY, 'seat-state'],
            ],
            'extra' => ['room_id' => ['', 'g.ma_phong']],
            'filters' => ['room' => ['Phòng chiếu', $this->roomOptions(), 'g.ma_phong = CAST(? AS UNSIGNED)'],
                'type' => ['Loại ghế', self::SEAT_TYPES + array_combine($types, $types), 'g.loai_ghe = ?'],
                'status' => ['Trạng thái cấu hình', ['0' => 'Có thể chỉnh sửa', '1' => 'Có lịch sử đặt'], self::SEAT_HISTORY . ' = ?']],
            'description' => 'Trạng thái cấu hình phản ánh lịch sử đặt ghế của phòng. Giữ ghế và bán vé được quản lý theo từng suất chiếu.',
        ];
    }

    private function showtimes(): array
    {
        return [
            'title' => 'Quản lý suất chiếu', 'create' => 'Thêm suất chiếu', 'total' => 'SUAT_CHIEU',
            'from' => 'SUAT_CHIEU s JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong)',
            'default' => 'start', 'direction' => 'desc', 'export' => true, 'searchLabel' => 'Phim, phòng hoặc mã suất',
            'search' => ['p.ten_phim', 'r.ten_phong', 's.ma_suat'],
            'columns' => [
                'id' => ['Mã suất', 's.ma_suat', 'id'], 'movie' => ['Tên phim', 'p.ten_phim', 'title'],
                'room' => ['Phòng', 'r.ten_phong'], 'day' => ['Ngày chiếu', 'DATE(s.gio_bat_dau + INTERVAL 7 HOUR)', 'date'],
                'start' => ['Giờ bắt đầu', 's.gio_bat_dau', 'time'], 'end' => ['Giờ kết thúc', 's.gio_ket_thuc', 'end-time'],
                'format' => ['Định dạng', 's.dinh_dang'], 'price' => ['Giá vé', 's.gia_ve', 'money'],
                'status' => ['Trạng thái', 's.trang_thai', 'badge'],
            ],
            'filters' => ['movie' => ['Phim', $this->options('SELECT ma_phim, ten_phim FROM PHIM ORDER BY ten_phim'), 's.ma_phim = CAST(? AS UNSIGNED)'],
                'room' => ['Phòng', $this->roomOptions(), 's.ma_phong = CAST(? AS UNSIGNED)'],
                'from' => ['Ngày chiếu từ', 'utc-start', 's.gio_bat_dau >= ?'],
                'to' => ['Ngày chiếu đến', 'utc-end', 's.gio_bat_dau < ?'],
                'status' => ['Trạng thái', ExhibitionEditor::SHOWTIME_STATUSES, 's.trang_thai = ?'],
                'alert' => ['Cảnh báo', ['upcoming' => 'Trong 24 giờ tới'], ['upcoming' => self::SHOWTIME_SOON]]],
        ];
    }

    private function combos(): array
    {
        return [
            'title' => 'Quản lý combo', 'create' => 'Thêm combo', 'from' => 'COMBO c', 'total' => 'COMBO',
            'default' => 'name', 'export' => true, 'searchLabel' => 'Tên hoặc mã combo', 'search' => ['c.ten_combo', 'c.ma_combo'],
            'columns' => ['id' => ['Mã combo', 'c.ma_combo', 'id'], 'image' => ['Hình ảnh', 'c.hinh_anh', 'combo-image'],
                'name' => ['Tên combo', 'c.ten_combo', 'title'], 'price' => ['Giá bán', 'c.gia', 'money'],
                'status' => ['Trạng thái', "IF(c.hoat_dong = 1, 'ACTIVE', 'INACTIVE')", 'badge']],
            'extra' => ['description' => ['', 'c.mo_ta']],
            'filters' => ['status' => ['Trạng thái', ['ACTIVE' => 'Hoạt động', 'INACTIVE' => 'Ngừng hoạt động'],
                ['ACTIVE' => 'c.hoat_dong = 1', 'INACTIVE' => 'c.hoat_dong = 0']]],
        ];
    }

    private function discounts(): array
    {
        return [
            'title' => 'Quản lý mã giảm giá', 'create' => 'Thêm mã', 'from' => 'MA_GIAM_GIA m', 'total' => 'MA_GIAM_GIA',
            'default' => 'end', 'export' => true, 'searchLabel' => 'Mã giảm giá', 'search' => ['m.ma_code'],
            'columns' => [
                'code' => ['Mã giảm giá', 'm.ma_code', 'title'], 'type' => ['Loại giảm', 'm.loai_giam', 'discount-type'],
                'value' => ['Giá trị', 'm.gia_tri_giam', 'discount-value'], 'used' => ['Lượt sử dụng', self::DISCOUNT_USED, 'number'],
                'limit' => ['Giới hạn sử dụng', 'm.so_lan_toi_da', 'number'], 'start' => ['Ngày bắt đầu', null, 'untracked'],
                'end' => ['Ngày kết thúc', 'm.han_su_dung', 'datetime'], 'status' => ['Trạng thái', self::DISCOUNT_STATUS, 'badge'],
            ],
            'extra' => ['id' => ['', 'm.ma_giam_gia']],
            'filters' => ['type' => ['Loại giảm', self::DISCOUNT_TYPES, 'm.loai_giam = ?'],
                'status' => ['Trạng thái', ['ACTIVE' => 'Hoạt động', 'INACTIVE' => 'Ngừng hoạt động', 'EXPIRED' => 'Đã hết hạn'],
                    '(' . self::DISCOUNT_STATUS . ') = ?'],
                'alert' => ['Cảnh báo', ['expiry' => 'Sắp hết hạn'], ['expiry' => self::DISCOUNT_ENDING]]],
            'description' => 'Lượt sử dụng tính theo đơn đã xác nhận. Hệ thống áp dụng giới hạn cả với đơn còn giữ chỗ hợp lệ.',
        ];
    }

    private function bookings(): array
    {
        $name = 'COALESCE(o.nguoi_dat_ho_ten, u.ho_ten)';
        return [
            'title' => 'Đơn đặt vé', 'total' => 'DON_DAT_VE',
            'from' => 'DON_DAT_VE o JOIN NGUOI_DUNG u USING (ma_nguoi_dung) JOIN SUAT_CHIEU s USING (ma_suat) JOIN PHIM p USING (ma_phim)',
            'default' => 'placed', 'direction' => 'desc', 'searchLabel' => 'Mã đơn, khách hàng hoặc phim',
            'search' => ['o.ma_dat_ve', 'u.ho_ten', 'o.nguoi_dat_ho_ten', 'p.ten_phim'],
            'columns' => ['code' => ['Mã đơn', 'o.ma_dat_ve', 'code'], 'customer' => ['Khách hàng', $name, 'title'],
                'movie' => ['Phim', 'p.ten_phim'], 'showtime' => ['Suất chiếu', 's.gio_bat_dau', 'datetime'],
                'seats' => ['Số ghế', '(SELECT COUNT(*) FROM CHI_TIET_GHE d WHERE d.ma_don = o.ma_don)', 'number'],
                'amount' => ['Tổng tiền', 'o.tong_tien', 'money'], 'placed' => ['Thời gian đặt', 'o.ngay_tao', 'datetime'],
                'status' => ['Trạng thái', SalesOperations::ORDER_STATUS, 'badge']],
            'extra' => ['id' => ['', 'o.ma_don']],
            'filters' => ['status' => ['Trạng thái', ['HELD' => 'Đang giữ', 'CONFIRMED' => 'Đã xác nhận', 'EXPIRED' => 'Đã hết hạn',
                'CANCELLED' => 'Đã hủy', 'REFUNDED' => 'Đã hoàn tiền'], '(' . SalesOperations::ORDER_STATUS . ') = ?'],
                'from' => ['Ngày đặt từ', 'utc-start', 'o.ngay_tao >= ?'], 'to' => ['Ngày đặt đến', 'utc-end', 'o.ngay_tao < ?']],
        ];
    }

    private function payments(): array
    {
        $audit = PaymentMode::schemaReady();
        $at = $audit ? 'COALESCE(t.tao_luc, t.cap_nhat_luc)' : 't.cap_nhat_luc';
        $reviewed = $audit ? 'COALESCE(t.doi_soat_luc, t.ngay_thanh_toan)' : 't.ngay_thanh_toan';
        $actor = $audit ? 'reviewer.ho_ten' : 'NULL';
        $reference = $audit ? 't.ma_giao_dich_ngan_hang' : 'NULL';
        $status = "CASE WHEN t.trang_thai IN ('PENDING', 'FAILED') AND (o.trang_thai = 'EXPIRED'
            OR (o.trang_thai = 'HELD' AND o.giu_den <= UTC_TIMESTAMP(6))) THEN 'EXPIRED' ELSE t.trang_thai END";
        return [
            'title' => 'Thanh toán', 'total' => 'THANH_TOAN', 'from' => 'THANH_TOAN t JOIN DON_DAT_VE o USING (ma_don)
                JOIN NGUOI_DUNG u ON u.ma_nguoi_dung = o.ma_nguoi_dung JOIN SUAT_CHIEU s USING (ma_suat)
                JOIN PHIM p USING (ma_phim)' . ($audit ? ' LEFT JOIN NGUOI_DUNG reviewer ON reviewer.ma_nguoi_dung = t.nguoi_xac_nhan' : ''),
            'default' => 'at', 'direction' => 'desc', 'searchLabel' => 'Mã giao dịch, mã đơn, khách hàng hoặc phim',
            'search' => ['t.ma_thanh_toan', 'o.ma_dat_ve', 'o.nguoi_dat_ho_ten', 'u.ho_ten', 'p.ten_phim',
                ...($audit ? ['t.ma_giao_dich_ngan_hang'] : [])],
            'columns' => ['id' => ['Mã giao dịch', 't.ma_thanh_toan', 'id'], 'code' => ['Mã đơn', 'o.ma_dat_ve', 'code'],
                'customer' => ['Khách hàng', 'COALESCE(o.nguoi_dat_ho_ten, u.ho_ten)'], 'movie' => ['Phim', 'p.ten_phim'],
                'method' => ['Phương thức', 't.phuong_thuc', 'method'], 'amount' => ['Phải thu', 't.so_tien', 'money'],
                'received' => ['Thực nhận', 't.so_tien_nhan', 'money-null'], 'status' => ['Trạng thái', $status, 'badge'],
                'at' => ['Mốc tạo / ghi nhận', $at, 'datetime'], 'reviewed' => ['Xác nhận / đối soát', $reviewed, 'datetime-null'],
                'reviewer' => ['Người xác nhận', $actor], 'reference' => ['Mã giao dịch ngân hàng', $reference]],
            'filters' => ['method' => ['Phương thức', self::METHODS, 't.phuong_thuc = ?'],
                'status' => ['Trạng thái', ['PENDING' => 'Chờ xác nhận', 'SUCCESS' => 'Đã thanh toán', 'FAILED' => 'Thất bại',
                    'EXPIRED' => 'Hết hạn', 'REVIEW_REQUIRED' => 'Cần đối soát', 'REFUNDED' => 'Đã hoàn tiền'], "$status = ?"],
                'from' => ['Ngày giao dịch từ', 'utc-start', "$at >= ?"], 'to' => ['Ngày giao dịch đến', 'utc-end', "$at < ?"]],
            'description' => 'Theo dõi giao dịch, kiểm tra khoản thực nhận và đối soát các trường hợp lệch tiền hoặc hết hạn.',
        ];
    }

    private function tickets(): array
    {
        return [
            'title' => 'Quản lý vé', 'total' => 'VE_XEM_PHIM',
            'from' => 'VE_XEM_PHIM v JOIN DON_DAT_VE o USING (ma_don) JOIN SUAT_CHIEU s USING (ma_suat)
                JOIN PHIM p USING (ma_phim) JOIN PHONG_CHIEU r USING (ma_phong) JOIN GHE g ON g.ma_ghe = v.ma_ghe',
            'default' => 'issued', 'direction' => 'desc', 'searchLabel' => 'Mã vé, mã đơn hoặc phim',
            'search' => ['v.ma_ve', 'o.ma_dat_ve', 'p.ten_phim'],
            'columns' => ['id' => ['Mã vé', 'v.ma_ve', 'code'], 'code' => ['Mã đơn', 'o.ma_dat_ve', 'code'],
                'movie' => ['Tên phim', 'p.ten_phim', 'title'], 'room' => ['Phòng', 'r.ten_phong'],
                'showtime' => ['Ngày giờ chiếu', 's.gio_bat_dau', 'datetime'],
                'seat' => ['Ghế', 'CONCAT(g.hang_ghe, g.so_ghe)'], 'status' => ['Trạng thái sử dụng', 'v.trang_thai', 'badge']],
            'extra' => ['issued' => ['', 'v.ngay_phat_hanh']],
            'filters' => ['status' => ['Trạng thái sử dụng', ['ISSUED' => 'Đã phát hành', 'USED' => 'Đã sử dụng',
                'VOID' => 'Đã vô hiệu'], 'v.trang_thai = ?']],
        ];
    }

    private function users(): array
    {
        return [
            'title' => 'Quản lý người dùng', 'from' => 'NGUOI_DUNG u', 'total' => 'NGUOI_DUNG',
            'default' => 'name', 'searchLabel' => 'Họ tên, email hoặc mã người dùng',
            'search' => ['u.ho_ten', 'u.email', 'u.ma_nguoi_dung'],
            'columns' => ['id' => ['Mã người dùng', 'u.ma_nguoi_dung', 'id'], 'avatar' => ['Avatar', null, 'avatar'],
                'name' => ['Họ tên', 'u.ho_ten', 'title'], 'email' => ['Email', 'u.email'], 'role' => ['Vai trò', 'u.vai_tro', 'role'],
                'status' => ['Trạng thái tài khoản', "IF(u.bi_khoa = 1, 'LOCKED', 'ACTIVE')", 'badge']],
            'filters' => ['role' => ['Vai trò', ['ADMIN' => 'Quản trị viên', 'CUSTOMER' => 'Khách hàng'], 'u.vai_tro = ?'],
                'status' => ['Trạng thái tài khoản', ['ACTIVE' => 'Hoạt động', 'LOCKED' => 'Đã khóa'],
                    ['ACTIVE' => 'u.bi_khoa = 0', 'LOCKED' => 'u.bi_khoa = 1']]],
        ];
    }

    public function seatCounts(array $rooms): array
    {
        if ($rooms === []) {
            return [];
        }
        $params = implode(', ', array_fill(0, count($rooms), 'CAST(? AS UNSIGNED)'));
        $counts = [];
        foreach ($this->query("SELECT ma_phong, loai_ghe, COUNT(*) AS count FROM GHE WHERE ma_phong IN ($params)
            GROUP BY ma_phong, loai_ghe ORDER BY loai_ghe", $rooms) as $row) {
            $counts[$row['ma_phong']][$row['loai_ghe']] = $row['count'];
        }
        return $counts;
    }

    private function roomOptions(): array
    {
        return $this->options('SELECT ma_phong, ten_phong FROM PHONG_CHIEU ORDER BY ten_phong');
    }

    private function options(string $sql): array
    {
        return $this->query($sql)->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
