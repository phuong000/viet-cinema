<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Helpers\CinemaDates;
use App\Models\Exhibition\Exhibition;
use App\Models\Movies\Movie;
use App\Models\Movies\Category;
use App\Models\Movies\PremiumCollections;
use App\Helpers\PremiumArtwork;

final class HomeController extends Controller
{
    public function index(): Response
    {
        $catalog = new Movie();
        $exhibition = new Exhibition();
        $configured = (bool) getenv('DB_DSN');
        $now = $configured ? $catalog->featured('now') : [];
        $soon = $configured ? $catalog->featured('soon') : [];
        $ended = $configured ? $catalog->featured('ended') : [];
        $top = $configured ? $catalog->top() : [];
        $rated = $configured ? $catalog->page('', null, 1, true, '', ['sort' => 'rating', 'rating' => '4'])['movies'] : [];
        $collections = [];
        if ($configured) {
            $genres = (new Category())->all();
            $primary = PremiumCollections::primaryShelves($genres);
            $collections = PremiumCollections::rows(
                $primary ?: PremiumCollections::resolve($genres),
                $catalog->discovery(array_column($primary, 'category')),
                [...$now, ...$soon, ...$ended, ...$top, ...$rated]
            );
        }
        $slides = [...$now, ...$soon];
        usort($slides, static fn (array $a, array $b): int => PremiumArtwork::hero($a)['priority'] <=> PremiumArtwork::hero($b)['priority']);
        $slides = array_slice($slides, 0, 7);
        $quickMovies = [];
        $quickDays = [];
        $formats = [];
        $quickShows = $configured ? $exhibition->publicShowtimeChoices() : [];
        foreach ($quickShows as $show) {
            $id = (string) $show['ma_phim'];
            $quickMovies[$id] ??= $show['ten_phim'];
            $quickDays[$show['ngay_chieu']][$id] = true;
            $formats[$id] ??= $show['dinh_dang'];
        }
        return $this->view('home', [
            'title' => getenv('APP_NAME') ?: 'Viet Cinema',
            'home' => true, 'now' => $now, 'soon' => $soon, 'quickMovies' => $quickMovies, 'quickDays' => $quickDays,
            'ended' => $ended, 'topMovies' => $top, 'rated' => $rated, 'collections' => $collections, 'slides' => $slides,
            'todayShows' => $configured ? array_slice($exhibition->showtimes(true, null, CinemaDates::window(CinemaDates::today())), 0, 5) : [],
            'recentReviews' => $configured ? $exhibition->recentReviews() : [],
            'quickShows' => $quickShows, 'formats' => $formats,
            'promotedCombos' => $configured ? array_slice($exhibition->combos(), 0, 2) : [],
            'discounts' => $configured ? $exhibition->activeDiscounts() : [],
        ], allowHttpsImages: true);
    }

    public function offers(): Response
    {
        $exhibition = new Exhibition();
        $configured = (bool) getenv('DB_DSN');
        return $this->view('customer/offers', [
            'title' => 'Ưu đãi và combo',
            'promotedCombos' => $configured ? $exhibition->combos() : [],
            'discounts' => $configured ? $exhibition->activeDiscounts(30) : [],
        ], allowHttpsImages: true);
    }

    public function guide(): Response
    {
        return $this->view('customer/guide', ['title' => 'Hướng dẫn đặt vé']);
    }
}
