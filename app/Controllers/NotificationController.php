<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Notification;

/**
 * Centro de notificações do utilizador.
 */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $userId = (int) auth()->id();
        $page = max(1, (int) $this->request->input('page', 1));
        $perPage = 20;
        $total = Notification::count(['user_id' => $userId]);
        $pages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $notifications = Database::select(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            [$userId]
        );

        $this->view('notifications/index', [
            'title'         => 'Notificações',
            'pageTitle'     => 'Notificações',
            'pageSubtitle'  => $total . ' notificação(ões)',
            'notifications' => $notifications,
            'unreadCount'   => Notification::unreadCount($userId),
            'total'         => $total,
            'page'          => $page,
            'pages'         => $pages,
        ]);
    }

    public function markRead(string $id): void
    {
        Notification::markRead((int) $id, (int) auth()->id());
        $this->redirect('notifications');
    }

    public function markAllRead(): void
    {
        Notification::markAllRead((int) auth()->id());
        flash('success', 'Todas as notificações foram marcadas como lidas.');
        $this->redirect('notifications');
    }
}
