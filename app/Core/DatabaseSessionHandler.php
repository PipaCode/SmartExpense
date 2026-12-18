<?php

declare(strict_types=1);

namespace App\Core;

use SessionHandlerInterface;
use SessionIdInterface;
use SessionUpdateTimestampHandlerInterface;

/**
 * Gestor de sessões armazenadas em base de dados (MySQL).
 *
 * Adequado a ambientes stateless/serverless (ex.: Vercel), onde o sistema
 * de ficheiros não é partilhado entre instâncias e as sessões em ficheiro
 * se perderiam entre pedidos. Suporta ainda o comportamento equivalente ao
 * `updateTimestamp()` para sessões activas.
 */
final class DatabaseSessionHandler implements
    SessionHandlerInterface,
    SessionIdInterface,
    SessionUpdateTimestampHandlerInterface
{
    private const TABLE = 'sessions';

    public function __construct(private int $lifetime = 1800)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    /**
     * Lê o conteúdo da sessão, ignorando registos expirados.
     */
    public function read(string $id): string|false
    {
        $row = Database::selectOne(
            'SELECT `payload` FROM `' . self::TABLE . '`
             WHERE `id` = :id AND `expires_at` > :now',
            [':id' => $id, ':now' => date('Y-m-d H:i:s')]
        );

        return (string) ($row['payload'] ?? '');
    }

    /**
     * Cria ou actualiza o registo da sessão (upsert atómico).
     */
    public function write(string $id, string $data): bool
    {
        Database::query(
            'INSERT INTO `' . self::TABLE . '`
                (`id`, `payload`, `last_activity`, `expires_at`, `ip_address`, `user_agent`)
             VALUES (:id, :payload, NOW(), :expires, :ip, :ua)
             ON DUPLICATE KEY UPDATE
                `payload`       = VALUES(`payload`),
                `last_activity` = NOW(),
                `expires_at`    = VALUES(`expires_at`)',
            [
                ':id'      => $id,
                ':payload' => $data,
                ':expires' => date('Y-m-d H:i:s', time() + $this->lifetime),
                ':ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
                ':ua'      => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );

        return true;
    }

    public function destroy(string $id): bool
    {
        Database::delete(self::TABLE, ['id' => $id]);

        return true;
    }

    /**
     * Recolha de registos expirados (garbage collection).
     */
    public function gc(int $max_lifetime): int|false
    {
        $stmt = Database::query(
            'DELETE FROM `' . self::TABLE . '` WHERE `expires_at` < :now',
            [':now' => date('Y-m-d H:i:s')]
        );

        return $stmt->rowCount();
    }

    /**
     * Gera um identificador de sessão criptograficamente seguro.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(24));
    }

    /**
     * Aceita apenas identificadores com o formato gerado pela aplicação.
     */
    public function validateId(string $id): bool
    {
        return (bool) preg_match('/^[a-f0-9]{48}$/', $id);
    }

    /**
     * Prolonga a validade da sessão em pedidos activos.
     */
    public function updateTimestamp(string $id, string $data): bool
    {
        Database::query(
            'UPDATE `' . self::TABLE . '`
             SET `last_activity` = NOW(), `expires_at` = :expires
             WHERE `id` = :id',
            [':expires' => date('Y-m-d H:i:s', time() + $this->lifetime), ':id' => $id]
        );

        return true;
    }
}
