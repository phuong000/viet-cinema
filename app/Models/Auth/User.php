<?php
declare(strict_types=1);

namespace App\Models\Auth;

final class User
{
    public function __construct(
        public readonly string $id,
        public readonly Role $role,
        public readonly bool $locked,
    ) {
    }
}
