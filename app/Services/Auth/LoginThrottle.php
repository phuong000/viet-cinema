<?php
declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Auth\User;

final class LoginThrottle
{
    private const WINDOW = 900;
    private const EMAIL_LIMIT = 5;
    private const ADDRESS_LIMIT = 30;

    public function authenticate(string $address, string $email, callable $verify): ?User
    {
        $packed = filter_var($address, FILTER_VALIDATE_IP) === false ? false : inet_pton($address);
        $addressKey = hash('sha256', $packed === false ? 'unknown' : $packed);
        $emailKey = hash('sha256', $email);
        $directory = dirname(__DIR__, 3) . '/storage/cache/auth-throttle';
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Login attempt storage is unavailable.');
        }
        $file = fopen($directory . '/' . $addressKey . '.json', 'c+b');
        if ($file === false) {
            throw new \RuntimeException('Login attempt storage is unavailable.');
        }
        try {
            if (!flock($file, LOCK_EX)) {
                throw new \RuntimeException('Cannot lock login attempt storage.');
            }
            $raw = stream_get_contents($file);
            $now = time();
            $state = $raw === '' ? [] : json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
            if (($state['until'] ?? 0) <= $now) {
                $state = ['until' => $now + self::WINDOW, 'failures' => 0, 'emails' => []];
            }
            $failures = $state['emails'][$emailKey] ?? 0;
            if ($failures >= self::EMAIL_LIMIT || $state['failures'] >= self::ADDRESS_LIMIT) {
                throw new LoginThrottled($state['until'] - $now);
            }
            // Serialize attempts even when multiple independent sessions use the same address.
            $user = $verify();
            if ($user === null) {
                $state['failures']++;
                $state['emails'][$emailKey] = $failures + 1;
            } else {
                unset($state['emails'][$emailKey]);
            }
            $data = json_encode($state, JSON_THROW_ON_ERROR);
            if (!rewind($file) || !ftruncate($file, 0) || fwrite($file, $data) !== strlen($data) || !fflush($file)) {
                throw new \RuntimeException('Cannot save login attempts.');
            }
            return $user;
        } finally {
            fclose($file);
        }
    }
}
