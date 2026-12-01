<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Movies\Movie;

final class HomeController extends Controller
{
    public function index(): Response
    {
        return $this->view('home', [
            'title' => getenv('APP_NAME') ?: 'Viet Cinema',
            'movies' => getenv('DB_DSN') ? (new Movie())->featured() : [],
        ]);
    }
}
