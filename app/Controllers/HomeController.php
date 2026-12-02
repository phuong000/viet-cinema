<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Exhibition\Exhibition;
use App\Models\Movies\Movie;

final class HomeController extends Controller
{
    public function index(): Response
    {
        $catalog = new Movie();
        $configured = (bool) getenv('DB_DSN');
        $now = $configured ? $catalog->featured('now') : [];
        $soon = $configured ? $catalog->featured('soon') : [];
        $quickMovies = [];
        $quickDays = [];
        foreach ($configured ? (new Exhibition())->publicShowtimeChoices() : [] as $show) {
            $id = (string) $show['ma_phim'];
            $quickMovies[$id] ??= $show['ten_phim'];
            $quickDays[$show['ngay_chieu']][$id] = true;
        }
        return $this->view('home', [
            'title' => getenv('APP_NAME') ?: 'Viet Cinema',
            'home' => true, 'now' => $now, 'soon' => $soon, 'quickMovies' => $quickMovies, 'quickDays' => $quickDays,
        ]);
    }
}
