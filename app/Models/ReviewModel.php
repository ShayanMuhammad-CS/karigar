<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewModel extends Model
{
    protected $table            = 'reviews';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_id',
        'customer_id',
        'provider_id',
        'rating',
        'comment',
    ];

    protected $useTimestamps = false;

    public function findByBookingId(int $bookingId): ?array
    {
        $row = $this->where('booking_id', $bookingId)->first();

        return is_array($row) ? $row : null;
    }

    public function getForProvider(int $providerId): array
    {
        return $this->db->table('reviews r')
            ->select('r.*, u.name AS customer_name, jr.title AS job_title')
            ->join('users u', 'u.id = r.customer_id')
            ->join('bookings b', 'b.id = r.booking_id')
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->where('r.provider_id', $providerId)
            ->orderBy('r.created_at', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getAllForModeration(?int $ratingFilter = null, string $search = ''): array
    {
        $builder = $this->db->table('reviews r')
            ->select(
                'r.*, cu.name AS customer_name, pu.name AS provider_name, '
                . 'jr.title AS job_title'
            )
            ->join('users cu', 'cu.id = r.customer_id')
            ->join('provider_profiles pp', 'pp.id = r.provider_id')
            ->join('users pu', 'pu.id = pp.user_id')
            ->join('bookings b', 'b.id = r.booking_id')
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->orderBy('r.created_at', 'DESC')
            ->orderBy('r.id', 'DESC');

        if ($ratingFilter !== null && $ratingFilter >= 1 && $ratingFilter <= 5) {
            $builder->where('r.rating', $ratingFilter);
        }

        $search = trim($search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('r.comment', $search)
                ->orLike('cu.name', $search)
                ->orLike('pu.name', $search)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }
}
