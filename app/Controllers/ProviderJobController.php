<?php

namespace App\Controllers;

use App\Models\JobPhotoModel;
use App\Models\JobRequestModel;
use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\QuotationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class ProviderJobController extends BaseController
{
    public function index(): string
    {
        $userId               = (int) session()->get('user_id');
        $providerModel        = new ProviderProfileModel();
        $providerServiceModel = new ProviderServiceModel();
        $jobModel             = new JobRequestModel();

        $profile = $providerModel->findByUserId($userId);
        $filters = [
            'service_id'     => (int) ($this->request->getGet('service_id') ?? 0),
            'area'           => trim((string) ($this->request->getGet('area') ?? '')),
            'service_method' => trim((string) ($this->request->getGet('service_method') ?? '')),
            'q'              => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $offeredServices = [];
        $jobs            = [];
        $areas           = [];

        if ($profile !== null) {
            $offeredServices = $providerServiceModel->getDetailedServicesForProvider((int) $profile['id']);
            $serviceIds      = array_map(static fn (array $s): int => (int) $s['id'], $offeredServices);
            $jobs            = $jobModel->getMatchingRequestsForProvider($profile, $serviceIds, $filters);
            $areas           = array_values(array_filter(array_map('trim', explode(',', (string) $profile['service_areas']))));
        }

        return view('provider/jobs/index', [
            'title'           => 'Matching Job Requests — Karigar',
            'profile'         => $profile,
            'offeredServices' => $offeredServices,
            'areas'           => $areas,
            'jobs'            => $jobs,
            'filters'         => $filters,
        ]);
    }

    public function show(int $id): string|RedirectResponse
    {
        $userId               = (int) session()->get('user_id');
        $profile              = (new ProviderProfileModel())->findByUserId($userId);
        $providerServiceModel = new ProviderServiceModel();
        $jobModel             = new JobRequestModel();

        if ($profile === null) {
            return redirect()->to('/provider/profile/edit')
                ->with('error', 'Complete your provider profile first to view matching job requests.');
        }

        $job = $jobModel->getProviderRequestDetail($id);
        if ($job === null) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        $serviceIds = $providerServiceModel->getServiceIdsForProvider((int) $profile['id']);
        if (! $jobModel->isMatchingForProvider($job, $profile, $serviceIds)) {
            return redirect()->to('/provider/jobs')
                ->with('error', 'This job request is no longer open or does not match your registered services and service areas.');
        }

        $existingQuotation = (new QuotationModel())->findByJobAndProvider($id, (int) $profile['id']);

        return view('provider/jobs/show', [
            'title'             => $job['title'] . ' — Karigar',
            'job'               => $job,
            'photos'            => (new JobPhotoModel())->getForJob($id),
            'existingQuotation' => $existingQuotation,
        ]);
    }
}
