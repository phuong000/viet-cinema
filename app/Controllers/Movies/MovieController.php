<?php
declare(strict_types=1);

namespace App\Controllers\Movies;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\UnsignedId;
use App\Models\Movies\Category;
use App\Models\Movies\Movie;
use App\Services\Movies\PosterStorage;

final class MovieController extends Controller
{
    public function __construct(
        private readonly Movie $movies = new Movie(),
        private readonly Category $categories = new Category(),
        private readonly PosterStorage $posters = new PosterStorage(),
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
        $configured = (bool) getenv('DB_DSN');
        $listing = $configured
            ? $this->movies->page($search, $category === '' ? null : $category, (int) $request->input('page', '1'), true)
            : ['movies' => [], 'page' => 1, 'pages' => 1, 'total' => 0];

        return $this->view('movies/index', $listing + [
            'title' => 'Khám phá phim', 'search' => $search, 'category' => $category,
            'categories' => $configured ? $this->categories->all() : [],
        ]);
    }

    public function show(Request $request): Response
    {
        $id = $request->parameter('id');
        $movie = UnsignedId::valid($id) && getenv('DB_DSN') ? $this->movies->find($id, public: true) : null;
        if ($movie === null) {
            return Response::error(404);
        }

        return $this->view('movies/show', [
            'title' => $movie['ten_phim'], 'movie' => $movie, 'categories' => $this->movies->categories($id),
        ]);
    }

    public function poster(Request $request): Response
    {
        $name = $request->parameter('name');
        if (PosterStorage::url($name) === null || !getenv('DB_DSN') || !$this->movies->referencesPoster($name, public: true)) {
            return Response::error(404);
        }
        $poster = $this->posters->read($name);
        if ($poster === null) {
            return Response::error(404);
        }
        return new Response($poster['body'], 200, [
            'Content-Type' => $poster['mime'], 'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function showtimes(): Response
    {
        return $this->view('movies/showtimes', ['title' => 'Lịch chiếu']);
    }
}
