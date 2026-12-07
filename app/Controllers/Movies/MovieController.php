<?php
declare(strict_types=1);

namespace App\Controllers\Movies;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\CinemaDates;
use App\Helpers\ShowtimeSchedule;
use App\Helpers\UnsignedId;
use App\Models\Movies\Category;
use App\Models\Exhibition\Exhibition;
use App\Models\Movies\Movie;
use App\Models\Movies\PremiumCollections;
use App\Helpers\PremiumArtwork;
use App\Services\Movies\PosterStorage;
use App\Services\Auth\SessionAccess;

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
        $screening = $request->input('status');
        $filters = [];
        foreach (['age', 'release_from', 'release_to', 'rating', 'sort', 'collection', 'top'] as $key) {
            $value = $request->input($key);
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }
        if (preg_match('/\A.{0,100}\z/us', $search) !== 1
            || ($screening !== '' && !isset(Movie::SCREENING_STATUSES[$screening]))
            || ($category !== '' && !UnsignedId::valid($category))
            || (isset($filters['age']) && (preg_match('/\A[0-9]{1,3}\z/D', $filters['age']) !== 1 || (int) $filters['age'] > 255))
            || (isset($filters['sort']) && !isset(Movie::SORTS[$filters['sort']]))
            || (isset($filters['rating']) && !in_array($filters['rating'], ['1', '2', '3', '4', '5'], true))
            || (isset($filters['release_from']) && CinemaDates::date($filters['release_from']) === null)
            || (isset($filters['release_to']) && CinemaDates::date($filters['release_to']) === null)) {
            return Response::error(400);
        }
        $configured = (bool) getenv('DB_DSN');
        $categories = $configured ? $this->categories->all() : [];
        $collections = PremiumCollections::resolve($categories);
        $collection = $filters['collection'] ?? '';
        $top = $filters['top'] ?? '';
        if (($collection !== '' && !isset($collections[$collection])) || ($top !== '' && $top !== '1')) {
            return Response::error(400);
        }
        $queryFilters = $filters;
        if ($collection !== '') {
            $queryFilters['collection_ids'] = $collections[$collection]['ids'];
        }
        $listing = $configured
            ? $this->movies->page($search, $category === '' ? null : $category, (int) $request->input('page', '1'), true, $screening, $queryFilters)
            : ['movies' => [], 'page' => 1, 'pages' => 1, 'total' => 0];
        $choices = $configured ? (new Exhibition())->publicShowtimeChoices() : [];

        return $this->view('movies/index', $listing + [
            'title' => 'Khám phá phim', 'search' => $search, 'category' => $category,
            'screening' => $screening, 'screeningStatuses' => Movie::SCREENING_STATUSES,
            'bookableMovies' => array_column($choices, 'ten_phim', 'ma_phim'),
            'formats' => array_column($choices, 'dinh_dang', 'ma_phim'),
            'categories' => $categories,
            'collectionLabel' => $collections[$collection]['label'] ?? ($top === '1' ? 'Phim bán chạy trong 30 ngày' : null),
            'filters' => $filters, 'ages' => $configured ? $this->movies->publicAges() : [],
            'hasRatings' => $configured && $this->movies->hasPublicRatings(),
        ]);
    }

    public function suggestions(Request $request): Response
    {
        $term = trim($request->input('q'));
        if (preg_match('/\A.{2,60}\z/us', $term) !== 1 || !getenv('DB_DSN')) {
            return Response::json(['items' => []]);
        }
        $matches = $this->movies->suggestions($term);
        $items = [];
        foreach ($matches['movies'] as $movie) {
            $items[] = ['label' => $movie['ten_phim'], 'kind' => 'Phim',
                'url' => '/movies/' . $movie['ma_phim'], 'image' => PremiumArtwork::portrait($movie) ?? PremiumArtwork::ICON];
        }
        foreach ($matches['genres'] as $genre) {
            $items[] = ['label' => $genre['ten_the_loai'], 'kind' => 'Thể loại',
                'url' => '/movies?category=' . $genre['ma_the_loai'], 'image' => null];
        }
        return Response::json(['items' => $items]);
    }

    public function show(Request $request): Response
    {
        $id = $request->parameter('id');
        $movie = UnsignedId::valid($id) && getenv('DB_DSN') ? $this->movies->find($id, public: true) : null;
        if ($movie === null) {
            return Response::error(404);
        }

        $exhibition = new Exhibition();
        $sort = $request->input('reviews', 'new');
        if (!in_array($sort, ['new', 'high', 'low'], true)) {
            return Response::error(400);
        }
        $requestedDay = $request->input('day');
        if ($requestedDay !== '' && CinemaDates::date($requestedDay) === null) {
            return Response::error(400);
        }
        $today = CinemaDates::today();
        $calendar = $this->schedule($exhibition, $today, $requestedDay ?: $today->format('Y-m-d'), ['movie' => $id]);
        $summary = $exhibition->reviewSummary($id);
        $user = (new SessionAccess())->currentUserId();
        return $this->view('movies/show', [
            'title' => $movie['ten_phim'], 'movie' => $movie, 'categories' => $this->movies->categories($id),
            'reviews' => $exhibition->movieReviews($id, $sort, (int) $request->input('page', '1'), (int) $summary['total']),
            'reviewSummary' => $summary, 'reviewSort' => $sort,
            'reviewOrder' => $user === null ? null : $exhibition->reviewOrder($id, $user),
            'calendar' => $calendar,
            'scheduleReturn' => ShowtimeSchedule::returnUrl($request->input('return'), $id),
            'scheduleQuery' => array_filter(['reviews' => $sort === 'new' ? '' : $sort, 'page' => $request->input('page'),
                'return' => ShowtimeSchedule::returnUrl($request->input('return'), $id) ?? '']),
            'selectedShowtime' => $request->input('selected'),
            'bookableMovies' => array_column($exhibition->publicShowtimeChoices(), 'ten_phim', 'ma_phim'),
            'related' => $this->movies->related($id),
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

    public function showtimes(Request $request): Response
    {
        $filters = [
            'movie' => $request->input('movie'),
            'q' => trim($request->input('q')),
            'genre' => $request->input('genre'),
            'time' => $request->input('time'),
            'format' => $request->input('format'),
            'open' => $request->input('open'),
        ];
        $today = CinemaDates::today();
        $requestedDay = $request->input('day');
        $day = $requestedDay ?: $today->format('Y-m-d');
        if (($filters['movie'] !== '' && !UnsignedId::valid($filters['movie']))
            || ($filters['genre'] !== '' && !UnsignedId::valid($filters['genre']))
            || preg_match('/\A.{0,100}\z/us', $filters['q']) !== 1
            || preg_match('/\A[^\p{C}]{0,40}\z/u', $filters['format']) !== 1
            || ($filters['open'] !== '' && $filters['open'] !== '1')
            || ($filters['time'] !== '' && !isset(ShowtimeSchedule::TIME_BANDS[$filters['time']]))
            || CinemaDates::date($day) === null) {
            return Response::error(400);
        }
        $exhibition = new Exhibition();
        $calendar = $this->schedule($exhibition, $today, $day, $filters);
        $selected = $request->input('showtime');
        $configured = (bool) getenv('DB_DSN');
        if ($configured && UnsignedId::valid($selected)) {
            $eligible = $calendar['showtimes'];
            if ($requestedDay === '') {
                $show = $exhibition->showtime($selected, public: true);
                if ($show !== null) {
                    $showDay = CinemaDates::local($show['gio_bat_dau'])->format('Y-m-d');
                    if ($showDay !== $day) {
                        $eligible = $this->schedule($exhibition, $today, $showDay, $filters)['showtimes'];
                    }
                }
            }
            foreach ($eligible as $showtime) {
                if ((string) $showtime['ma_suat'] === $selected && ShowtimeSchedule::onSale($showtime)) {
                    $return = ShowtimeSchedule::url('/showtimes', ['day' => CinemaDates::local($showtime['gio_bat_dau'])->format('Y-m-d'),
                        'selected' => $selected] + $filters);
                    return new Response('', 303, ['Location' => ShowtimeSchedule::url('/showtimes/' . $selected . '/seats', ['return' => $return])]);
                }
            }
        }

        $movies = array_column($calendar['showtimes'], null, 'ma_phim');
        return $this->view('movies/showtimes', [
            'title' => 'Lịch chiếu', 'calendar' => $calendar, 'filters' => $filters,
            'movies' => array_column($this->movies->withCategories(array_values($movies)), null, 'ma_phim'),
            'choices' => $configured ? array_filter($exhibition->movies(), static fn ($item) => $item['trang_thai'] === 'PUBLISHED') : [],
            'genres' => $configured ? $this->categories->all() : [],
            'selectedShowtime' => $request->input('selected'),
        ]);
    }

    private function schedule(Exhibition $exhibition, \DateTimeImmutable $today, string $day, array $filters): array
    {
        $days = ShowtimeSchedule::days($today);
        $todayKey = $today->format('Y-m-d');
        $rows = [];
        if (getenv('DB_DSN')) {
            $criteria = [$filters['movie'] ?? '', $filters['q'] ?? '', $filters['genre'] ?? ''];
            $rows = $exhibition->publicSchedule([CinemaDates::window($today)[0], CinemaDates::window(end($days))[1]], ...$criteria);
            if (!isset($days[$day]) && $day >= $todayKey) {
                $rows = array_merge($rows, $exhibition->publicSchedule(CinemaDates::window(CinemaDates::date($day)), ...$criteria));
            }
        }
        return ShowtimeSchedule::select($rows, $days, $day, $todayKey, $filters) + ['days' => $days, 'day' => $day, 'today' => $todayKey];
    }
}
