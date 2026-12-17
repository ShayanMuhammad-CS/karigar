<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Public / Customer Catalog & Provider Discovery Routes
$routes->get('services', 'CatalogController::services');
$routes->get('providers', 'CatalogController::providers');
$routes->get('providers/(:num)', 'CatalogController::providerDetail/$1');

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

// Role-Protected Dashboard & Management Routes
$routes->get('customer/dashboard', 'DashboardController::customer', ['filter' => ['auth', 'role:customer']]);
$routes->get('customer/jobs', 'CustomerJobController::index', ['filter' => ['auth', 'role:customer']]);
$routes->get('customer/jobs/create', 'CustomerJobController::create', ['filter' => ['auth', 'role:customer']]);
$routes->post('customer/jobs', 'CustomerJobController::store', ['filter' => ['auth', 'role:customer']]);
$routes->get('customer/jobs/(:num)', 'CustomerJobController::show/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('customer/jobs/(:num)/edit', 'CustomerJobController::edit/$1', ['filter' => ['auth', 'role:customer']]);
$routes->post('customer/jobs/(:num)/update', 'CustomerJobController::update/$1', ['filter' => ['auth', 'role:customer']]);
$routes->post('customer/jobs/(:num)/close', 'CustomerJobController::close/$1', ['filter' => ['auth', 'role:customer']]);
$routes->post('customer/quotations/(:num)/select', 'CustomerBookingController::selectQuotation/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('customer/bookings', 'CustomerBookingController::index', ['filter' => ['auth', 'role:customer']]);
$routes->get('customer/bookings/(:num)', 'CustomerBookingController::show/$1', ['filter' => ['auth', 'role:customer']]);
$routes->post('customer/bookings/(:num)/cancel', 'CustomerBookingController::cancel/$1', ['filter' => ['auth', 'role:customer']]);

$routes->get('provider/dashboard', 'DashboardController::provider', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/profile/edit', 'ProviderProfileController::edit', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/profile/update', 'ProviderProfileController::update', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/jobs', 'ProviderJobController::index', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/jobs/(:num)', 'ProviderJobController::show/$1', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/jobs/(:num)/quote', 'ProviderQuotationController::submit/$1', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/quotations', 'ProviderQuotationController::index', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/quotations/(:num)/edit', 'ProviderQuotationController::edit/$1', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/quotations/(:num)/update', 'ProviderQuotationController::update/$1', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/bookings', 'ProviderBookingController::index', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/bookings/(:num)', 'ProviderBookingController::show/$1', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/bookings/(:num)/accept', 'ProviderBookingController::accept/$1', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/bookings/(:num)/decline', 'ProviderBookingController::decline/$1', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/bookings/(:num)/start', 'ProviderBookingController::start/$1', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/bookings/(:num)/complete', 'ProviderBookingController::complete/$1', ['filter' => ['auth', 'role:provider']]);

$routes->get('admin/dashboard', 'DashboardController::admin', ['filter' => ['auth', 'role:admin']]);
