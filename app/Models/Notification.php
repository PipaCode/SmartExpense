<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function forUser(int $userId, int $limit = 20): array
    {
        return Database::select(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . (int) $limit,
            [$userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId]
        );
    }

    public static function markRead(int $id, int $userId): void
    {
        Database::update('notifications', ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')], ['id' => $id, 'user_id' => $userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Database::query(
            'UPDATE notifications SET is_read = 1, read_at = ? WHERE user_id = ? AND is_read = 0',
            [date('Y-m-d H:i:s'), $userId]
        );
    }
}
