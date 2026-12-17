<?php

namespace App\Controllers;

use App\Models\NotificationModel;
use CodeIgniter\HTTP\RedirectResponse;

class NotificationController extends BaseController
{
    public function index(): string
    {
        $userId = (int) session()->get('user_id');
        $filter = trim((string) ($this->request->getGet('filter') ?? ''));
        $model  = new NotificationModel();

        return view('notifications/index', [
            'title'         => 'Notifications — Karigar',
            'notifications' => $model->getForUser($userId, $filter),
            'unreadCount'   => $model->getUnreadCount($userId),
            'filter'        => $filter,
        ]);
    }

    public function markRead(int $id): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        (new NotificationModel())->markAsRead($id, $userId);

        return redirect()->back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        (new NotificationModel())->markAllAsRead($userId);

        return redirect()->to('/notifications')->with('success', 'All notifications marked as read.');
    }
}
