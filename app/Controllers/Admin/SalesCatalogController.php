<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Booking\SalesCatalog;
use App\Services\Booking\SalesCatalogEditor;

final class SalesCatalogController extends AdminController
{
    private const TITLES = ['combos' => 'Combo', 'discounts' => 'Mã giảm giá'];

    public function __construct(
        private readonly string $resource,
        private readonly SalesCatalog $catalog = new SalesCatalog(),
        private readonly SalesCatalogEditor $editor = new SalesCatalogEditor(),
    ) {
    }

    public function create(Request $request): Response
    {
        return $this->form($request, null, ['hoat_dong' => $this->resource === 'combos' ? 1 : 0]);
    }

    public function edit(Request $request): Response
    {
        $id = $this->id($request);
        $values = $this->catalog->find($this->resource, $id);
        if ($values === null) {
            return Response::error(404);
        }
        if ($this->resource === 'discounts') {
            $values['han_su_dung'] = (new \DateTimeImmutable($values['han_su_dung'], new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d\TH:i');
            if ($values['loai_giam'] === 'FIXED') {
                $values['gia_tri_giam'] = (string) (int) $values['gia_tri_giam'];
            }
        }
        return $this->form($request, $id, $values);
    }

    public function delete(Request $request): Response
    {
        $id = $this->id($request);
        $item = $this->catalog->find($this->resource, $id);
        if ($item === null) {
            return Response::error(404);
        }
        $base = '/admin/' . $this->resource;
        $data = ['title' => 'Xóa ' . self::TITLES[$this->resource],
            'itemName' => $item['ten_combo'] ?? $item['ma_code'], 'action' => "$base/$id/delete", 'back' => $base];
        if ($request->method === 'POST') {
            try {
                $this->editor->delete($this->resource, $id);
                return $this->saved($base, 'Đã xóa.');
            } catch (\DomainException $problem) {
                return $this->admin('admin/confirm-delete', $data + ['problem' => $problem->getMessage()], 409);
            }
        }
        return $this->admin('admin/confirm-delete', $data);
    }

    private function form(Request $request, ?string $id, array $values): Response
    {
        $base = '/admin/' . $this->resource;
        $data = ['title' => ($id === null ? 'Thêm ' : 'Sửa ') . self::TITLES[$this->resource],
            'resource' => $this->resource, 'action' => $id === null ? "$base/new" : "$base/$id/edit", 'back' => $base];
        if ($request->method === 'POST') {
            try {
                $this->editor->save($this->resource, $id, $request->all());
                return $this->saved($base, 'Đã lưu.');
            } catch (\InvalidArgumentException|\DomainException $problem) {
                return $this->admin('admin/sales/catalog-form', $data + [
                    'values' => $request->all(), 'problem' => $problem->getMessage(),
                ], 422, $this->resource === 'combos');
            }
        }
        return $this->admin('admin/sales/catalog-form', $data + ['values' => $values, 'problem' => null],
            200, $this->resource === 'combos');
    }
}
