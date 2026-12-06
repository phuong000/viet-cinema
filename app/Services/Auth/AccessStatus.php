<?php
declare(strict_types=1);

namespace App\Services\Auth;

enum AccessStatus: string
{
    case Allowed = 'allowed';
    case Guest = 'guest';
    case Forbidden = 'forbidden';
    case Locked = 'locked';
    case Expired = 'expired';
    case Invalid = 'invalid';
}
