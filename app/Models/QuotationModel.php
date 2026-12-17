<?php

namespace App\Models;

use CodeIgniter\Model;

class QuotationModel extends Model
{
    protected $table            = 'quotations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'job_request_id',
        'provider_id',
        'price',
        'estimated_time',
        'availability',
        'description',
        'expires_at',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function expireOverdueQuotations(): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table($this->table)
            ->where('status', 'pending')
            ->where('expires_at <=', $now)
            ->update([
                'status'     => 'expired',
                'updated_at' => $now,
            ]);

        return $this->db->affectedRows();
    }

    public function findByJobAndProvider(int $jobRequestId, int $providerId): ?array
    {
        $this->expireOverdueQuotations();

        $row = $this->where('job_request_id', $jobRequestId)
            ->where('provider_id', $providerId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function getForJobRequest(int $jobRequestId): array
    {
        $this->expireOverdueQuotations();

        return $this->db->table('quotations q')
            ->select(
                'q.*, pp.city AS provider_city, pp.experience AS provider_experience, '
                . 'pp.verification_status, u.name AS provider_name, '
                . 'COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, '
                . 'COUNT(DISTINCT r.id) AS review_count'
            )
            ->join('provider_profiles pp', 'pp.id = q.provider_id')
            ->join('users u', 'u.id = pp.user_id')
            ->join('reviews r', 'r.provider_id = pp.id', 'left')
            ->where('q.job_request_id', $jobRequestId)
            ->groupBy('q.id')
            ->orderBy("FIELD(q.status, 'accepted', 'selected', 'pending', 'declined', 'closed', 'expired')", '', false)
            ->orderBy('q.price', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getForProvider(int $providerId, string $statusFilter = ''): array
    {
        $this->expireOverdueQuotations();

        $builder = $this->db->table('quotations q')
            ->select(
                'q.*, jr.title AS job_title, jr.city AS job_city, jr.area AS job_area, '
                . 'jr.status AS job_status, s.name AS service_name, u.name AS customer_name'
            )
            ->join('job_requests jr', 'jr.id = q.job_request_id')
            ->join('services s', 's.id = jr.service_id')
            ->join('users u', 'u.id = jr.customer_id')
            ->where('q.provider_id', $providerId)
            ->orderBy('q.created_at', 'DESC')
            ->orderBy('q.id', 'DESC');

        $allowedStatuses = ['pending', 'selected', 'accepted', 'declined', 'closed', 'expired'];
        if (in_array($statusFilter, $allowedStatuses, true)) {
            $builder->where('q.status', $statusFilter);
        }

        return $builder->get()->getResultArray();
    }

    public function closeCompetingQuotations(int $jobRequestId, int $acceptedQuotationId): void
    {
        $this->db->table($this->table)
            ->where('job_request_id', $jobRequestId)
            ->where('id !=', $acceptedQuotationId)
            ->whereIn('status', ['pending', 'selected'])
            ->update([
                'status'     => 'closed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }
}
