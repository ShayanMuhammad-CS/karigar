<?php

namespace App\Controllers;

use App\Libraries\SearchService;
use App\Models\CategoryModel;
use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\ReviewModel;
use App\Models\ServiceModel;
use App\Models\TagModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class CatalogController extends BaseController
{
    public function services(): string
    {
        $categoryId = (int) ($this->request->getGet('category') ?? $this->request->getGet('category_id') ?? 0);
        $search     = trim((string) ($this->request->getGet('q') ?? ''));
        $tagSlug    = trim((string) ($this->request->getGet('tag') ?? ''));
        $city       = trim((string) ($this->request->getGet('city') ?? ''));
        $sort       = trim((string) ($this->request->getGet('sort') ?? 'relevance'));
        $page       = max(1, (int) ($this->request->getGet('page') ?? 1));

        $categoryModel = new CategoryModel();
        $tagModel      = new TagModel();
        $searchService = new SearchService();

        $result = $searchService->searchServices([
            'category_id' => $categoryId,
            'q'           => $search,
            'tag'         => $tagSlug,
            'city'        => $city,
            'sort'        => $sort,
        ], $page, 18);

        $activeTag = $tagSlug !== '' ? $tagModel->findBySlug($tagSlug) : null;

        return view('catalog/services', [
            'title'            => ($activeTag ? '#' . $activeTag['name'] . ' Services' : 'Services Catalog') . ' — Karigar',
            'metaDescription'  => 'Browse local home and commercial services on Karigar. Filter by category, tag, city, and keyword to find trusted service providers.',
            'categories'       => $categoryModel->getAllWithServiceCounts(),
            'services'         => $result['items'],
            'pagination'       => [
                'total'       => $result['total'],
                'page'        => $result['page'],
                'per_page'    => $result['per_page'],
                'total_pages' => $result['total_pages'],
            ],
            'selectedCategory' => $categoryId,
            'search'           => $search,
            'selectedTag'      => $tagSlug,
            'activeTag'        => $activeTag,
            'city'             => $city,
            'sort'             => $sort,
            'popularTags'      => $tagModel->getPopularTags(12),
            'relatedTags'      => $result['related_tags'],
        ]);
    }

    public function serviceDetail(string $slug): string
    {
        $serviceModel  = new ServiceModel();
        $tagModel      = new TagModel();
        $searchService = new SearchService();

        $service = $serviceModel->findBySlug($slug);
        if ($service === null) {
            throw PageNotFoundException::forPageNotFound('Service not found.');
        }

        $city = trim((string) ($this->request->getGet('city') ?? ''));
        $sort = trim((string) ($this->request->getGet('sort') ?? 'rating'));
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));

        $tags       = $tagModel->getTagsForService((int) $service['id']);
        $tagIds     = array_map(static fn (array $t): int => (int) $t['id'], $tags);
        $relatedTags = $tagModel->getRelatedTags($tagIds, 8);

        $providerResult = $searchService->searchProviders([
            'service_id' => (int) $service['id'],
            'city'       => $city,
            'sort'       => $sort,
        ], $page, 9);

        // Compute aggregate starting price range for SEO & display
        $prices = [];
        foreach ($providerResult['items'] as $prov) {
            foreach ($prov['services_list'] as $ps) {
                if ((int) $ps['service_id'] === (int) $service['id'] && $ps['starting_price'] !== null) {
                    $prices[] = (float) $ps['starting_price'];
                }
            }
        }
        $priceRange = $prices !== [] ? ['min' => min($prices), 'max' => max($prices)] : null;

        // Related services in the same category
        $relatedServices = array_values(array_filter(
            $serviceModel->getWithCategory((int) $service['category_id']),
            static fn (array $s): bool => (int) $s['id'] !== (int) $service['id']
        ));

        $canonicalUrl = site_url('services/' . $service['slug']);
        $metaDesc     = trim((string) ($service['description'] ?? ''));
        if ($metaDesc === '') {
            $metaDesc = 'Hire verified professionals for ' . $service['name'] . ' (' . $service['category_name'] . ') on Karigar.';
        }

        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Service',
            'name'        => $service['name'],
            'serviceType' => $service['category_name'],
            'description' => $metaDesc,
            'url'         => $canonicalUrl,
            'provider'    => [
                '@type' => 'Organization',
                'name'  => 'Karigar',
                'url'   => site_url('/'),
            ],
        ];
        if ($priceRange !== null) {
            $schema['offers'] = [
                '@type'         => 'AggregateOffer',
                'priceCurrency' => 'PKR',
                'lowPrice'      => number_format($priceRange['min'], 2, '.', ''),
                'highPrice'     => number_format($priceRange['max'], 2, '.', ''),
                'offerCount'    => count($providerResult['items']),
            ];
        }

        return view('catalog/service_detail', [
            'title'           => $service['name'] . ' — ' . $service['category_name'] . ' | Karigar',
            'metaDescription' => $metaDesc,
            'canonicalUrl'    => $canonicalUrl,
            'jsonLd'          => $schema,
            'service'         => $service,
            'tags'            => $tags,
            'relatedTags'     => $relatedTags,
            'relatedServices' => $relatedServices,
            'providerResult'  => $providerResult,
            'priceRange'      => $priceRange,
            'cities'          => (new ProviderProfileModel())->getDistinctCities(),
            'city'            => $city,
            'sort'            => $sort,
        ]);
    }

    public function providers(): string
    {
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));

        $filters = [
            'category_id'   => (int) ($this->request->getGet('category_id') ?? 0),
            'service_id'    => (int) ($this->request->getGet('service_id') ?? 0),
            'city'          => trim((string) ($this->request->getGet('city') ?? '')),
            'area'          => trim((string) ($this->request->getGet('area') ?? '')),
            'q'             => trim((string) ($this->request->getGet('q') ?? '')),
            'tag'           => trim((string) ($this->request->getGet('tag') ?? '')),
            'min_rating'    => (float) ($this->request->getGet('min_rating') ?? 0),
            'min_price'     => trim((string) ($this->request->getGet('min_price') ?? '')),
            'max_price'     => trim((string) ($this->request->getGet('max_price') ?? '')),
            'availability'  => trim((string) ($this->request->getGet('availability') ?? '')),
            'verified_only' => (bool) $this->request->getGet('verified_only'),
            'sort'          => trim((string) ($this->request->getGet('sort') ?? 'relevance')),
        ];

        $categoryModel = new CategoryModel();
        $serviceModel  = new ServiceModel();
        $providerModel = new ProviderProfileModel();
        $tagModel      = new TagModel();
        $searchService = new SearchService();

        $result    = $searchService->searchProviders($filters, $page, 9);
        $activeTag = $filters['tag'] !== '' ? $tagModel->findBySlug($filters['tag']) : null;

        return view('catalog/providers', [
            'title'           => ($activeTag ? '#' . $activeTag['name'] . ' Providers' : 'Find Service Providers') . ' — Karigar',
            'metaDescription' => 'Discover verified local service providers by name, skill, tag, category, location, ratings, price, and availability on Karigar.',
            'categories'      => $categoryModel->orderBy('name', 'ASC')->findAll(),
            'services'        => $serviceModel->getWithCategory(),
            'cities'          => $providerModel->getDistinctCities(),
            'providers'       => $result['items'],
            'pagination'      => [
                'total'       => $result['total'],
                'page'        => $result['page'],
                'per_page'    => $result['per_page'],
                'total_pages' => $result['total_pages'],
            ],
            'filters'         => $filters,
            'activeTag'       => $activeTag,
            'popularTags'     => $tagModel->getPopularTags(12),
            'relatedTags'     => $result['related_tags'],
        ]);
    }

    public function providerDetail(int $providerId): string
    {
        $providerModel        = new ProviderProfileModel();
        $providerServiceModel = new ProviderServiceModel();
        $tagModel             = new TagModel();

        $provider = $providerModel->getProviderDetail($providerId);
        if ($provider === null) {
            throw PageNotFoundException::forPageNotFound('Service provider not found.');
        }

        $services = $providerServiceModel->getDetailedServicesForProvider($providerId);
        $reviews  = (new ReviewModel())->getForProvider($providerId);
        $tags     = $tagModel->getTagsForProvider($providerId);

        $canonicalUrl = site_url('providers/' . $providerId);
        $metaDesc     = $provider['name'] . ' in ' . $provider['city'] . ' — ' . ($provider['description'] ?: 'Verified local service provider on Karigar.');

        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'LocalBusiness',
            'name'        => $provider['name'],
            'description' => $metaDesc,
            'url'         => $canonicalUrl,
            'address'     => [
                '@type'           => 'PostalAddress',
                'addressLocality' => $provider['city'],
                'addressCountry'  => 'PK',
            ],
        ];
        if ((int) $provider['review_count'] > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => (string) $provider['avg_rating'],
                'reviewCount' => (int) $provider['review_count'],
            ];
        }

        return view('catalog/provider_detail', [
            'title'           => $provider['name'] . ' — Provider Profile | Karigar',
            'metaDescription' => $metaDesc,
            'canonicalUrl'    => $canonicalUrl,
            'jsonLd'          => $schema,
            'provider'        => $provider,
            'services'        => $services,
            'reviews'         => $reviews,
            'tags'            => $tags,
        ]);
    }
}
