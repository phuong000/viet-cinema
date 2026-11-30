<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\Auth\AccessPolicy;
use App\Services\Auth\AccessStatus;
use App\Services\Auth\SessionAccess;

final class RequireAccess implements Middleware
{
    public function __construct(private readonly AccessPolicy $policy, private readonly string $permission)
    {
    }

    public static function login(): self
    {
        return new self(new SessionAccess(), SessionAccess::SIGNED_IN);
    }

    public static function admin(): self
    {
        return new self(new SessionAccess(), SessionAccess::ADMIN);
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($this->policy instanceof SessionAccess) {
            $status = $this->policy->check($this->permission);
            if ($status === AccessStatus::Allowed) {
                return $next($request);
            }
            [$message, $code] = match ($status) {
                AccessStatus::Guest => ['Bạn cần đăng nhập để tiếp tục.', 401],
                AccessStatus::Expired => ['Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 401],
                AccessStatus::Invalid => ['Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.', 401],
                AccessStatus::Locked => ['Tài khoản của bạn đang bị khóa.', 403],
                default => ['Bạn không có quyền truy cập trang này.', 403],
            };
            $currentUser = $status === AccessStatus::Forbidden ? $this->policy->currentUser() : null;
            return new Response(View::page('auth/access-denied', [
                'title' => 'Truy cập bị từ chối', 'reason' => $message, 'currentUser' => $currentUser,
            ]), $code, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
            ]);
        }
        if (!$this->policy->authenticated() || !$this->policy->allows($this->permission)) {
            return Response::error(403);
        }
        return $next($request);
    }
}
