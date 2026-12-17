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
}
