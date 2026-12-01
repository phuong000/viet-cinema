<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Movies\Category;
use App\Services\Movies\CatalogEditor;

final class CategoryController extends AdminController
{
    public function __construct(
        private readonly Category $categories = new Category(),
        private readonly CatalogEditor $editor = new CatalogEditor(),
    ) {
    }

    public function index(): Response
    {
        return $this->admin('admin/categories/index', [
            'title' => 'Quản lý thể loại', 'categories' => $this->categories->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        if ($request->method === 'POST') {
            return $this->save(null, $request->all());
        }

        return $this->form(null, '');
    }

    public function edit(Request $request): Response
    {
        $id = $this->id($request);
        if ($request->method === 'POST') {
            return $this->save($id, $request->all());
        }

        $category = $this->categories->find($id);
        return $category === null ? Response::error(404) : $this->form($id, $category['ten_the_loai']);
    }

    public function delete(Request $request): Response
    {
        $id = $this->id($request);
        $category = $this->categories->find($id);
        if ($category === null) {
            return Response::error(404);
        }
        $data = ['title' => 'Xóa thể loại', 'itemName' => $category['ten_the_loai'],
            'action' => '/admin/categories/' . $id . '/delete', 'back' => '/admin/categories'];
        if ($request->method !== 'POST') {
            return $this->admin('admin/confirm-delete', $data);
        }
        try {
            $this->editor->deleteCategory($id);
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $conflict) {
            return $this->admin('admin/confirm-delete', $data + ['problem' => $conflict->getMessage()], 409);
        }

        return $this->saved('/admin/categories', 'Đã xóa thể loại.');
    }

    private function save(?string $id, array $input): Response
    {
        try {
            $this->editor->saveCategory($id, $input);
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\InvalidArgumentException $invalid) {
            $name = $input['ten_the_loai'] ?? '';
            return $this->form($id, is_string($name) ? $name : '', $invalid->getMessage());
        }

        return $this->saved('/admin/categories', $id === null ? 'Đã thêm thể loại.' : 'Đã cập nhật thể loại.');
    }

    private function form(?string $id, string $name, ?string $problem = null): Response
    {
        return $this->admin('admin/categories/form', [
            'title' => $id === null ? 'Thêm thể loại' : 'Sửa thể loại',
            'action' => $id === null ? '/admin/categories' : '/admin/categories/' . $id . '/edit',
            'name' => $name, 'problem' => $problem,
        ], $problem === null ? 200 : 422);
    }
}
