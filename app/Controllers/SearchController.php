<?php

namespace App\Controllers;

use App\Libraries\SearchService;
use App\Models\CategoryModel;
use App\Models\ProviderProfileModel;
use App\Models\ServiceModel;
use App\Models\TagModel;
use CodeIgniter\HTTP\ResponseInterface;

class SearchController extends BaseController
{
    public function index(): string
    {
        $tab = trim((string) ($this->request->getGet('type') ?? 'all'));
        if (! in_array($tab, ['all', 'providers', 'services'], true)) {
            $tab = 'all';
        }

        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 12;

        $filters = [
            'q'             => trim((string) ($this->request->getGet('q') ?? '')),
            'tag'           => trim((string) ($this->request->getGet('tag') ?? '')),
            'category_id'   => (int) ($this->request->getGet('category_id') ?? 0),
            'service_id'    => (int) ($this->request->getGet('service_id') ?? 0),
            'city'          => trim((string) ($this->request->getGet('city') ?? '')),
            'area'          => trim((string) ($this->request->getGet('area') ?? '')),
            'min_rating'    => (float) ($this->request->getGet('min_rating') ?? 0),
            'min_price'     => trim((string) ($this->request->getGet('min_price') ?? '')),
            'max_price'     => trim((string) ($this->request->getGet('max_price') ?? '')),
            'availability'  => trim((string) ($this->request->getGet('availability') ?? '')),
            'verified_only' => (bool) $this->request->getGet('verified_only'),
            'sort'          => trim((string) ($this->request->getGet('sort') ?? 'relevance')),
        ];

        $searchService = new SearchService();
        $tagModel      = new TagModel();
        $categoryModel = new CategoryModel();
        $providerModel = new ProviderProfileModel();

        $providerLimit = $tab === 'all' ? 6 : $perPage;
        $serviceLimit  = $tab === 'all' ? 6 : $perPage;

        $providerResult = ($tab === 'services')
            ? ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'total_pages' => 1, 'related_tags' => []]
            : $searchService->searchProviders($filters, $tab === 'providers' ? $page : 1, $providerLimit);

        $serviceResult = ($tab === 'providers')
            ? ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'total_pages' => 1, 'related_tags' => []]
            : $searchService->searchServices($filters, $tab === 'services' ? $page : 1, $serviceLimit);

        $relatedTags = $tab === 'services' ? $serviceResult['related_tags'] : $providerResult['related_tags'];
        if ($relatedTags === []) {
            $relatedTags = $tagModel->getPopularTags(10);
        }

        $activeTag = $filters['tag'] !== '' ? $tagModel->findBySlug($filters['tag']) : null;

        $titleParts = ['Search'];
        if ($filters['q'] !== '') {
            $titleParts[] = '"' . $filters['q'] . '"';
        } elseif ($activeTag !== null) {
            $titleParts[] = '#' . $activeTag['name'];
        }
        if ($filters['city'] !== '') {
            $titleParts[] = 'in ' . $filters['city'];
        }

        return view('search/index', [
            'title'          => implode(' ', $titleParts) . ' — Karigar',
            'metaDescription' => 'Search verified local service providers and services on Karigar by skill, tag, category, location, rating, price, and availability.',
            'tab'            => $tab,
            'filters'        => $filters,
            'activeTag'      => $activeTag,
            'providerResult' => $providerResult,
            'serviceResult'  => $serviceResult,
            'categories'     => $categoryModel->orderBy('name', 'ASC')->findAll(),
            'cities'         => $providerModel->getDistinctCities(),
            'popularTags'    => $tagModel->getPopularTags(14),
            'relatedTags'    => $relatedTags,
        ]);
    }

    public function suggest(): ResponseInterface
    {
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $suggestions = (new SearchService())->suggest($q, 8);

        return $this->response
            ->setHeader('Cache-Control', 'public, max-age=60')
            ->setJSON($suggestions);
    }

    public function sitemap(): ResponseInterface
    {
        $urls = [
            ['loc' => site_url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => site_url('search'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => site_url('services'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => site_url('providers'), 'priority' => '0.9', 'changefreq' => 'daily'],
        ];

        $services = (new ServiceModel())->select('slug, updated_at, created_at')->findAll();
        foreach ($services as $srv) {
            if (! empty($srv['slug'])) {
                $urls[] = [
                    'loc'        => site_url('services/' . $srv['slug']),
                    'lastmod'    => date('Y-m-d', strtotime((string) ($srv['updated_at'] ?: $srv['created_at']))),
                    'priority'   => '0.8',
                    'changefreq' => 'weekly',
                ];
            }
        }

        $tags = (new TagModel())->getApprovedTags();
        foreach ($tags as $tag) {
            $urls[] = [
                'loc'        => site_url('search?tag=' . urlencode((string) $tag['slug'])),
                'priority'   => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars((string) $u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if (! empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . htmlspecialchars((string) $u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . htmlspecialchars((string) $u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</changefreq>\n";
            $xml .= '    <priority>' . htmlspecialchars((string) $u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return $this->response
            ->setContentType('application/xml', 'UTF-8')
            ->setBody($xml);
    }
}
