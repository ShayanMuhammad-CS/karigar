<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Guest Authentication Routes
$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('login', 'AuthController::loginForm');
    $routes->post('login', 'AuthController::attemptLogin');
    $routes->get('register', 'AuthController::registerForm');
    $routes->post('register', 'AuthController::attemptRegister');
});

// Authenticated User Routes
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('logout', 'AuthController::logout');
    $routes->get('profile', 'DashboardController::profile');
});

// Role-Protected Dashboard Routes
$routes->get('customer/dashboard', 'DashboardController::customer', ['filter' => ['auth', 'role:customer']]);
$routes->get('provider/dashboard', 'DashboardController::provider', ['filter' => ['auth', 'role:provider']]);
$routes->get('admin/dashboard', 'DashboardController::admin', ['filter' => ['auth', 'role:admin']]);
