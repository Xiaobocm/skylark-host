<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        self::$cache = [];
        try {
            if (\App\Core\Database::tableExists('sky_settings')) {
                foreach (Database::all('SELECT `skey`, `svalue` FROM `sky_settings`') as $row) {
                    self::$cache[$row['skey']] = $row['svalue'];
                }
            }
        } catch (Throwable) {
            self::$cache = [];
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    public static function set(string $key, mixed $value): void
    {
        self::setMany([$key => $value]);
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $value = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            if ($value !== '' && !mb_check_encoding($value, 'UTF-8')) {
                $converted = @iconv('GBK', 'UTF-8', $value);
                $value = $converted !== false ? $converted : mb_scrub($value);
            }
            $exists = Database::value('SELECT COUNT(*) FROM `sky_settings` WHERE `skey` = ?', [$key]);
            if ($exists) {
                Database::update('sky_settings', ['svalue' => $value], '`skey` = ?', [$key]);
            } else {
                Database::insert('sky_settings', ['skey' => $key, 'svalue' => $value]);
            }
        }
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
