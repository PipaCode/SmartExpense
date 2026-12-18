<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Criação de notificações para os utilizadores.
 */
final class NotificationService
{
    public static function notify(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        Database::insert('notifications', [
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'link'    => $link,
        ]);
    }

    /**
     * @param array<int,int> $userIds
     */
    public static function notifyMany(array $userIds, string $type, string $title, string $message, ?string $link = null): void
    {
        foreach (array_unique(array_map('intval', $userIds)) as $userId) {
            self::notify($userId, $type, $title, $message, $link);
        }
    }
}
