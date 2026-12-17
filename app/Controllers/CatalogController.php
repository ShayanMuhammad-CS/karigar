<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\ReviewModel;
use App\Models\ServiceModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class CatalogController extends BaseController
{
    public function services(): string
    {
        $categoryId = (int) ($this->request->getGet('category') ?? 0);
        $search     = trim((string) ($this->request->getGet('q') ?? ''));

        $categoryModel = new CategoryModel();
        $serviceModel  = new ServiceModel();

        return view('catalog/services', [
            'title'            => 'Services Catalog — Karigar',
            'categories'       => $categoryModel->getAllWithServiceCounts(),
            'services'         => $serviceModel->getWithCategory($categoryId > 0 ? $categoryId : null, $search),
            'selectedCategory' => $categoryId,
            'search'           => $search,
        ]);
    }

    public function providers(): string
    {
        $filters = [
            'category_id'   => (int) ($this->request->getGet('category_id') ?? 0),
            'service_id'    => (int) ($this->request->getGet('service_id') ?? 0),
            'city'          => trim((string) ($this->request->getGet('city') ?? '')),
            'area'          => trim((string) ($this->request->getGet('area') ?? '')),
            'q'             => trim((string) ($this->request->getGet('q') ?? '')),
            'verified_only' => (bool) $this->request->getGet('verified_only'),
        ];

        $categoryModel = new CategoryModel();
        $serviceModel  = new ServiceModel();
        $providerModel = new ProviderProfileModel();

        return view('catalog/providers', [
            'title'      => 'Find Service Providers — Karigar',
            'categories' => $categoryModel->orderBy('name', 'ASC')->findAll(),
            'services'   => $serviceModel->getWithCategory(),
            'cities'     => $providerModel->getDistinctCities(),
            'providers'  => $providerModel->searchProviders($filters),
            'filters'    => $filters,
        ]);
    }

    public function providerDetail(int $providerId): string
    {
        $providerModel        = new ProviderProfileModel();
        $providerServiceModel = new ProviderServiceModel();

        $provider = $providerModel->getProviderDetail($providerId);
        if ($provider === null) {
            throw PageNotFoundException::forPageNotFound('Service provider not found.');
        }

        $services = $providerServiceModel->getDetailedServicesForProvider($providerId);
        $reviews  = (new ReviewModel())->getForProvider($providerId);

        return view('catalog/provider_detail', [
            'title'    => $provider['name'] . ' — Provider Profile | Karigar',
            'provider' => $provider,
            'services' => $services,
            'reviews'  => $reviews,
        ]);
    }
}
