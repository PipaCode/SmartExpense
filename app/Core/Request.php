<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Abstração do pedido HTTP.
 */
final class Request
{
    /** @param array<string,mixed> $query @param array<string,mixed> $body @param array<string,mixed> $files @param array<string,string> $server */
    public function __construct(
        public array $query = [],
        public array $body = [],
        public array $files = [],
        public array $server = []
    ) {
        $this->query  = $query ?: $_GET;
        $this->body   = $body ?: $_POST;
        $this->files  = $files ?: $_FILES;
        $this->server = $server ?: $_SERVER;
    }

    public static function capture(): self
    {
        return new self();
    }

    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function path(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        // Remover o subdiretório base se existir
        $base = trim(parse_url((string) config('url', ''), PHP_URL_PATH) ?? '', '/');
        if ($base !== '' && str_starts_with(trim($path, '/'), $base)) {
            $path = '/' . trim(substr(trim($path, '/'), strlen($base)), '/');
        }
        return '/' . trim($path, '/');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function has(string $key): bool
    {
        return isset($this->body[$key]) || isset($this->query[$key]);
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function isAjax(): bool
    {
        return strtolower((string) ($this->server['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    public function wantsJson(): bool
    {
        return $this->isAjax() || str_contains((string) ($this->server['HTTP_ACCEPT'] ?? ''), 'application/json');
    }
}
