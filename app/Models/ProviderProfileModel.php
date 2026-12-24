<?php

namespace App\Models;

use CodeIgniter\Model;

class ProviderProfileModel extends Model
{
    protected $table            = 'provider_profiles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'experience',
        'description',
        'city',
        'service_areas',
        'availability',
        'verification_status',
        'verification_document',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function findByUserId(int $userId): ?array
    {
        $profile = $this->where('user_id', $userId)->first();

        return is_array($profile) ? $profile : null;
    }

    public function searchProviders(array $filters = []): array
    {
        $builder = $this->db->table('provider_profiles pp')
            ->select(
                'pp.*, u.name, u.email, u.phone, u.profile_photo, '
                . 'COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, '
                . 'COUNT(DISTINCT r.id) AS review_count, '
                . 'GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ", ") AS offered_services'
            )
            ->join('users u', 'u.id = pp.user_id')
            ->join('provider_services ps', 'ps.provider_id = pp.id', 'left')
            ->join('services s', 's.id = ps.service_id', 'left')
            ->join('reviews r', 'r.provider_id = pp.id', 'left')
            ->where('u.role', 'provider')
            ->groupBy('pp.id')
            ->orderBy("CASE WHEN pp.verification_status = 'verified' THEN 0 WHEN pp.verification_status = 'pending' THEN 1 ELSE 2 END", '', false)
            ->orderBy('avg_rating', 'DESC')
            ->orderBy('pp.experience', 'DESC');

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $builder->where(
                'EXISTS (SELECT 1 FROM provider_services ps2 INNER JOIN services s2 ON s2.id = ps2.service_id WHERE ps2.provider_id = pp.id AND s2.category_id = ' . $categoryId . ')',
                null,
                false
            );
        }

        $serviceId = (int) ($filters['service_id'] ?? 0);
        if ($serviceId > 0) {
            $builder->where(
                'EXISTS (SELECT 1 FROM provider_services ps3 WHERE ps3.provider_id = pp.id AND ps3.service_id = ' . $serviceId . ')',
                null,
                false
            );
        }

        $city = trim((string) ($filters['city'] ?? ''));
        if ($city !== '') {
            $builder->like('pp.city', $city);
        }

        $area = trim((string) ($filters['area'] ?? ''));
        if ($area !== '') {
            $builder->like('pp.service_areas', $area);
        }

        $query = trim((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            $builder->groupStart()
                ->like('u.name', $query)
                ->orLike('pp.description', $query)
                ->orLike('pp.service_areas', $query)
                ->groupEnd();
        }

        if (! empty($filters['verified_only'])) {
            $builder->where('pp.verification_status', 'verified');
        }

        return $builder->get()->getResultArray();
    }

    public function getProviderDetail(int $providerId): ?array
    {
        $row = $this->db->table('provider_profiles pp')
            ->select(
                'pp.*, u.name, u.email, u.phone, u.profile_photo, u.created_at AS member_since, '
                . 'COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, '
                . 'COUNT(DISTINCT r.id) AS review_count'
            )
            ->join('users u', 'u.id = pp.user_id')
            ->join('reviews r', 'r.provider_id = pp.id', 'left')
            ->where('pp.id', $providerId)
            ->where('u.role', 'provider')
            ->groupBy('pp.id')
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    public function getDistinctCities(): array
    {
        $rows = $this->db->table('provider_profiles')
            ->select('city')
            ->distinct()
            ->orderBy('city', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_filter(array_column($rows, 'city')));
    }
}
