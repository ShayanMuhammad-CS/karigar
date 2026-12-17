<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'title',
        'message',
        'is_read',
    ];

    protected $useTimestamps = false;

    public function notify(int $userId, string $title, string $message): int
    {
        return (int) $this->insert([
            'user_id'    => $userId,
            'title'      => $title,
            'message'    => $message,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ], true);
    }

    public function getForUser(int $userId, string $filter = ''): array
    {
        $builder = $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC');

        if ($filter === 'unread') {
            $builder->where('is_read', 0);
        } elseif ($filter === 'read') {
            $builder->where('is_read', 1);
        }

        return $builder->findAll();
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $this->where('id', $notificationId)
            ->where('user_id', $userId)
            ->set(['is_read' => 1])
            ->update();

        return $this->db->affectedRows() > 0;
    }

    public function markAllAsRead(int $userId): void
    {
        $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->set(['is_read' => 1])
            ->update();
    }
}
