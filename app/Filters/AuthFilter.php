<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            return redirect()->to('/login')->with('error', 'Please log in to continue.');
        }

        $userId = (int) $session->get('user_id');
        $user   = $userId > 0 ? (new UserModel())->select('id, is_active')->find($userId) : null;

        if (! is_array($user) || (int) ($user['is_active'] ?? 1) !== 1) {
            $session->remove(['user_id', 'user_name', 'user_email', 'user_role', 'isLoggedIn']);
            $session->destroy();

            return redirect()->to('/login')->with('error', 'Your account is inactive or suspended.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
