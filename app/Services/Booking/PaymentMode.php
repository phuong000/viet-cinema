<?php
declare(strict_types=1);

namespace App\Services\Booking;

use App\Core\Database;

final class PaymentMode
{
    public const BANK_QR = 'BANK_QR';
    public const CASH = 'CASH';
    public const MANUAL_METHODS = [self::BANK_QR => 'Chuyển khoản QR', self::CASH => 'Tiền mặt tại quầy'];

    public static function mockEnabled(): bool
    {
        return getenv('VC_PAYMENT_MODE') === 'mock'
            && in_array(getenv('APP_ENV'), ['local', 'test'], true) && self::isolated();
    }

    public static function manualEnabled(): bool
    {
        $mode = getenv('VC_PAYMENT_MODE');
        return ($mode === 'manual' || ($mode === 'manual-test' && getenv('APP_ENV') === 'test' && self::isolated()))
            && self::schemaReady();
    }

    public static function manualTest(): bool
    {
        return getenv('VC_PAYMENT_MODE') === 'manual-test' && self::manualEnabled();
    }

    public static function reportsManualRevenue(): bool
    {
        return self::schemaReady() && !self::mockEnabled();
    }

    public static function settingsScope(): string
    {
        return self::isolated() ? 'fixture-' . hash('sha256', (string) getenv('DB_DSN')) : 'live';
    }

    public static function schemaReady(): bool
    {
        static $capability;
        if (getenv('DB_DSN') === false || getenv('DB_DSN') === '') {
            return false;
        }
        return $capability ??= (int) Database::connection()->query("
            SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'THANH_TOAN' AND ENFORCED = 'YES'
               AND CONSTRAINT_NAME IN ('ck_thanh_toan_thu_cong', 'uq_thanh_toan_thu_cong',
                    'uq_thanh_toan_gd_ngan_hang', 'fk_thanh_toan_nguoi_xac_nhan')
        ")->fetchColumn() === 4;
    }

    private static function isolated(): bool
    {
        static $result;
        if (preg_match('/\Amysql:host=127\.0\.0\.1;port=([0-9]+);dbname=(viet_cinema_(?:test|rich_demo|premium_demo|restore_check));charset=utf8mb4\z/D',
            (string) getenv('DB_DSN'), $parts) !== 1 || (int) $parts[1] === 3306) {
            return false;
        }
        if ($result === null) {
            $server = Database::connection()->query('SELECT DATABASE() AS db, @@port AS port, @@bind_address AS host')->fetch();
            $result = $server['db'] === $parts[2] && (int) $server['port'] === (int) $parts[1] && $server['host'] === '127.0.0.1';
        }
        return $result;
    }
}
