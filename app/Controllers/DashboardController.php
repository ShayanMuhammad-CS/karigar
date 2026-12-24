<?php

namespace App\Controllers;

use App\Models\ProviderProfileModel;
use App\Models\TagModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function customer(): string
    {
        return view('dashboard/index', [
            'title'   => 'Customer Dashboard — Karigar',
            'heading' => 'Customer Dashboard',
            'role'    => 'customer',
        ]);
    }

    public function provider(): string
    {
        $userId        = (int) session()->get('user_id');
        $providerModel = new ProviderProfileModel();
        $profile       = $providerModel->findByUserId($userId);

        $providerTags = [];
        $pendingSuggestionsCount = 0;
        if (is_array($profile)) {
            $tagModel                = new TagModel();
            $providerTags            = $tagModel->getTagsForProvider((int) $profile['id']);
            $suggestions             = $tagModel->getProviderSuggestions($userId);
            $pendingSuggestionsCount = count(array_filter(
                $suggestions,
                static fn (array $s): bool => $s['status'] === 'pending'
            ));
        }

        return view('dashboard/index', [
            'title'                   => 'Provider Dashboard — Karigar',
            'heading'                 => 'Service Provider Dashboard',
            'role'                    => 'provider',
            'providerProfile'         => $profile,
            'providerTags'            => $providerTags,
            'pendingSuggestionsCount' => $pendingSuggestionsCount,
        ]);
    }

    public function admin(): string
    {
        return view('dashboard/index', [
            'title'   => 'Admin Dashboard — Karigar',
            'heading' => 'Administrator Dashboard',
            'role'    => 'admin',
        ]);
    }

    public function profile(): string
    {
        $userModel = new UserModel();
        $user      = $userModel->find((int) session()->get('user_id'));

        $providerProfile = null;
        if (($user['role'] ?? '') === 'provider') {
            $providerProfile = (new ProviderProfileModel())->findByUserId((int) $user['id']);
        }

        return view('dashboard/profile', [
            'title'           => 'My Profile — Karigar',
            'user'            => $user,
            'providerProfile' => $providerProfile,
        ]);
    }
}
