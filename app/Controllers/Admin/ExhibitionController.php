<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\UnsignedId;
use App\Models\Exhibition\Exhibition;
use App\Services\Exhibition\ExhibitionEditor;

final class ExhibitionController extends AdminController
{
    public function __construct(
        private readonly Exhibition $exhibition = new Exhibition(),
        private readonly ExhibitionEditor $editor = new ExhibitionEditor(),
    ) {
    }

    public function rooms(): Response
    {
        return $this->admin('admin/exhibition/rooms', [
            'title' => 'Quản lý phòng chiếu', 'rooms' => $this->exhibition->rooms(),
        ]);
    }

    public function closeSales(Request $request): Response
    {
        try {
            $count = $this->editor->closeRoomSales($this->id($request));
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        }
        return $this->saved('/admin/rooms', "Đã đóng bán $count suất chiếu tương lai của phòng.");
    }

    public function seatRooms(): Response
    {
        return $this->admin('admin/exhibition/seat-rooms', [
            'title' => 'Quản lý ghế', 'rooms' => $this->exhibition->rooms(),
        ]);
    }

    public function room(Request $request): Response
    {
        $id = $request->parameter('id');
        if ($id !== null && !UnsignedId::valid($id)) {
            return Response::error(404);
        }
        $values = $id === null
            ? ['so_hang' => '8', 'so_ghe_moi_hang' => '12', 'trang_thai' => 'ACTIVE']
            : $this->exhibition->room($id);
        if ($values === null) {
            return Response::error(404);
        }
        if ($request->method === 'POST') {
            try {
                $this->editor->saveRoom($id, $request->all());
            } catch (\OutOfBoundsException) {
                return Response::error(404);
            } catch (\InvalidArgumentException|\DomainException $problem) {
                return $this->roomForm($id, $request->all(), $problem->getMessage(), 422);
            }
            return $this->saved('/admin/rooms', $id === null ? 'Đã thêm phòng chiếu.' : 'Đã cập nhật phòng chiếu.');
        }
        return $this->roomForm($id, $values);
    }

    public function deleteRoom(Request $request): Response
    {
        $id = $this->id($request);
        $room = $this->exhibition->room($id);
        if ($room === null) {
            return Response::error(404);
        }
        $data = ['title' => 'Xóa phòng chiếu', 'itemName' => $room['ten_phong'],
            'action' => '/admin/rooms/' . $id . '/delete', 'back' => '/admin/rooms'];
        if ($request->method !== 'POST') {
            return $this->admin('admin/confirm-delete', $data);
        }
        try {
            $this->editor->deleteRoom($id);
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $problem) {
            return $this->admin('admin/confirm-delete', $data + ['problem' => $problem->getMessage()], 409);
        }
        return $this->saved('/admin/rooms', 'Đã xóa phòng chiếu.');
    }

    public function seats(Request $request): Response
    {
        $roomId = $request->parameter('room');
        if (!UnsignedId::valid($roomId)) {
            return Response::error(404);
        }
        $room = $this->exhibition->room($roomId);
        if ($room === null) {
            return Response::error(404);
        }
        return $this->admin('admin/exhibition/seats', [
            'title' => 'Sơ đồ ghế · ' . $room['ten_phong'], 'room' => $room,
            'seats' => $this->exhibition->seats($roomId),
        ]);
    }

    public function seat(Request $request): Response
    {
        $roomId = $request->parameter('room');
        $id = $request->parameter('id');
        if (!UnsignedId::valid($roomId) || ($id !== null && !UnsignedId::valid($id))) {
            return Response::error(404);
        }
        $room = $this->exhibition->room($roomId);
        $values = $id === null ? ['ma_phong' => $roomId, 'hang_ghe' => '', 'so_ghe' => '', 'loai_ghe' => 'STANDARD']
            : $this->exhibition->seat($id);
        if ($room === null || $values === null || ($id !== null && (string) $values['ma_phong'] !== $roomId)) {
            return Response::error(404);
        }
        if ($request->method === 'POST') {
            try {
                $this->editor->saveSeat($id, array_merge($request->all(), ['ma_phong' => $roomId]));
            } catch (\OutOfBoundsException) {
                return Response::error(404);
            } catch (\DomainException $problem) {
                return $this->seatForm($room, $id, $request->all(), $problem->getMessage(), 409);
            } catch (\InvalidArgumentException $problem) {
                return $this->seatForm($room, $id, $request->all(), $problem->getMessage(), 422);
            }
            return $this->saved('/admin/rooms/' . $roomId . '/seats', $id === null ? 'Đã thêm ghế.' : 'Đã cập nhật ghế.');
        }
        return $this->seatForm($room, $id, $values);
    }

