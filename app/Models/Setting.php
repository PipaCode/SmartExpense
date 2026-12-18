<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Modelo de configurações do sistema (chave/valor).
 */
final class Setting
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = Database::select('SELECT key_name, value FROM system_settings');
        self::$cache = [];
        foreach ($rows as $row) {
            self::$cache[$row['key_name']] = (string) $row['value'];
        }
        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        $exists = Database::selectOne('SELECT id FROM system_settings WHERE key_name = ?', [$key]);
        if ($exists) {
            Database::update('system_settings', ['value' => $value], ['key_name' => $key]);
        } else {
            Database::insert('system_settings', ['key_name' => $key, 'value' => $value]);
        }
        self::$cache = null;
    }
}
