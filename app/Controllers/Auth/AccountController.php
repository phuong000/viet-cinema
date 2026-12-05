<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Auth\UserRepository;
use App\Models\Exhibition\Exhibition;
use App\Services\Auth\SessionAccess;

final class AccountController extends Controller
{
    public function profile(): Response
    {
        $id = (new SessionAccess())->currentUserId();
        $profile = $id === null ? null : (new UserRepository())->profile($id);
        return $profile === null ? Response::error(404) : $this->view('customer/account', [
            'title' => 'Thông tin cá nhân', 'profile' => $profile,
        ]);
    }

    public function reviews(Request $request): Response
    {
        $id = (new SessionAccess())->currentUserId();
        if ($id === null) {
            return Response::error(404);
        }
        return $this->view('customer/account', ['title' => 'Đánh giá của tôi', 'profile' => null]
            + (new Exhibition())->personalReviews($id, (int) $request->input('page', '1')));
    }
}
