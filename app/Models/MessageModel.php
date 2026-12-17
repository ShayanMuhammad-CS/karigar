<?php

namespace App\Models;

use CodeIgniter\Model;

class MessageModel extends Model
{
    protected $table            = 'messages';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_id',
        'sender_id',
        'message',
    ];

    protected $useTimestamps = false;

    public function getForBooking(int $bookingId): array
    {
        return $this->db->table('messages m')
            ->select('m.*, u.name AS sender_name, u.role AS sender_role')
            ->join('users u', 'u.id = m.sender_id')
            ->where('m.booking_id', $bookingId)
            ->orderBy('m.created_at', 'ASC')
            ->orderBy('m.id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
