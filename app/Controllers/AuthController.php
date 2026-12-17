<?php

namespace App\Controllers;

use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\ServiceModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class AuthController extends BaseController
{
    public function loginForm(): string
    {
        return view('auth/login', [
            'title' => 'Login — Karigar',
        ]);
    }

    public function attemptLogin(): RedirectResponse
    {
        $rules = [
            'email'    => 'required|valid_email|max_length[191]',
            'password' => 'required|min_length[1]|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findByEmail($email);

        if ($user === null || ! password_verify($password, (string) $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }

        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return redirect()->back()->withInput()->with('error', 'Your account is currently suspended. Please contact support.');
        }

        $this->startUserSession($user);

        return redirect()->to($this->dashboardUrlForRole((string) $user['role']))
            ->with('success', 'Welcome back, ' . $user['name'] . '!');
    }

    public function registerForm(): string
    {
        $serviceModel = new ServiceModel();

        return view('auth/register', [
            'title'           => 'Register — Karigar',
            'groupedServices' => $serviceModel->getGroupedByCategory(),
        ]);
    }

    public function attemptRegister(): RedirectResponse
    {
        $role = (string) $this->request->getPost('role');

        $rules = [
            'name'             => 'required|min_length[2]|max_length[120]',
            'email'            => 'required|valid_email|max_length[191]|is_unique[users.email]',
            'phone'            => [
                'label'  => 'Phone Number',
                'rules'  => 'required|min_length[7]|max_length[30]|regex_match[/^\+?[0-9\s\-()]{7,20}$/]',
                'errors' => [
                    'required'    => 'Phone number is required.',
                    'regex_match' => 'Please enter a valid phone number (7–20 digits, optional +, spaces, or dashes).',
                ],
            ],
            'role'             => 'required|in_list[customer,provider]',
            'password'         => 'required|min_length[8]|max_length[255]',
            'password_confirm' => 'required|matches[password]',
        ];

        $selectedServiceIds = [];

        if ($role === 'provider') {
            $rules['city']          = 'required|max_length[100]';
            $rules['service_areas'] = 'required|max_length[500]';
            $rules['experience']    = 'required|is_natural|less_than_equal_to[60]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($role === 'provider') {
            $rawServiceIds = (array) $this->request->getPost('service_ids');
            $selectedServiceIds = array_values(array_unique(array_filter(
                array_map('intval', $rawServiceIds),
                static fn (int $id): bool => $id > 0
            )));

            if ($selectedServiceIds === []) {
                return redirect()->back()->withInput()->with('errors', [
                    'service_ids' => 'Please select at least one service you offer.',
                ]);
            }

            $serviceModel   = new ServiceModel();
            $validCount     = $serviceModel->whereIn('id', $selectedServiceIds)->countAllResults();
            if ($validCount !== count($selectedServiceIds)) {
                return redirect()->back()->withInput()->with('errors', [
                    'service_ids' => 'One or more selected services are invalid.',
                ]);
            }
        }

        $db = Database::connect();
        $db->transStart();

        $userModel = new UserModel();
        $userData  = [
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'     => $role,
        ];

        $userId = (int) $userModel->insert($userData, true);

        if ($role === 'provider') {
            $providerModel = new ProviderProfileModel();
            $providerId    = (int) $providerModel->insert([
                'user_id'             => $userId,
                'experience'          => (int) $this->request->getPost('experience'),
                'city'                => trim((string) $this->request->getPost('city')),
                'service_areas'       => trim((string) $this->request->getPost('service_areas')),
                'verification_status' => 'pending',
            ], true);

            if ($providerId > 0) {
                $providerServiceModel = new ProviderServiceModel();
                $providerServiceModel->syncServicesForProvider($providerId, $selectedServiceIds);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Registration failed. Please try again.');
        }

        $createdUser = $userModel->find($userId);
        $this->startUserSession($createdUser);

        return redirect()->to($this->dashboardUrlForRole($role))
            ->with('success', 'Your Karigar account has been created.');
    }

    public function logout(): RedirectResponse
    {
        $session = session();
        $session->remove(['user_id', 'user_name', 'user_email', 'user_role', 'isLoggedIn']);
        $session->destroy();

        return redirect()->to('/login')->with('success', 'You have been logged out.');
    }

    private function startUserSession(array $user): void
    {
        $session = session();
        $session->regenerate(true);
        $session->set([
            'user_id'    => (int) $user['id'],
            'user_name'  => (string) $user['name'],
            'user_email' => (string) $user['email'],
            'user_role'  => (string) $user['role'],
            'isLoggedIn' => true,
        ]);
    }

    private function dashboardUrlForRole(string $role): string
    {
        return match ($role) {
            'admin'    => '/admin/dashboard',
            'provider' => '/provider/dashboard',
            default    => '/customer/dashboard',
        };
    }
}
