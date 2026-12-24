<?php

namespace App\Controllers;

use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\ServiceModel;
use App\Models\TagModel;
use CodeIgniter\HTTP\RedirectResponse;

class ProviderProfileController extends BaseController
{
    public function edit(): string
    {
        $userId               = (int) session()->get('user_id');
        $providerModel        = new ProviderProfileModel();
        $providerServiceModel = new ProviderServiceModel();
        $serviceModel         = new ServiceModel();
        $tagModel             = new TagModel();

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

        $providerId = (int) $profile['id'];

        return view('provider/edit_profile', [
            'title'              => 'Manage Provider Profile & Offerings — Karigar',
            'profile'            => $profile,
            'groupedServices'    => $serviceModel->getGroupedByCategory(),
            'selectedServiceIds' => $providerServiceModel->getServiceIdsForProvider($providerId),
            'servicePrices'      => $providerServiceModel->getServicePricesForProvider($providerId),
            'groupedTags'        => $tagModel->getApprovedGroupedByType(),
            'selectedTagIds'     => $tagModel->getTagIdsForProvider($providerId),
            'suggestedTags'      => $tagModel->getProviderSuggestions($userId),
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

        $providerId = (int) $profile['id'];

        $providerModel->update($providerId, [
            'experience'    => (int) $this->request->getPost('experience'),
            'city'          => trim((string) $this->request->getPost('city')),
            'service_areas' => implode(', ', $areas),
            'availability'  => trim((string) $this->request->getPost('availability')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        $serviceIds     = $this->request->getPost('service_ids');
        $serviceIds     = is_array($serviceIds) ? $serviceIds : [];
        $startingPrices = $this->request->getPost('starting_prices');
        $startingPrices = is_array($startingPrices) ? $startingPrices : [];

        (new ProviderServiceModel())->syncServicesForProvider($providerId, $serviceIds, $startingPrices);

        // Sync approved provider tags only when tag_ids input is present (or tags_submitted hidden marker is set)
        if ($this->request->getPost('tags_submitted') === '1' || $this->request->getPost('tag_ids') !== null) {
            $tagIds = $this->request->getPost('tag_ids');
            $tagIds = is_array($tagIds) ? $tagIds : [];
            (new TagModel())->syncProviderTags($providerId, $tagIds);
        }

        return redirect()->to('/provider/profile/edit')
            ->with('success', 'Your provider profile, service areas, availability, offerings, and tags have been updated.');
    }

    public function suggestTag(): RedirectResponse
    {
        if (! $this->validate([
            'tag_name'        => 'required|min_length[2]|max_length[80]',
            'tag_type'        => 'required|in_list[general,skill,service,specialty]',
            'tag_description' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId   = (int) session()->get('user_id');
        $tagModel = new TagModel();

        $result = $tagModel->suggestTag(
            (string) $this->request->getPost('tag_name'),
            (string) $this->request->getPost('tag_type'),
            $userId,
            $this->request->getPost('tag_description') !== null ? (string) $this->request->getPost('tag_description') : null
        );

        if ($result['ok']) {
            return redirect()->to('/provider/profile/edit#suggest-tag')->with('success', $result['message']);
        }

        return redirect()->to('/provider/profile/edit#suggest-tag')->with('error', $result['message']);
    }
}
