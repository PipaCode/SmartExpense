<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/**
 * Registo de auditoria das operações relevantes.
 */
final class AuditService
{
    /**
     * @param array<string,mixed>|null $oldValues
     * @param array<string,mixed>|null $newValues
     */
    public static function log(
        string $action,
        string $entity,
        int|string|null $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        Database::insert('audit_logs', [
            'user_id'    => Auth::instance()->id(),
            'action'     => $action,
            'entity'     => $entity,
            'entity_id'  => $entityId === null ? null : (string) $entityId,
            'old_values' => $oldValues === null ? null : json_encode($oldValues, JSON_UNESCAPED_UNICODE),
            'new_values' => $newValues === null ? null : json_encode($newValues, JSON_UNESCAPED_UNICODE),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        ]);
    }
}
