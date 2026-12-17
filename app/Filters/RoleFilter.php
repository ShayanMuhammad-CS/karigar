<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            return redirect()->to('/login')->with('error', 'Please log in to continue.');
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        $userRole     = (string) $session->get('user_role');

        if ($allowedRoles !== [] && ! in_array($userRole, $allowedRoles, true)) {
            return Services::response()
                ->setStatusCode(403)
                ->setBody('403 Forbidden: You do not have permission to access this page.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
