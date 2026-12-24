<?php

namespace App\Models;

use App\Libraries\SlugHelper;
use CodeIgniter\Model;

class TagModel extends Model
{
    protected $table            = 'tags';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'slug',
        'type',
        'description',
        'status',
        'suggested_by',
        'approved_by',
        'approved_at',
        'usage_count',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const VALID_TYPES = ['general', 'skill', 'service', 'specialty'];
    public const VALID_STATUSES = ['pending', 'approved', 'rejected'];

    public function findBySlug(string $slug, bool $onlyApproved = true): ?array
    {
        $builder = $this->where('slug', SlugHelper::slugify($slug));
        if ($onlyApproved) {
            $builder->where('status', 'approved');
        }
        $row = $builder->first();

        return is_array($row) ? $row : null;
    }

    public function getApprovedTags(?string $type = null): array
    {
        $builder = $this->where('status', 'approved');
        if ($type !== null && in_array($type, self::VALID_TYPES, true)) {
            $builder->where('type', $type);
        }

        return $builder->orderBy('name', 'ASC')->findAll();
    }

    public function getApprovedGroupedByType(): array
    {
        $rows = $this->getApprovedTags();
        $groups = [
            'skill'     => ['label' => 'Skills & Techniques', 'tags' => []],
            'service'   => ['label' => 'Service Types', 'tags' => []],
            'specialty' => ['label' => 'Specialties & Badges', 'tags' => []],
            'general'   => ['label' => 'General Tags', 'tags' => []],
        ];

        foreach ($rows as $row) {
            $t = $row['type'] ?? 'general';
            if (! isset($groups[$t])) {
                $t = 'general';
            }
            $groups[$t]['tags'][] = $row;
        }

        return $groups;
    }

    public function getPopularTags(int $limit = 12, ?string $type = null): array
    {
        $builder = $this->where('status', 'approved');
        if ($type !== null && in_array($type, self::VALID_TYPES, true)) {
            $builder->where('type', $type);
        }

        return $builder
            ->orderBy('usage_count', 'DESC')
            ->orderBy('name', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Find tags frequently co-occurring with the given tag IDs across providers and services.
     *
     * @param int[] $tagIds
     */
    public function getRelatedTags(array $tagIds, int $limit = 8): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tagIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return $this->getPopularTags($limit);
        }

        $scores = [];

        // Co-occurrence in provider_tags
        $providerIds = array_column(
            $this->db->table('provider_tags')->select('provider_id')->whereIn('tag_id', $cleanIds)->get()->getResultArray(),
            'provider_id'
        );
        if ($providerIds !== []) {
            $rows = $this->db->table('provider_tags pt')
                ->select('t.id, COUNT(*) AS freq')
                ->join('tags t', 't.id = pt.tag_id')
                ->whereIn('pt.provider_id', array_map('intval', $providerIds))
                ->whereNotIn('pt.tag_id', $cleanIds)
                ->where('t.status', 'approved')
                ->groupBy('t.id')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $tid = (int) $row['id'];
                $scores[$tid] = ($scores[$tid] ?? 0) + (int) $row['freq'];
            }
        }

