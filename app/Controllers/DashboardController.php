<?php

namespace App\Controllers;

use App\Models\ProviderProfileModel;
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
        $providerModel = new ProviderProfileModel();
        $profile       = $providerModel->findByUserId((int) session()->get('user_id'));

        return view('dashboard/index', [
            'title'           => 'Provider Dashboard — Karigar',
            'heading'         => 'Service Provider Dashboard',
            'role'            => 'provider',
            'providerProfile' => $profile,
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
