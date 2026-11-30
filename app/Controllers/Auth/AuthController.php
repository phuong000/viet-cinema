<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Auth\Role;
use App\Services\Auth\AuthService;
use App\Services\Auth\LoginThrottled;
use App\Services\Auth\SessionAccess;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth = new AuthService(),
        private readonly SessionAccess $access = new SessionAccess(),
    ) {
    }

    public function login(Request $request): Response
    {
        if ($request->method !== 'POST') {
            return $this->form('login');
        }
        try {
            $user = $this->auth->login($request->all(), $request->clientAddress);
        } catch (LoginThrottled $error) {
            $page = $this->form('login', $request->all(), [
                'login' => 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau.',
            ], 429);
            return new Response($page->body, $page->status, $page->headers + [
                'Retry-After' => (string) $error->retryAfter,
            ]);
        }
        if ($user === null) {
            return $this->form('login', $request->all(), [
                'login' => 'Email hoặc mật khẩu không đúng, hoặc tài khoản không thể đăng nhập.',
            ], 422);
        }

        $this->access->signIn($user);
        return $this->redirect($user->role === Role::Admin ? '/admin' : '/');
    }

    public function register(Request $request): Response
    {
        if ($request->method !== 'POST') {
            return $this->form('register');
        }
        $errors = $this->auth->register($request->all());
        if ($errors !== []) {
            return $this->form('register', $request->all(), $errors, 422);
        }

        Session::flash('success', 'Đăng ký thành công. Bạn có thể đăng nhập ngay.');
        return $this->redirect('/login');
    }

    public function logout(): Response
    {
        Session::destroy();
        return $this->redirect('/');
    }

    private function form(string $mode, array $input = [], array $errors = [], int $status = 200): Response
    {
        $values = [];
        foreach (['email' => 254, 'ho_ten' => 600, 'so_dien_thoai' => 24, 'ngay_sinh' => 10] as $field => $limit) {
            $values[$field] = is_string($input[$field] ?? null) ? substr(trim($input[$field]), 0, $limit) : '';
        }
        return $this->view('auth/form', [
            'title' => $mode === 'login' ? 'Đăng nhập' : 'Đăng ký',
            'mode' => $mode, 'fieldErrors' => $errors, 'formValues' => $values,
        ], $status);
    }

    private function redirect(string $path): Response
    {
        return new Response('', 303, ['Location' => $path, 'Cache-Control' => 'no-store']);
    }
}
