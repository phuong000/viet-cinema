<?php
declare(strict_types=1);

namespace App\Models\Auth;

enum Role: string
{
    case Admin = 'ADMIN';
    case Customer = 'CUSTOMER';
}
