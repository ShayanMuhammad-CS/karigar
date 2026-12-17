<?php

namespace App\Controllers;

use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\ServiceModel;
use CodeIgniter\HTTP\RedirectResponse;

class ProviderProfileController extends BaseController
{
    public function edit(): string
    {
        $userId               = (int) session()->get('user_id');
        $providerModel        = new ProviderProfileModel();
        $providerServiceModel = new ProviderServiceModel();
        $serviceModel         = new ServiceModel();

        $profile = $providerModel->findByUserId($userId);
        if ($profile === null) {
            $profileId = (int) $providerModel->insert([
                'user_id'             => $userId,
                'experience'          => 0,
                'city'                => '',
                'service_areas'       => '',
                'verification_status' => 'pending',
            ], true);
            $profile = $providerModel->find($profileId);
        }

        $selectedServiceIds = $providerServiceModel->getServiceIdsForProvider((int) $profile['id']);

        return view('provider/edit_profile', [
            'title'              => 'Manage Provider Profile & Offerings — Karigar',
            'profile'            => $profile,
            'groupedServices'    => $serviceModel->getGroupedByCategory(),
            'selectedServiceIds' => $selectedServiceIds,
        ]);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'experience'    => 'required|is_natural|less_than_equal_to[60]',
            'city'          => 'required|max_length[100]',
            'service_areas' => 'required|max_length[500]',
            'availability'  => 'required|max_length[120]',
            'description'   => 'permit_empty|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId        = (int) session()->get('user_id');
        $providerModel = new ProviderProfileModel();
        $profile       = $providerModel->findByUserId($userId);

        if ($profile === null) {
            return redirect()->to('/provider/dashboard')->with('error', 'Provider profile not found.');
        }

        $areasRaw = (string) $this->request->getPost('service_areas');
        $areas    = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $areasRaw)),
            static fn (string $a): bool => $a !== ''
        )));

        if ($areas === []) {
            return redirect()->back()->withInput()->with('error', 'Please enter at least one service area.');
        }

        $providerModel->update((int) $profile['id'], [
            'experience'    => (int) $this->request->getPost('experience'),
            'city'          => trim((string) $this->request->getPost('city')),
            'service_areas' => implode(', ', $areas),
            'availability'  => trim((string) $this->request->getPost('availability')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        $serviceIds = $this->request->getPost('service_ids');
        $serviceIds = is_array($serviceIds) ? $serviceIds : [];

        (new ProviderServiceModel())->syncServicesForProvider((int) $profile['id'], $serviceIds);

        return redirect()->to('/provider/profile/edit')
            ->with('success', 'Your provider profile, service areas, availability, and offerings have been updated.');
    }
}
