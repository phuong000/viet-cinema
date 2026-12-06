<?php
declare(strict_types=1);

namespace VietCinema\Integration;

use PDO;
use RuntimeException;
use Throwable;

const ROOT = __DIR__ . '/../..';
const KEYS = [
    'nguoi_dung' => ['ma_nguoi_dung'], 'phim' => ['ma_phim'], 'the_loai' => ['ma_the_loai'],
    'phim_the_loai' => ['ma_phim', 'ma_the_loai'], 'danh_gia' => ['ma_danh_gia'],
    'phong_chieu' => ['ma_phong'], 'ghe' => ['ma_ghe'], 'suat_chieu' => ['ma_suat'],
    'combo' => ['ma_combo'], 'ma_giam_gia' => ['ma_giam_gia'], 'don_dat_ve' => ['ma_don'],
    'chi_tiet_ghe' => ['ma_don', 'ma_ghe'], 'chi_tiet_combo' => ['ma_don', 'ma_combo'],
    'thanh_toan' => ['ma_thanh_toan'], 've_xem_phim' => ['ma_ve'],
];

function requireCondition(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rows(PDO $db, string $table): array
{
    requireCondition(isset(KEYS[$table]), 'Unknown integration table.');
    return $db->query('SELECT * FROM ' . $table . ' ORDER BY ' . implode(', ', KEYS[$table]))->fetchAll(PDO::FETCH_ASSOC);
}

function keyFor(string $table, array $row): string
{
    return implode(':', array_map(static fn (string $column): string => (string) $row[$column], KEYS[$table]));
}

function inventory(PDO $db): array
{
    $result = [];
    foreach (KEYS as $table => $columns) {
        $result[$table] = rows($db, $table);
    }
    return $result;
}

function fingerprints(array $inventory): array
{
    $manifest = [];
    foreach ($inventory as $table => $rows) {
        $hash = hash_init('sha256');
        foreach ($rows as $row) {
            hash_update($hash, serialize($row) . "\n");
        }
        $manifest[$table] = ['count' => count($rows), 'sha256' => hash_final($hash)];
    }
    return $manifest;
}

function readSnapshot(PDO $db): array
{
    $db->exec("SET time_zone = '+00:00'");
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    try {
        return fingerprints(inventory($db));
    } finally {
        $db->exec('ROLLBACK');
    }
}

function privateDirectory(string $directory): string
{
    $path = realpath($directory);
    $root = realpath(ROOT);
    requireCondition($path !== false && $root !== false, 'Private work directory is unavailable.');
    $prefix = strtolower(rtrim(str_replace('\\', '/', $root), '/') . '/');
    $normal = strtolower(rtrim(str_replace('\\', '/', $path), '/') . '/');
    requireCondition(!str_starts_with($normal, $prefix), 'Private files must stay outside the repository.');
    return $path;
}

function jsonFile(string $name, array $contents): void
{
    requireCondition(file_put_contents($name, json_encode($contents, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT
        | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n") !== false, 'Cannot save the integration manifest.');
}

function clientFile(string $directory, string $user, string $password, int $port): string
{
    $path = tempnam($directory, 'mysql-client-');
    requireCondition($path !== false, 'Cannot create a protected MySQL client file.');
    $quote = static function (string $value): string {
        requireCondition(!str_contains($value, "\0"), 'Invalid MySQL client option.');
        return '"' . strtr($value, ["\\" => "\\\\", '"' => '\\"', "\n" => '\\n', "\r" => '\\r']) . '"';
    };
    try {
        $config = "[client]\nhost=127.0.0.1\nprotocol=TCP\nport=$port\nuser=" . $quote($user) . "\npassword=" . $quote($password) . "\n";
        requireCondition(file_put_contents($path, $config) !== false, 'Cannot write protected MySQL client options.');
        return $path;
    } catch (Throwable $error) {
        unlink($path);
        throw $error;
    }
}

function runClient(array $command, ?string $input, string $errors): void
{
    $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    $process = proc_open($command, [
        0 => ['file', $input ?? $nullDevice, 'r'], 1 => ['file', $nullDevice, 'w'], 2 => ['file', $errors, 'a'],
    ], $pipes, options: ['bypass_shell' => true]);
    requireCondition(is_resource($process) && proc_close($process) === 0, 'MySQL command failed. See the private diagnostics.');
}

function insertRow(PDO $db, string $table, array $row): string
{
    requireCondition(isset(KEYS[$table]), 'Unknown integration table.');
    $fields = array_keys($row);
    $names = implode(', ', $fields);
    $params = implode(', ', array_fill(0, count($fields), '?'));
    $db->prepare("INSERT INTO $table ($names) VALUES ($params)")->execute(array_values($row));
    return $db->lastInsertId();
}
