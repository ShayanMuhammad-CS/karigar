<?php

namespace App\Models;

use CodeIgniter\Model;

class JobPhotoModel extends Model
{
    protected $table            = 'job_photos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'job_request_id',
        'image_path',
    ];

    protected $useTimestamps = false;

    public function getForJob(int $jobRequestId): array
    {
        return $this->where('job_request_id', $jobRequestId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function countForJob(int $jobRequestId): int
    {
        return $this->where('job_request_id', $jobRequestId)->countAllResults();
    }

    public function deletePhotoForJob(int $photoId, int $jobRequestId): bool
    {
        $photo = $this->where('id', $photoId)
            ->where('job_request_id', $jobRequestId)
            ->first();

        if (! is_array($photo)) {
            return false;
        }

        $this->delete($photoId);

        $fullPath = FCPATH . ltrim((string) $photo['image_path'], '/\\');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        return true;
    }
}