    public function deleteSeat(Request $request): Response
    {
        $roomId = $request->parameter('room');
        $id = $request->parameter('id');
        if (!UnsignedId::valid($roomId) || !UnsignedId::valid($id)) {
            return Response::error(404);
        }
        $seat = $this->exhibition->seat($id);
        if ($seat === null || (string) $seat['ma_phong'] !== $roomId) {
            return Response::error(404);
        }
        $data = ['title' => 'Xóa ghế', 'itemName' => $seat['hang_ghe'] . $seat['so_ghe'],
            'action' => '/admin/rooms/' . $roomId . '/seats/' . $id . '/delete',
            'back' => '/admin/rooms/' . $roomId . '/seats'];
        if ($request->method !== 'POST') {
            return $this->admin('admin/confirm-delete', $data);
        }
        try {
            $this->editor->deleteSeat($id, $roomId);
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $problem) {
            return $this->admin('admin/confirm-delete', $data + ['problem' => $problem->getMessage()], 409);
        }
        return $this->saved($data['back'], 'Đã xóa ghế.');
    }

    public function showtimes(): Response
    {
        return $this->admin('admin/exhibition/showtimes', [
            'title' => 'Quản lý suất chiếu', 'showtimes' => $this->exhibition->showtimes(),
        ]);
    }

    public function showtime(Request $request): Response
    {
        $id = $request->parameter('id');
        if ($id !== null && !UnsignedId::valid($id)) {
            return Response::error(404);
        }
        $values = $id === null ? ['trang_thai' => 'DRAFT', 'dinh_dang' => '2D', 'gia_ve' => '90000']
            : $this->exhibition->showtime($id);
        if ($values === null) {
            return Response::error(404);
        }
        if ($request->method === 'POST') {
            try {
                $this->editor->saveShowtime($id, $request->all());
            } catch (\OutOfBoundsException) {
                return Response::error(404);
            } catch (\DomainException $problem) {
                return $this->showtimeForm($id, $request->all(), $problem->getMessage(), 409);
            } catch (\InvalidArgumentException $problem) {
                return $this->showtimeForm($id, $request->all(), $problem->getMessage(), 422);
            }
            return $this->saved('/admin/showtimes', $id === null ? 'Đã thêm suất chiếu.' : 'Đã cập nhật suất chiếu.');
        }
        if ($id !== null) {
            $values['gio_bat_dau'] = $this->localInput($values['gio_bat_dau']);
        }
        return $this->showtimeForm($id, $values);
    }

    public function deleteShowtime(Request $request): Response
    {
        $id = $this->id($request);
        $showtime = $this->exhibition->showtime($id);
        if ($showtime === null) {
            return Response::error(404);
        }
        $data = ['title' => 'Xóa suất chiếu', 'itemName' => $showtime['ten_phim'] . ' · ' . $showtime['gio_bat_dau'],
            'action' => '/admin/showtimes/' . $id . '/delete', 'back' => '/admin/showtimes'];
        if ($request->method !== 'POST') {
            return $this->admin('admin/confirm-delete', $data);
        }
        try {
            $this->editor->deleteShowtime($id);
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $problem) {
            return $this->admin('admin/confirm-delete', $data + ['problem' => $problem->getMessage()], 409);
        }
        return $this->saved('/admin/showtimes', 'Đã xóa suất chiếu.');
    }

    private function roomForm(?string $id, array $values, ?string $problem = null, int $status = 200): Response
    {
        return $this->admin('admin/exhibition/room-form', [
            'title' => $id === null ? 'Thêm phòng chiếu' : 'Sửa phòng chiếu',
            'action' => $id === null ? '/admin/rooms/new' : '/admin/rooms/' . $id . '/edit',
            'values' => $values, 'problem' => $problem,
        ], $status);
    }

    private function seatForm(array $room, ?string $id, array $values, ?string $problem = null, int $status = 200): Response
    {
        return $this->admin('admin/exhibition/seat-form', [
            'title' => $id === null ? 'Thêm ghế' : 'Sửa ghế',
            'action' => $id === null
                ? '/admin/rooms/' . $room['ma_phong'] . '/seats/new'
                : '/admin/rooms/' . $room['ma_phong'] . '/seats/' . $id . '/edit',
            'room' => $room, 'values' => $values, 'problem' => $problem,
        ], $status);
    }

    private function showtimeForm(?string $id, array $values, ?string $problem = null, int $status = 200): Response
    {
        return $this->admin('admin/exhibition/showtime-form', [
            'title' => $id === null ? 'Thêm suất chiếu' : 'Sửa suất chiếu',
            'action' => $id === null ? '/admin/showtimes/new' : '/admin/showtimes/' . $id . '/edit',
            'values' => $values, 'movies' => $this->exhibition->movies(), 'rooms' => $this->exhibition->rooms(),
            'problem' => $problem, 'creating' => $id === null,
        ], $status);
    }

    private function localInput(string $datetime): string
    {
        return (new \DateTimeImmutable($datetime, new \DateTimeZone('UTC')))
            ->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d\TH:i:s');
    }
}
