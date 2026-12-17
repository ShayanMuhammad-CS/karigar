<?php

namespace App\Models;

use CodeIgniter\Model;

class JobRequestModel extends Model
{
    public const MAX_PHOTOS = 3;

    protected $table            = 'job_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'customer_id',
        'service_id',
        'title',
        'description',
        'city',
        'area',
        'address',
        'preferred_date',
        'service_method',
        'status',
        'expires_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function expireOverdueRequests(): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table($this->table)
            ->where('status', 'open')
            ->where('expires_at <=', $now)
            ->update([
                'status'     => 'expired',
                'updated_at' => $now,
            ]);

        return $this->db->affectedRows();
    }

    public function getCustomerRequests(int $customerId, string $statusFilter = ''): array
    {
        $this->expireOverdueRequests();

        $builder = $this->db->table('job_requests jr')
            ->select(
                'jr.*, s.name AS service_name, c.name AS category_name, '
                . 'COUNT(DISTINCT jp.id) AS photo_count, '
                . 'COUNT(DISTINCT q.id) AS quotation_count'
            )
            ->join('services s', 's.id = jr.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->join('job_photos jp', 'jp.job_request_id = jr.id', 'left')
            ->join('quotations q', 'q.job_request_id = jr.id', 'left')
            ->where('jr.customer_id', $customerId)
            ->groupBy('jr.id')
            ->orderBy('jr.created_at', 'DESC')
            ->orderBy('jr.id', 'DESC');

        $allowedStatuses = ['open', 'pending_booking', 'booked', 'closed', 'expired'];
        if (in_array($statusFilter, $allowedStatuses, true)) {
            $builder->where('jr.status', $statusFilter);
        }

        return $builder->get()->getResultArray();
    }

    public function getCustomerRequestDetail(int $jobId, int $customerId): ?array
    {
        $this->expireOverdueRequests();

        $row = $this->db->table('job_requests jr')
            ->select('jr.*, s.name AS service_name, s.category_id, c.name AS category_name')
            ->join('services s', 's.id = jr.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->where('jr.id', $jobId)
            ->where('jr.customer_id', $customerId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    public function getMatchingRequestsForProvider(array $providerProfile, array $serviceIds, array $filters = []): array
    {
        $this->expireOverdueRequests();

        $areas = $this->parseAreas((string) ($providerProfile['service_areas'] ?? ''));
        $city  = strtolower(trim((string) ($providerProfile['city'] ?? '')));

        if ($serviceIds === [] || $areas === [] || $city === '') {
            return [];
        }

        $providerId = (int) $providerProfile['id'];
        $now        = date('Y-m-d H:i:s');

        $builder = $this->db->table('job_requests jr')
            ->select(
                'jr.*, s.name AS service_name, c.name AS category_name, u.name AS customer_name, '
                . 'COUNT(DISTINCT jp.id) AS photo_count, '
                . 'MAX(CASE WHEN q.provider_id = ' . $providerId . ' THEN 1 ELSE 0 END) AS has_quoted'
            )
            ->join('services s', 's.id = jr.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->join('users u', 'u.id = jr.customer_id')
            ->join('job_photos jp', 'jp.job_request_id = jr.id', 'left')
            ->join('quotations q', 'q.job_request_id = jr.id', 'left')
            ->where('jr.status', 'open')
            ->where('jr.expires_at >', $now)
            ->whereIn('jr.service_id', $serviceIds)
            ->where('LOWER(jr.city)', $city)
            ->whereIn('LOWER(jr.area)', $areas)
            ->groupBy('jr.id')
            ->orderBy('jr.created_at', 'DESC')
            ->orderBy('jr.id', 'DESC');

        $serviceFilter = (int) ($filters['service_id'] ?? 0);
        if ($serviceFilter > 0) {
            $builder->where('jr.service_id', $serviceFilter);
        }

        $areaFilter = strtolower(trim((string) ($filters['area'] ?? '')));
        if ($areaFilter !== '') {
            $builder->where('LOWER(jr.area)', $areaFilter);
        }

        $methodFilter = trim((string) ($filters['service_method'] ?? ''));
        if (in_array($methodFilter, ['on_site', 'remote', 'pickup'], true)) {
            $builder->where('jr.service_method', $methodFilter);
        }

        $query = trim((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            $builder->groupStart()
                ->like('jr.title', $query)
                ->orLike('jr.description', $query)
                ->orLike('s.name', $query)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function getProviderRequestDetail(int $jobId): ?array
    {
        $this->expireOverdueRequests();

        $row = $this->db->table('job_requests jr')
            ->select('jr.*, s.name AS service_name, c.name AS category_name, u.name AS customer_name')
            ->join('services s', 's.id = jr.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->join('users u', 'u.id = jr.customer_id')
            ->where('jr.id', $jobId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    public function isMatchingForProvider(array $job, array $providerProfile, array $serviceIds): bool
    {
        if (($job['status'] ?? '') !== 'open') {
            return false;
        }

        if (strtotime((string) $job['expires_at']) <= time()) {
            return false;
        }

        if (! in_array((int) $job['service_id'], $serviceIds, true)) {
            return false;
        }

        $providerCity = strtolower(trim((string) ($providerProfile['city'] ?? '')));
        if ($providerCity === '' || strtolower(trim((string) $job['city'])) !== $providerCity) {
            return false;
        }

        $areas = $this->parseAreas((string) ($providerProfile['service_areas'] ?? ''));

        return in_array(strtolower(trim((string) $job['area'])), $areas, true);
    }

    public function parseAreas(string $rawAreas): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (string $a): string => strtolower(trim($a)), explode(',', $rawAreas)),
            static fn (string $a): bool => $a !== ''
        )));
    }
}
