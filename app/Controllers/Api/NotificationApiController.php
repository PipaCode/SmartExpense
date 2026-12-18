<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Notification;

/**
 * Endpoints JSON de notificações (badge e dropdown).
 */
final class NotificationApiController extends Controller
{
    public function unread(): void
    {
        $this->json(['count' => Notification::unreadCount((int) auth()->id())]);
    }

    public function recent(): void
    {
        $rows = Notification::forUser((int) auth()->id(), 6);
        $this->json([
            'data' => array_map(static fn (array $n): array => [
                'id'      => (int) $n['id'],
                'title'   => (string) $n['title'],
                'message' => (string) $n['message'],
                'link'    => $n['link'] !== null ? (string) $n['link'] : null,
                'is_read' => (int) $n['is_read'] === 1,
                'time'    => format_date($n['created_at'], 'd/m/Y H:i'),
            ], $rows),
        ]);
    }

    public function markRead(): void
    {
        $id = (int) $this->request->input('id', 0);
        if ($id > 0) {
            Notification::markRead($id, (int) auth()->id());
        }
        $this->json(['ok' => true, 'count' => Notification::unreadCount((int) auth()->id())]);
    }
}
