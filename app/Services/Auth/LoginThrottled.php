<?php
declare(strict_types=1);

namespace App\Services\Auth;

final class LoginThrottled extends \RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('Login temporarily limited.');
    }
}
