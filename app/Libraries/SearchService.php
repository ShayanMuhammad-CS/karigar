<?php

namespace App\Libraries;

use App\Models\TagModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class SearchService
{
    private BaseConnection $db;
    private TagModel $tagModel;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db       = $db ?? Database::connect();
        $this->tagModel = new TagModel();
    }

    /**
     * Advanced provider search with relevance scoring, multi-facet filtering, and pagination.
     * Compatible with both MySQLi and SQLite3.
     */
    public function searchProviders(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(48, $perPage));

        $query        = trim((string) ($filters['q'] ?? ''));
        $tokens       = $this->tokenize($query);
        $categoryId   = (int) ($filters['category_id'] ?? 0);
        $serviceId    = (int) ($filters['service_id'] ?? 0);
        $city         = trim((string) ($filters['city'] ?? ''));
        $area         = trim((string) ($filters['area'] ?? ''));
        $minRating    = (float) ($filters['min_rating'] ?? 0);
        $minPrice     = isset($filters['min_price']) && $filters['min_price'] !== '' ? (float) $filters['min_price'] : null;
        $maxPrice     = isset($filters['max_price']) && $filters['max_price'] !== '' ? (float) $filters['max_price'] : null;
        $availability = trim((string) ($filters['availability'] ?? ''));
        $verifiedOnly = ! empty($filters['verified_only']);
        $sort         = trim((string) ($filters['sort'] ?? 'relevance'));
        $tagSlugs     = $this->parseTagSlugs($filters['tag'] ?? ($filters['tags'] ?? []));

        // Fetch base providers with ratings & user info (portable across SQLite3 and MySQLi)
        $builder = $this->db->table('provider_profiles pp')
            ->select(
                'pp.*, u.name, u.email, u.phone, u.profile_photo, u.created_at AS member_since, '
                . 'COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, '
                . 'COUNT(DISTINCT r.id) AS review_count'
            )
            ->join('users u', 'u.id = pp.user_id')
            ->join('reviews r', 'r.provider_id = pp.id', 'left')
            ->where('u.role', 'provider')
            ->where('u.is_active', 1)
            ->groupBy('pp.id');

        if ($verifiedOnly) {
            $builder->where('pp.verification_status', 'verified');
        }

        if ($city !== '') {
            $builder->like('pp.city', $city);
        }

        if ($area !== '') {
            $builder->like('pp.service_areas', $area);
        }

        $rows = $builder->get()->getResultArray();
        if ($rows === []) {
            return $this->emptyPaginated($page, $perPage, $this->tagModel->getPopularTags(8));
        }

        $providerIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);

        // Bulk load services (with categories & starting_price)
        $servicesByProvider = $this->getServicesForProvidersBulk($providerIds);
        // Bulk load approved tags
        $tagsByProvider = $this->tagModel->getTagsForProvidersBulk($providerIds);
        // Bulk load quote price bounds as fallback when starting_price is null
        $quotePrices = $this->getQuotePriceRangesForProvidersBulk($providerIds);

        // Resolve requested tag IDs for related tag computation
        $activeTagIds = [];
        if ($tagSlugs !== []) {
            $matchedTags = $this->db->table('tags')
                ->select('id, slug')
                ->whereIn('slug', $tagSlugs)
                ->where('status', 'approved')
                ->get()
                ->getResultArray();
            $activeTagIds = array_map(static fn (array $t): int => (int) $t['id'], $matchedTags);
            // If user filtered by a nonexistent tag slug, return empty set
            if (count($activeTagIds) === 0) {
                return $this->emptyPaginated($page, $perPage, $this->tagModel->getPopularTags(8));
            }
        }

        $results = [];
        foreach ($rows as $provider) {
            $pid      = (int) $provider['id'];
            $services = $servicesByProvider[$pid] ?? [];
            $tags     = $tagsByProvider[$pid] ?? [];

            // Category filter
            if ($categoryId > 0) {
                $hasCat = false;
                foreach ($services as $srv) {
                    if ((int) $srv['category_id'] === $categoryId) {
                        $hasCat = true;
                        break;
                    }
                }
                if (! $hasCat) {
                    continue;
                }
            }

            // Service filter
            if ($serviceId > 0) {
                $hasSrv = false;
                foreach ($services as $srv) {
                    if ((int) $srv['service_id'] === $serviceId) {
                        $hasSrv = true;
                        break;
                    }
                }
                if (! $hasSrv) {
                    continue;
                }
            }

            // Compute price range for this provider
            $priceValues = [];
            foreach ($services as $srv) {
                if ($srv['starting_price'] !== null && (float) $srv['starting_price'] > 0) {
                    $priceValues[] = (float) $srv['starting_price'];
                }
            }
            if ($priceValues === [] && isset($quotePrices[$pid])) {
                $priceValues[] = $quotePrices[$pid]['min'];
                $priceValues[] = $quotePrices[$pid]['max'];
            }
            $pMin = $priceValues !== [] ? min($priceValues) : null;
            $pMax = $priceValues !== [] ? max($priceValues) : null;

            // Price filter
            if ($minPrice !== null && $minPrice > 0) {
                if ($pMax === null || $pMax < $minPrice) {
                    continue;
                }
            }
            if ($maxPrice !== null && $maxPrice > 0) {
                if ($pMin === null || $pMin > $maxPrice) {
                    continue;
                }
            }

            // Minimum rating filter
            $avgRating = (float) $provider['avg_rating'];
            if ($minRating > 0 && $avgRating < $minRating) {
                continue;
            }

            // Availability filter
            if ($availability !== '' && ! $this->matchesAvailability((string) ($provider['availability'] ?? ''), $availability)) {
                continue;
            }

            // Tag filter (match ANY requested tag if multiple? Or ALL? Using ALL makes multi-tag narrowing intuitive)
            if ($tagSlugs !== []) {
                $providerTagSlugs = array_column($tags, 'slug');
                $missingTag = false;
                foreach ($tagSlugs as $reqSlug) {
                    if (! in_array($reqSlug, $providerTagSlugs, true)) {
                        $missingTag = true;
                        break;
                    }
                }
                if ($missingTag) {
                    continue;
                }
            }

            // Keyword relevance scoring across name, skill/service, tag, category, description, location
            $score = 0.0;
            if ($tokens !== []) {
                $score = $this->scoreProvider($provider, $services, $tags, $query, $tokens);
                if ($score <= 0) {
                    continue;
                }
            }

            // Quality / trust tie-breakers
            $trustBonus = ($provider['verification_status'] === 'verified' ? 20.0 : ($provider['verification_status'] === 'pending' ? 5.0 : 0.0))
                + ($avgRating * 2.5)
                + min(10.0, (float) $provider['experience'] * 0.6);

            $provider['tags']              = $tags;
            $provider['services_list']     = $services;
            $provider['offered_services']  = implode(', ', array_column($services, 'service_name'));
            $provider['min_price']         = $pMin;
            $provider['max_price']         = $pMax;
            $provider['relevance_score']   = round($score + $trustBonus, 2);
            $provider['keyword_match']     = $score;

            $results[] = $provider;
        }

        // Sort results
        usort($results, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'rating' => [(float) $b['avg_rating'], (int) $b['review_count'], (int) $b['experience']]
                    <=> [(float) $a['avg_rating'], (int) $a['review_count'], (int) $a['experience']],
                'experience' => [(int) $b['experience'], (float) $b['avg_rating']]
                    <=> [(int) $a['experience'], (float) $a['avg_rating']],
                'price_asc' => self::compareNullablePrice($a['min_price'], $b['min_price'], 'asc'),
                'price_desc' => self::compareNullablePrice($a['max_price'], $b['max_price'], 'desc'),
                'newest' => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')),
                default => [(float) $b['relevance_score'], (float) $b['avg_rating'], (int) $b['experience']]
                    <=> [(float) $a['relevance_score'], (float) $a['avg_rating'], (int) $a['experience']],
            };
        });

        $total      = count($results);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;
        $pagedItems = array_slice($results, $offset, $perPage);

        // Compute related tags from active tag filters or returned items
        $relatedTagIds = $activeTagIds;
        if ($relatedTagIds === []) {
            foreach ($pagedItems as $item) {
                foreach ($item['tags'] as $t) {
                    $relatedTagIds[] = (int) $t['id'];
                }
            }
            $relatedTagIds = array_slice(array_values(array_unique($relatedTagIds)), 0, 5);
        }

        $relatedTags = $this->tagModel->getRelatedTags($relatedTagIds, 8);

        return [
            'items'        => $pagedItems,
            'total'        => $total,
            'page'         => $page,
            'per_page'     => $perPage,
            'total_pages'  => $totalPages,
            'related_tags' => $relatedTags,
        ];
    }

    /**
     * Advanced service search with tags, location, price range, relevance sorting, and pagination.
     */
    public function searchServices(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(48, $perPage));

        $query      = trim((string) ($filters['q'] ?? ''));
        $tokens     = $this->tokenize($query);
        $categoryId = (int) ($filters['category_id'] ?? 0);
        $city       = trim((string) ($filters['city'] ?? ''));
        $minPrice   = isset($filters['min_price']) && $filters['min_price'] !== '' ? (float) $filters['min_price'] : null;
        $maxPrice   = isset($filters['max_price']) && $filters['max_price'] !== '' ? (float) $filters['max_price'] : null;
        $sort       = trim((string) ($filters['sort'] ?? 'relevance'));
        $tagSlugs   = $this->parseTagSlugs($filters['tag'] ?? ($filters['tags'] ?? []));

        $builder = $this->db->table('services s')
            ->select('s.*, c.name AS category_name')
            ->join('categories c', 'c.id = s.category_id');

        if ($categoryId > 0) {
            $builder->where('s.category_id', $categoryId);
        }

        $rows = $builder->get()->getResultArray();
        if ($rows === []) {
            return $this->emptyPaginated($page, $perPage, $this->tagModel->getPopularTags(8));
        }

        $serviceIds     = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $tagsByService  = $this->tagModel->getTagsForServicesBulk($serviceIds);
        $statsByService = $this->getProviderStatsForServicesBulk($serviceIds, $city);

        $activeTagIds = [];
        if ($tagSlugs !== []) {
            $matchedTags = $this->db->table('tags')
                ->select('id')
                ->whereIn('slug', $tagSlugs)
                ->where('status', 'approved')
                ->get()
                ->getResultArray();
            $activeTagIds = array_map(static fn (array $t): int => (int) $t['id'], $matchedTags);
            if ($activeTagIds === []) {
                return $this->emptyPaginated($page, $perPage, $this->tagModel->getPopularTags(8));
            }
        }

        $results = [];
        foreach ($rows as $service) {
            $sid   = (int) $service['id'];
            $tags  = $tagsByService[$sid] ?? [];
            $stats = $statsByService[$sid] ?? ['provider_count' => 0, 'min_price' => null, 'max_price' => null];

            if ($city !== '' && $stats['provider_count'] === 0) {
                continue;
            }

            if ($minPrice !== null && $minPrice > 0) {
                if ($stats['max_price'] === null || $stats['max_price'] < $minPrice) {
                    continue;
                }
            }
            if ($maxPrice !== null && $maxPrice > 0) {
                if ($stats['min_price'] === null || $stats['min_price'] > $maxPrice) {
                    continue;
                }
            }

            if ($tagSlugs !== []) {
                $srvTagSlugs = array_column($tags, 'slug');
                $missingTag  = false;
                foreach ($tagSlugs as $reqSlug) {
                    if (! in_array($reqSlug, $srvTagSlugs, true)) {
                        $missingTag = true;
                        break;
                    }
                }
                if ($missingTag) {
                    continue;
                }
            }

            $score = 0.0;
            if ($tokens !== []) {
                $score = $this->scoreService($service, $tags, $query, $tokens);
                if ($score <= 0) {
                    continue;
                }
            }

            $service['tags']            = $tags;
            $service['provider_count']  = $stats['provider_count'];
            $service['min_price']       = $stats['min_price'];
            $service['max_price']       = $stats['max_price'];
            $service['relevance_score'] = round($score + ($stats['provider_count'] * 1.5), 2);
            $results[]                  = $service;
        }

        usort($results, static function (array $a, array $b) use ($sort, $tokens): int {
            return match ($sort) {
                'popular' => [(int) $b['provider_count'], strcmp((string) $a['name'], (string) $b['name'])]
                    <=> [(int) $a['provider_count'], 0],
                'name' => strcasecmp((string) $a['name'], (string) $b['name']),
                'price_asc' => self::compareNullablePrice($a['min_price'], $b['min_price'], 'asc'),
                'price_desc' => self::compareNullablePrice($a['max_price'], $b['max_price'], 'desc'),
                default => $tokens !== []
                    ? ([(float) $b['relevance_score'], (int) $b['provider_count']] <=> [(float) $a['relevance_score'], (int) $a['provider_count']])
                    : (strcasecmp((string) $a['category_name'], (string) $b['category_name']) ?: strcasecmp((string) $a['name'], (string) $b['name'])),
            };
        });

        $total      = count($results);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;
        $pagedItems = array_slice($results, $offset, $perPage);

        $relatedTagIds = $activeTagIds;
        if ($relatedTagIds === []) {
            foreach ($pagedItems as $item) {
                foreach ($item['tags'] as $t) {
                    $relatedTagIds[] = (int) $t['id'];
                }
            }
            $relatedTagIds = array_slice(array_values(array_unique($relatedTagIds)), 0, 5);
        }

        return [
            'items'        => $pagedItems,
            'total'        => $total,
            'page'         => $page,
            'per_page'     => $perPage,
            'total_pages'  => $totalPages,
            'related_tags' => $this->tagModel->getRelatedTags($relatedTagIds, 8),
        ];
    }

    /**
     * Smart grouped autocomplete suggestions for search inputs.
     */
    public function suggest(string $query, int $limit = 8): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 1) {
            return [
                'query'      => '',
                'tags'       => $this->tagModel->getPopularTags(6),
                'services'   => [],
                'providers'  => [],
                'categories' => [],
                'locations'  => [],
            ];
        }

        $tags = $this->db->table('tags')
            ->select('id, name, slug, type, usage_count')
            ->where('status', 'approved')
            ->groupStart()
                ->like('name', $q)
                ->orLike('slug', SlugHelper::slugify($q))
            ->groupEnd()
            ->orderBy('usage_count', 'DESC')
            ->limit(min(5, $limit))
            ->get()
            ->getResultArray();

        $services = $this->db->table('services s')
            ->select('s.id, s.name, s.slug, c.name AS category_name')
            ->join('categories c', 'c.id = s.category_id')
            ->groupStart()
                ->like('s.name', $q)
                ->orLike('s.description', $q)
                ->orLike('c.name', $q)
            ->groupEnd()
            ->orderBy('s.name', 'ASC')
            ->limit(min(5, $limit))
            ->get()
            ->getResultArray();

        $providers = $this->db->table('provider_profiles pp')
            ->select('pp.id, u.name, pp.city, pp.verification_status')
            ->join('users u', 'u.id = pp.user_id')
            ->where('u.role', 'provider')
            ->where('u.is_active', 1)
            ->groupStart()
                ->like('u.name', $q)
                ->orLike('pp.city', $q)
                ->orLike('pp.service_areas', $q)
            ->groupEnd()
            ->orderBy("CASE WHEN pp.verification_status = 'verified' THEN 0 ELSE 1 END", '', false)
            ->orderBy('pp.experience', 'DESC')
            ->limit(min(5, $limit))
            ->get()
            ->getResultArray();

        $categories = $this->db->table('categories')
            ->select('id, name')
            ->like('name', $q)
            ->orderBy('name', 'ASC')
            ->limit(3)
            ->get()
            ->getResultArray();

        $cities = $this->db->table('provider_profiles')
            ->select('city')
            ->distinct()
            ->like('city', $q)
            ->orderBy('city', 'ASC')
            ->limit(4)
            ->get()
            ->getResultArray();

        return [
            'query'      => $q,
            'tags'       => $tags,
            'services'   => $services,
            'providers'  => $providers,
            'categories' => $categories,
            'locations'  => array_values(array_filter(array_column($cities, 'city'))),
        ];
    }

    /**
     * Weighted relevance scoring for providers across all searchable fields.
     */
    private function scoreProvider(array $provider, array $services, array $tags, string $rawQuery, array $tokens): float
    {
        $name        = mb_strtolower((string) ($provider['name'] ?? ''));
        $description = mb_strtolower((string) ($provider['description'] ?? ''));
        $city        = mb_strtolower((string) ($provider['city'] ?? ''));
        $areas       = mb_strtolower((string) ($provider['service_areas'] ?? ''));
        $avail       = mb_strtolower((string) ($provider['availability'] ?? ''));
        $srvNames    = mb_strtolower(implode(' ', array_column($services, 'service_name')));
        $catNames    = mb_strtolower(implode(' ', array_column($services, 'category_name')));
        $srvDescs    = mb_strtolower(implode(' ', array_column($services, 'service_description')));
        $tagNames    = mb_strtolower(implode(' ', array_column($tags, 'name')));
        $tagSlugs    = mb_strtolower(implode(' ', array_column($tags, 'slug')));

        $rawLower = mb_strtolower($rawQuery);
        $score    = 0.0;

        // Exact phrase boosts
        if ($rawLower !== '') {
            if ($name === $rawLower) {
                $score += 60.0;
            } elseif (str_contains($name, $rawLower)) {
                $score += 32.0;
            }
            if (str_contains($tagNames, $rawLower) || str_contains($tagSlugs, SlugHelper::slugify($rawLower))) {
                $score += 28.0;
            }
            if (str_contains($srvNames, $rawLower)) {
                $score += 24.0;
            }
            if (str_contains($catNames, $rawLower)) {
                $score += 18.0;
            }
            if (str_contains($city, $rawLower) || str_contains($areas, $rawLower)) {
                $score += 16.0;
            }
        }

        $matchedTokens = 0;
        foreach ($tokens as $tok) {
            $tokenHit = false;
            if (str_contains($name, $tok)) {
                $score += 18.0;
                $tokenHit = true;
            }
            if (str_contains($tagNames, $tok) || str_contains($tagSlugs, $tok)) {
                $score += 16.0;
                $tokenHit = true;
            }
            if (str_contains($srvNames, $tok)) {
                $score += 14.0;
                $tokenHit = true;
            }
            if (str_contains($catNames, $tok)) {
                $score += 10.0;
                $tokenHit = true;
            }
            if (str_contains($city, $tok) || str_contains($areas, $tok)) {
                $score += 9.0;
                $tokenHit = true;
            }
            if (str_contains($description, $tok) || str_contains($srvDescs, $tok)) {
                $score += 6.0;
                $tokenHit = true;
            }
            if (str_contains($avail, $tok)) {
                $score += 4.0;
                $tokenHit = true;
            }

            if ($tokenHit) {
                $matchedTokens++;
            }
        }

        if ($matchedTokens === 0) {
            return 0.0;
        }

        // Bonus when all query tokens match
        if ($matchedTokens === count($tokens) && count($tokens) > 1) {
            $score += 15.0;
        }

        return $score;
    }

    /**
     * Weighted relevance scoring for services across name, tags, category, and description.
     */
    private function scoreService(array $service, array $tags, string $rawQuery, array $tokens): float
    {
        $name        = mb_strtolower((string) ($service['name'] ?? ''));
        $description = mb_strtolower((string) ($service['description'] ?? ''));
        $category    = mb_strtolower((string) ($service['category_name'] ?? ''));
        $tagNames    = mb_strtolower(implode(' ', array_column($tags, 'name')));
        $tagSlugs    = mb_strtolower(implode(' ', array_column($tags, 'slug')));

        $rawLower = mb_strtolower($rawQuery);
        $score    = 0.0;

        if ($rawLower !== '') {
            if ($name === $rawLower) {
                $score += 60.0;
            } elseif (str_contains($name, $rawLower)) {
                $score += 34.0;
            }
            if (str_contains($tagNames, $rawLower) || str_contains($tagSlugs, SlugHelper::slugify($rawLower))) {
                $score += 26.0;
            }
            if (str_contains($category, $rawLower)) {
                $score += 18.0;
            }
        }

        $matchedTokens = 0;
        foreach ($tokens as $tok) {
            $tokenHit = false;
            if (str_contains($name, $tok)) {
                $score += 18.0;
                $tokenHit = true;
            }
            if (str_contains($tagNames, $tok) || str_contains($tagSlugs, $tok)) {
                $score += 15.0;
                $tokenHit = true;
            }
            if (str_contains($category, $tok)) {
                $score += 10.0;
                $tokenHit = true;
            }
            if (str_contains($description, $tok)) {
                $score += 6.0;
                $tokenHit = true;
            }
            if ($tokenHit) {
                $matchedTokens++;
            }
        }

        if ($matchedTokens === 0) {
            return 0.0;
        }

        if ($matchedTokens === count($tokens) && count($tokens) > 1) {
            $score += 14.0;
        }

        return $score;
    }

    private function tokenize(string $query): array
    {
        $clean = trim(mb_strtolower($query));
        if ($clean === '') {
            return [];
        }
        $parts = preg_split('/[\s,;]+/', $clean) ?: [];

        return array_values(array_unique(array_filter(
            $parts,
            static fn (string $t): bool => mb_strlen($t) >= 2
        )));
    }

    private function parseTagSlugs(mixed $raw): array
    {
        if (is_string($raw)) {
            $parts = explode(',', $raw);
        } elseif (is_array($raw)) {
            $parts = $raw;
        } else {
            return [];
        }

        $slugs = [];
        foreach ($parts as $item) {
            $slug = SlugHelper::slugify((string) $item);
            if ($slug !== '' && $slug !== 'item') {
                $slugs[] = $slug;
            }
        }

        return array_values(array_unique($slugs));
    }

    private function matchesAvailability(string $providerAvailability, string $filter): bool
    {
        $avail = mb_strtolower(trim($providerAvailability));
        $key   = mb_strtolower(trim($filter));

        if ($avail === '') {
            return false;
        }

        return match ($key) {
            'daily'     => str_contains($avail, 'daily') || str_contains($avail, 'every day') || str_contains($avail, '24/7'),
            'weekends'  => str_contains($avail, 'weekend') || str_contains($avail, 'daily') || str_contains($avail, 'sun'),
            'weekdays'  => str_contains($avail, 'mon') || str_contains($avail, 'daily') || str_contains($avail, 'weekday'),
            'emergency' => str_contains($avail, '24/7') || str_contains($avail, 'emergency') || str_contains($avail, 'daily'),
            default     => str_contains($avail, $key),
        };
    }

    private function getServicesForProvidersBulk(array $providerIds): array
    {
        if ($providerIds === []) {
            return [];
        }

        $rows = $this->db->table('provider_services ps')
            ->select('ps.provider_id, ps.service_id, ps.starting_price, s.name AS service_name, s.slug AS service_slug, s.description AS service_description, c.id AS category_id, c.name AS category_name')
            ->join('services s', 's.id = ps.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->whereIn('ps.provider_id', $providerIds)
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['provider_id']][] = $row;
        }

        return $grouped;
    }

    private function getQuotePriceRangesForProvidersBulk(array $providerIds): array
    {
        if ($providerIds === []) {
            return [];
        }

        $rows = $this->db->table('quotations')
            ->select('provider_id, MIN(price) AS min_price, MAX(price) AS max_price')
            ->whereIn('provider_id', $providerIds)
            ->where('price >', 0)
            ->groupBy('provider_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['provider_id']] = [
                'min' => (float) $row['min_price'],
                'max' => (float) $row['max_price'],
            ];
        }

        return $map;
    }

    private function getProviderStatsForServicesBulk(array $serviceIds, string $city = ''): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $builder = $this->db->table('provider_services ps')
            ->select('ps.service_id, COUNT(DISTINCT ps.provider_id) AS provider_count, MIN(ps.starting_price) AS min_price, MAX(ps.starting_price) AS max_price')
            ->join('provider_profiles pp', 'pp.id = ps.provider_id')
            ->join('users u', 'u.id = pp.user_id')
            ->where('u.is_active', 1)
            ->whereIn('ps.service_id', $serviceIds)
            ->groupBy('ps.service_id');

        if ($city !== '') {
            $builder->like('pp.city', $city);
        }

        $rows = $builder->get()->getResultArray();
        $map  = [];
        foreach ($rows as $row) {
            $map[(int) $row['service_id']] = [
                'provider_count' => (int) $row['provider_count'],
                'min_price'      => $row['min_price'] !== null ? (float) $row['min_price'] : null,
                'max_price'      => $row['max_price'] !== null ? (float) $row['max_price'] : null,
            ];
        }

        return $map;
    }

    private static function compareNullablePrice(?float $a, ?float $b, string $dir): int
    {
        if ($a === null && $b === null) {
            return 0;
        }
        if ($a === null) {
            return 1;
        }
        if ($b === null) {
            return -1;
        }

        return $dir === 'asc' ? ($a <=> $b) : ($b <=> $a);
    }

    private function emptyPaginated(int $page, int $perPage, array $relatedTags): array
    {
        return [
            'items'        => [],
            'total'        => 0,
            'page'         => $page,
            'per_page'     => $perPage,
            'total_pages'  => 1,
            'related_tags' => $relatedTags,
        ];
    }
}
