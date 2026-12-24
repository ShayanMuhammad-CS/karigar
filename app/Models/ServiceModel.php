<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceModel extends Model
{
    protected $table            = 'services';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category_id',
        'name',
        'slug',
        'description',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function findBySlug(string $slug): ?array
    {
        $row = $this->db->table('services s')
            ->select('s.*, c.name AS category_name, c.description AS category_description')
            ->join('categories c', 'c.id = s.category_id')
            ->where('s.slug', $slug)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    public function getWithCategory(?int $categoryId = null, string $search = ''): array
    {
        $builder = $this->db->table('services s')
            ->select('s.*, c.name AS category_name')
            ->join('categories c', 'c.id = s.category_id')
            ->orderBy('c.name', 'ASC')
            ->orderBy('s.name', 'ASC');

        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('s.category_id', $categoryId);
        }

        $search = trim($search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('s.name', $search)
                ->orLike('s.description', $search)
                ->orLike('c.name', $search)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function getGroupedByCategory(): array
    {
        $rows    = $this->getWithCategory();
        $grouped = [];

        foreach ($rows as $row) {
            $catId = (int) $row['category_id'];
            if (! isset($grouped[$catId])) {
                $grouped[$catId] = [
                    'category_id'   => $catId,
                    'category_name' => $row['category_name'],
                    'services'      => [],
                ];
            }
            $grouped[$catId]['services'][] = $row;
        }

        return array_values($grouped);
    }
}
