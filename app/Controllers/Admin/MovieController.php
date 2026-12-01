<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\UnsignedId;
use App\Models\Movies\Category;
use App\Models\Movies\Movie;
use App\Services\Movies\CatalogEditor;

final class MovieController extends AdminController
{
    public function __construct(
        private readonly Movie $movies = new Movie(),
        private readonly Category $categories = new Category(),
        private readonly CatalogEditor $editor = new CatalogEditor(),
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim($request->input('q'));
        $category = $request->input('category');
        if (preg_match('/\A.{0,100}\z/us', $search) !== 1
            || ($category !== '' && !UnsignedId::valid($category))) {
            return Response::error(400);
        }

        $listing = $this->movies->page($search, $category === '' ? null : $category, (int) $request->input('page', '1'), false);
        return $this->admin('admin/movies/index', $listing + [
            'title' => 'Quản lý phim', 'search' => $search, 'category' => $category,
            'categories' => $this->categories->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        if ($request->method === 'POST') {
            return $this->save(null, $request->all());
        }

        return $this->form(null, ['trang_thai' => 'DRAFT']);
    }

    public function edit(Request $request): Response
    {
        $id = $this->id($request);
        if ($request->method === 'POST') {
            return $this->save($id, $request->all());
        }

        $movie = $this->movies->find($id);
        if ($movie === null) {
            return Response::error(404);
        }
        $movie['categories'] = array_map('strval', array_column($this->movies->categories($id), 'ma_the_loai'));
        return $this->form($id, $movie);
    }

    public function delete(Request $request): Response
    {
        $id = $this->id($request);
        $movie = $this->movies->find($id);
        if ($movie === null) {
            return Response::error(404);
        }
        $data = ['title' => 'Xóa phim', 'itemName' => $movie['ten_phim'],
            'action' => '/admin/movies/' . $id . '/delete', 'back' => '/admin/movies'];

        if ($request->method !== 'POST') {
            return $this->admin('admin/confirm-delete', $data);
        }
        try {
            $this->editor->deleteMovie($id);
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        } catch (\DomainException $conflict) {
            return $this->admin('admin/confirm-delete', $data + ['problem' => $conflict->getMessage()], 409);
        }

        return $this->saved('/admin/movies', 'Đã xóa phim.');
    }

    private function save(?string $id, array $input): Response
    {
        try {
            $saved = $this->editor->saveMovie($id, $input, $_FILES['poster'] ?? null);
        } catch (\InvalidArgumentException $invalid) {
            return $this->form($id, $input, $invalid->getMessage());
        } catch (\OutOfBoundsException) {
            return Response::error(404);
        }

        return $this->saved('/admin/movies/' . $saved . '/edit', $id === null ? 'Đã thêm phim.' : 'Đã cập nhật phim.');
    }

    private function form(?string $id, array $values, ?string $problem = null): Response
    {
        return $this->admin('admin/movies/form', [
            'title' => $id === null ? 'Thêm phim' : 'Sửa phim',
            'action' => $id === null ? '/admin/movies' : '/admin/movies/' . $id . '/edit',
            'values' => $values, 'categories' => $this->categories->all(), 'problem' => $problem,
        ], $problem === null ? 200 : 422);
    }
}