        // Co-occurrence in service_tags
        $serviceIds = array_column(
            $this->db->table('service_tags')->select('service_id')->whereIn('tag_id', $cleanIds)->get()->getResultArray(),
            'service_id'
        );
        if ($serviceIds !== []) {
            $rows = $this->db->table('service_tags st')
                ->select('t.id, COUNT(*) AS freq')
                ->join('tags t', 't.id = st.tag_id')
                ->whereIn('st.service_id', array_map('intval', $serviceIds))
                ->whereNotIn('st.tag_id', $cleanIds)
                ->where('t.status', 'approved')
                ->groupBy('t.id')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $tid = (int) $row['id'];
                $scores[$tid] = ($scores[$tid] ?? 0) + (int) $row['freq'];
            }
        }

        if ($scores === []) {
            return $this->where('status', 'approved')
                ->whereNotIn('id', $cleanIds)
                ->orderBy('usage_count', 'DESC')
                ->orderBy('name', 'ASC')
                ->limit($limit)
                ->findAll();
        }

        arsort($scores);
        $topIds = array_slice(array_keys($scores), 0, $limit);

        $tags = $this->where('status', 'approved')->whereIn('id', $topIds)->findAll();
        $byId = [];
        foreach ($tags as $tag) {
            $byId[(int) $tag['id']] = $tag;
        }

        $ordered = [];
        foreach ($topIds as $tid) {
            if (isset($byId[$tid])) {
                $ordered[] = $byId[$tid];
            }
        }

        return $ordered;
    }

    public function getTagIdsForProvider(int $providerId): array
    {
        $rows = $this->db->table('provider_tags')
            ->select('tag_id')
            ->where('provider_id', $providerId)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['tag_id'], $rows);
    }

    public function getTagsForProvider(int $providerId, bool $onlyApproved = true): array
    {
        $builder = $this->db->table('provider_tags pt')
            ->select('t.*')
            ->join('tags t', 't.id = pt.tag_id')
            ->where('pt.provider_id', $providerId)
            ->orderBy('t.usage_count', 'DESC')
            ->orderBy('t.name', 'ASC');

        if ($onlyApproved) {
            $builder->where('t.status', 'approved');
        }

        return $builder->get()->getResultArray();
    }

    public function getTagIdsForService(int $serviceId): array
    {
        $rows = $this->db->table('service_tags')
            ->select('tag_id')
            ->where('service_id', $serviceId)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['tag_id'], $rows);
    }

    public function getTagsForService(int $serviceId, bool $onlyApproved = true): array
    {
        $builder = $this->db->table('service_tags st')
            ->select('t.*')
            ->join('tags t', 't.id = st.tag_id')
            ->where('st.service_id', $serviceId)
            ->orderBy('t.usage_count', 'DESC')
            ->orderBy('t.name', 'ASC');

        if ($onlyApproved) {
            $builder->where('t.status', 'approved');
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Bulk fetch approved tags for many providers (avoids N+1 queries).
     *
     * @param int[] $providerIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getTagsForProvidersBulk(array $providerIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $providerIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($cleanIds === []) {
            return [];
        }

        $rows = $this->db->table('provider_tags pt')
            ->select('pt.provider_id, t.id, t.name, t.slug, t.type')
            ->join('tags t', 't.id = pt.tag_id')
            ->whereIn('pt.provider_id', $cleanIds)
            ->where('t.status', 'approved')
            ->orderBy('t.usage_count', 'DESC')
            ->orderBy('t.name', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $pid = (int) $row['provider_id'];
            $grouped[$pid][] = [
                'id'   => (int) $row['id'],
                'name' => $row['name'],
                'slug' => $row['slug'],
                'type' => $row['type'],
            ];
        }

        return $grouped;
    }

    /**
     * Bulk fetch approved tags for many services (avoids N+1 queries).
     *
     * @param int[] $serviceIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getTagsForServicesBulk(array $serviceIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $serviceIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($cleanIds === []) {
            return [];
        }

        $rows = $this->db->table('service_tags st')
            ->select('st.service_id, t.id, t.name, t.slug, t.type')
            ->join('tags t', 't.id = st.tag_id')
            ->whereIn('st.service_id', $cleanIds)
            ->where('t.status', 'approved')
            ->orderBy('t.usage_count', 'DESC')
            ->orderBy('t.name', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $sid = (int) $row['service_id'];
            $grouped[$sid][] = [
                'id'   => (int) $row['id'],
                'name' => $row['name'],
                'slug' => $row['slug'],
                'type' => $row['type'],
            ];
        }

        return $grouped;
    }

    public function syncProviderTags(int $providerId, array $tagIds): void
    {
        $oldIds = $this->getTagIdsForProvider($providerId);
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tagIds),
            static fn (int $id): bool => $id > 0
        )));

        $validIds = [];
        if ($cleanIds !== []) {
            $validIds = array_map(
                'intval',
                array_column(
                    $this->db->table('tags')
                        ->select('id')
                        ->whereIn('id', $cleanIds)
                        ->where('status', 'approved')
                        ->get()
                        ->getResultArray(),
                    'id'
                )
            );
        }

        $this->db->transStart();
        $this->db->table('provider_tags')->where('provider_id', $providerId)->delete();

        if ($validIds !== []) {
            $now  = date('Y-m-d H:i:s');
            $rows = [];
            foreach ($validIds as $tid) {
                $rows[] = [
                    'provider_id' => $providerId,
                    'tag_id'      => $tid,
                    'created_at'  => $now,
                ];
            }
            $this->db->table('provider_tags')->insertBatch($rows);
        }
        $this->db->transComplete();

        $affected = array_values(array_unique(array_merge($oldIds, $validIds)));
        if ($affected !== []) {
            $this->recalculateUsageCounts($affected);
        }
    }

    public function syncServiceTags(int $serviceId, array $tagIds): void
    {
        $oldIds = $this->getTagIdsForService($serviceId);
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tagIds),
            static fn (int $id): bool => $id > 0
        )));

        $validIds = [];
        if ($cleanIds !== []) {
            $validIds = array_map(
                'intval',
                array_column(
                    $this->db->table('tags')
                        ->select('id')
                        ->whereIn('id', $cleanIds)
                        ->where('status', 'approved')
                        ->get()
                        ->getResultArray(),
                    'id'
                )
            );
        }

        $this->db->transStart();
        $this->db->table('service_tags')->where('service_id', $serviceId)->delete();

        if ($validIds !== []) {
            $now  = date('Y-m-d H:i:s');
            $rows = [];
            foreach ($validIds as $tid) {
                $rows[] = [
                    'service_id' => $serviceId,
                    'tag_id'     => $tid,
                    'created_at' => $now,
                ];
            }
            $this->db->table('service_tags')->insertBatch($rows);
        }
        $this->db->transComplete();

        $affected = array_values(array_unique(array_merge($oldIds, $validIds)));
        if ($affected !== []) {
            $this->recalculateUsageCounts($affected);
        }
    }

    public function recalculateUsageCounts(array $tagIds = []): void
    {
        if ($tagIds === []) {
            $tagIds = array_map(
                'intval',
                array_column($this->db->table('tags')->select('id')->get()->getResultArray(), 'id')
            );
        }

        foreach (array_unique(array_map('intval', $tagIds)) as $tid) {
            if ($tid <= 0) {
                continue;
            }
            $pCount = $this->db->table('provider_tags')->where('tag_id', $tid)->countAllResults();
            $sCount = $this->db->table('service_tags')->where('tag_id', $tid)->countAllResults();
            $this->db->table('tags')->where('id', $tid)->update([
                'usage_count' => $pCount + $sCount,
            ]);
        }
    }

    public function getProviderSuggestions(int $userId): array
    {
        return $this->where('suggested_by', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function suggestTag(string $name, string $type, int $userId, ?string $description = null): array
    {
        $cleanName = trim((string) preg_replace('/\s+/', ' ', $name));
        $slug      = SlugHelper::slugify($cleanName);
        $cleanType = in_array($type, self::VALID_TYPES, true) ? $type : 'skill';

        $existing = $this->where('slug', $slug)->first();
        if (is_array($existing)) {
            if ($existing['status'] === 'approved') {
                return [
                    'ok'      => false,
                    'status'  => 'exists_approved',
                    'message' => 'The tag "' . $existing['name'] . '" already exists and is available to select above.',
                    'tag'     => $existing,
                ];
            }
            if ($existing['status'] === 'pending') {
                return [
                    'ok'      => false,
                    'status'  => 'exists_pending',
                    'message' => 'The tag "' . $existing['name'] . '" has already been suggested and is awaiting admin approval.',
                    'tag'     => $existing,
                ];
            }
            return [
                'ok'      => false,
                'status'  => 'exists_rejected',
                'message' => 'The tag "' . $existing['name'] . '" was previously reviewed and declined by an administrator.',
                'tag'     => $existing,
            ];
        }

        $id = (int) $this->insert([
            'name'         => $cleanName,
            'slug'         => $slug,
            'type'         => $cleanType,
            'description'  => $description !== null && trim($description) !== '' ? trim($description) : null,
            'status'       => 'pending',
            'suggested_by' => $userId,
            'usage_count'  => 0,
        ], true);

        return [
            'ok'      => true,
            'status'  => 'created',
            'message' => 'Your tag suggestion "' . $cleanName . '" has been submitted for admin approval.',
            'tag'     => $this->find($id),
        ];
    }

    public function getAdminTags(array $filters = []): array
    {
        $builder = $this->db->table('tags t')
            ->select(
                't.*, su.name AS suggester_name, su.email AS suggester_email, '
                . 'au.name AS approver_name, '
                . '(SELECT COUNT(*) FROM ' . $this->db->prefixTable('provider_tags') . ' pt WHERE pt.tag_id = t.id) AS provider_count, '
                . '(SELECT COUNT(*) FROM ' . $this->db->prefixTable('service_tags') . ' st WHERE st.tag_id = t.id) AS service_count'
            )
            ->join('users su', 'su.id = t.suggested_by', 'left')
            ->join('users au', 'au.id = t.approved_by', 'left');

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, self::VALID_STATUSES, true)) {
            $builder->where('t.status', $status);
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if (in_array($type, self::VALID_TYPES, true)) {
            $builder->where('t.type', $type);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('t.name', $search)
                ->orLike('t.slug', $search)
                ->orLike('t.description', $search)
                ->groupEnd();
        }

        $builder->orderBy("CASE WHEN t.status = 'pending' THEN 0 WHEN t.status = 'approved' THEN 1 ELSE 2 END", '', false)
            ->orderBy('t.usage_count', 'DESC')
            ->orderBy('t.name', 'ASC');

        return $builder->get()->getResultArray();
    }
}
