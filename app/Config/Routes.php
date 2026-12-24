<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Public / Customer Catalog, Tagging & Provider Discovery Routes
$routes->get('search', 'SearchController::index');
$routes->get('search/suggest', 'SearchController::suggest');
$routes->get('sitemap.xml', 'SearchController::sitemap');
$routes->get('services', 'CatalogController::services');
$routes->get('services/(:segment)', 'CatalogController::serviceDetail/$1');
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
    $routes->get('notifications', 'NotificationController::index');
    $routes->post('notifications/(:num)/read', 'NotificationController::markRead/$1');
    $routes->post('notifications/read-all', 'NotificationController::markAllRead');
    $routes->post('bookings/(:num)/messages', 'BookingEngagementController::sendMessage/$1');
    $routes->get('complaints', 'BookingEngagementController::myComplaints');
    $routes->post('bookings/(:num)/complaints', 'BookingEngagementController::submitComplaint/$1');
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
$routes->post('customer/bookings/(:num)/review', 'BookingEngagementController::submitReview/$1', ['filter' => ['auth', 'role:customer']]);

$routes->get('provider/dashboard', 'DashboardController::provider', ['filter' => ['auth', 'role:provider']]);
$routes->get('provider/profile/edit', 'ProviderProfileController::edit', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/profile/update', 'ProviderProfileController::update', ['filter' => ['auth', 'role:provider']]);
$routes->post('provider/tags/suggest', 'ProviderProfileController::suggestTag', ['filter' => ['auth', 'role:provider']]);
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

$routes->get('admin/dashboard', 'AdminDashboardController::dashboard', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/users', 'AdminDashboardController::users', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/users/(:num)/toggle-status', 'AdminDashboardController::toggleUserStatus/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/providers/(:num)/verify', 'AdminDashboardController::verifyProvider/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/catalog', 'AdminDashboardController::catalog', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/tags', 'AdminTagController::index', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/tags', 'AdminTagController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/tags/(:num)/update', 'AdminTagController::update/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/tags/(:num)/approve', 'AdminTagController::approve/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/tags/(:num)/reject', 'AdminTagController::reject/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/tags/(:num)/delete', 'AdminTagController::delete/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/categories', 'AdminDashboardController::createCategory', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/categories/(:num)/update', 'AdminDashboardController::updateCategory/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/services', 'AdminDashboardController::createService', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/services/(:num)/update', 'AdminDashboardController::updateService/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/jobs', 'AdminDashboardController::jobs', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/jobs/(:num)/close', 'AdminDashboardController::closeJob/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/bookings', 'AdminDashboardController::bookings', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/bookings/(:num)/cancel', 'AdminDashboardController::cancelBooking/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/complaints', 'AdminModerationController::complaints', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/complaints/(:num)', 'AdminModerationController::complaintShow/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/complaints/(:num)/update', 'AdminModerationController::complaintUpdate/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/reviews', 'AdminModerationController::reviews', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/reviews/(:num)/delete', 'AdminModerationController::reviewDelete/$1', ['filter' => ['auth', 'role:admin']]);
