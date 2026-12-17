<?php

namespace App\Models;

use CodeIgniter\Model;

class ProviderServiceModel extends Model
{
    protected $table            = 'provider_services';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'provider_id',
        'service_id',
    ];

    protected $useTimestamps = false;

    public function getServiceIdsForProvider(int $providerId): array
    {
        $rows = $this->select('service_id')
            ->where('provider_id', $providerId)
            ->findAll();

        return array_map(static fn (array $row): int => (int) $row['service_id'], $rows);
    }

    public function getDetailedServicesForProvider(int $providerId): array
    {
        return $this->db->table('provider_services ps')
            ->select('s.id, s.name, s.description, c.id AS category_id, c.name AS category_name')
            ->join('services s', 's.id = ps.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->where('ps.provider_id', $providerId)
            ->orderBy('c.name', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function syncServicesForProvider(int $providerId, array $serviceIds): void
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $serviceIds),
            static fn (int $id): bool => $id > 0
        )));

        $this->db->transStart();
        $this->where('provider_id', $providerId)->delete();

        if ($cleanIds !== []) {
            $validIds = array_column(
                $this->db->table('services')->select('id')->whereIn('id', $cleanIds)->get()->getResultArray(),
                'id'
            );

            $now  = date('Y-m-d H:i:s');
            $rows = [];
            foreach ($validIds as $sid) {
                $rows[] = [
                    'provider_id' => $providerId,
                    'service_id'  => (int) $sid,
                    'created_at'  => $now,
                ];
            }

            if ($rows !== []) {
                $this->db->table('provider_services')->insertBatch($rows);
            }
        }

        $this->db->transComplete();
    }
}
