<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Carregador minimalista de variáveis de ambiente a partir de um ficheiro .env.
 */
final class Env
{
    /** @var array<string,string> */
    private static array $data = [];
    private static bool $loaded = false;

    /**
     * Lê e processa o ficheiro .env (se existir).
     */
    public static function load(string $file): void
    {
        if (self::$loaded) {
            return;
        }

        if (is_file($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (!str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $key   = trim($key);
                $value = trim($value);

                // Remover aspas envolventes
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last  = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }

                self::$data[$key] = $value;
                if (getenv($key) === false) {
                    putenv("{$key}={$value}");
                }
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, self::$data)) {
            return self::$data[$key];
        }
        $env = getenv($key);
        return $env === false ? $default : (string) $env;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $value = self::get($key);
        return ($value === null || $value === '') ? $default : (int) $value;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }
}
