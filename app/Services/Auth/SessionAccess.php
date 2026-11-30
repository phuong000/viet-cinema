<?php
declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Session;
use App\Models\Auth\Role;
use App\Models\Auth\User;
use App\Models\Auth\UserRepository;

final class SessionAccess implements AccessPolicy
{
    public const SIGNED_IN = 'auth.signed_in';
    public const ADMIN = 'admin.access';

    private const IDLE_SECONDS = 1800;
    private const MAX_SECONDS = 28800;
    private const KEY = '_auth';
    private const ENDED = '_auth_ended';

    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    public function signIn(User $user): void
    {
        if ($user->locked || !UserRepository::validId($user->id)) {
            throw new \LogicException('Inactive identity cannot sign in.');
        }
        Session::renew();
        $now = time();
        Session::forget('_csrf', self::ENDED);
        Session::set(self::KEY, ['id' => $user->id, 'issued' => $now, 'seen' => $now]);
    }

    public function currentUser(): ?User
    {
        return $this->resolve()[0];
    }

    public function currentUserId(): ?string
    {
        return $this->currentUser()?->id;
    }

    public function authenticated(): bool
    {
        return $this->currentUser() !== null;
    }

    public function hasRole(Role $role): bool
    {
        return $this->currentUser()?->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin);
    }

    public function allows(string $permission): bool
    {
        return $this->check($permission) === AccessStatus::Allowed;
    }

    public function check(string $permission): AccessStatus
    {
        [$user, $status] = $this->resolve();
        if ($user === null) {
            return $status;
        }
        return match ($permission) {
            self::SIGNED_IN => AccessStatus::Allowed,
            self::ADMIN => $user->role === Role::Admin ? AccessStatus::Allowed : AccessStatus::Forbidden,
            default => AccessStatus::Forbidden,
        };
    }

    /** @return array{?User, AccessStatus} */
    private function resolve(): array
    {
        $state = Session::get(self::KEY);
        if ($state === null) {
            $ended = Session::get(self::ENDED);
            if ($ended !== null) {
                $reason = match ($ended) {
                    AccessStatus::Locked->value => AccessStatus::Locked,
                    AccessStatus::Expired->value => AccessStatus::Expired,
                    default => AccessStatus::Invalid,
                };
                return [null, $reason];
            }
            return [null, Session::rejectedCookie() ? AccessStatus::Invalid : AccessStatus::Guest];
        }

        $now = time();
        if (!is_array($state)
            || count($state) !== 3
            || !is_string($state['id'] ?? null) || !UserRepository::validId($state['id'])
            || !is_int($state['issued'] ?? null) || !is_int($state['seen'] ?? null)
            || $state['issued'] <= 0 || $state['issued'] > $state['seen'] || $state['seen'] > $now
        ) {
            return $this->revoke(AccessStatus::Invalid);
        }
        if ($now - $state['issued'] >= self::MAX_SECONDS || $now - $state['seen'] >= self::IDLE_SECONDS) {
            return $this->revoke(AccessStatus::Expired);
        }

        $user = $this->users->findById($state['id']);
        if ($user === null) {
            return $this->revoke(AccessStatus::Invalid);
        }
        if ($user->locked) {
            return $this->revoke(AccessStatus::Locked);
        }
        $state['seen'] = $now;
        Session::set(self::KEY, $state);
        return [$user, AccessStatus::Allowed];
    }

    /** @return array{null, AccessStatus} */
    private function revoke(AccessStatus $reason): array
    {
        Session::forget(self::KEY, '_csrf');
        Session::set(self::ENDED, $reason->value);
        return [null, $reason];
    }
}
