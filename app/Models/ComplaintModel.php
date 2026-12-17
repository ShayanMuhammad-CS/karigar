<?php

namespace App\Models;

use CodeIgniter\Model;

class ComplaintModel extends Model
{
    protected $table            = 'complaints';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_id',
        'submitted_by',
        'category',
        'description',
        'evidence_image',
        'status',
        'resolution_notes',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getForBooking(int $bookingId): array
    {
        return $this->db->table('complaints c')
            ->select('c.*, u.name AS submitter_name, u.role AS submitter_role')
            ->join('users u', 'u.id = c.submitted_by')
            ->where('c.booking_id', $bookingId)
            ->orderBy('c.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getForSubmitter(int $userId): array
    {
        return $this->db->table('complaints c')
            ->select('c.*, jr.title AS job_title, b.status AS booking_status')
            ->join('bookings b', 'b.id = c.booking_id')
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->where('c.submitted_by', $userId)
            ->orderBy('c.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getAllForAdmin(string $statusFilter = ''): array
    {
        $builder = $this->db->table('complaints c')
            ->select(
                'c.*, u.name AS submitter_name, u.role AS submitter_role, '
                . 'jr.title AS job_title, b.status AS booking_status'
            )
            ->join('users u', 'u.id = c.submitted_by')
            ->join('bookings b', 'b.id = c.booking_id')
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->orderBy("FIELD(c.status, 'open', 'under_review', 'resolved', 'dismissed')", '', false)
            ->orderBy('c.created_at', 'DESC');

        $allowed = ['open', 'under_review', 'resolved', 'dismissed'];
        if (in_array($statusFilter, $allowed, true)) {
            $builder->where('c.status', $statusFilter);
        }

        return $builder->get()->getResultArray();
    }

    public function getAdminDetail(int $complaintId): ?array
    {
        $row = $this->db->table('complaints c')
            ->select(
                'c.*, u.name AS submitter_name, u.email AS submitter_email, u.role AS submitter_role, '
                . 'jr.title AS job_title, b.status AS booking_status, b.customer_id, b.provider_id, '
                . 'cu.name AS customer_name, pu.name AS provider_name'
            )
            ->join('users u', 'u.id = c.submitted_by')
            ->join('bookings b', 'b.id = c.booking_id')
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->join('users cu', 'cu.id = b.customer_id')
            ->join('provider_profiles pp', 'pp.id = b.provider_id')
            ->join('users pu', 'pu.id = pp.user_id')
            ->where('c.id', $complaintId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }
}
