<?php
$path = trim(uri_string(), '/');
if ($path === '' || $path === 'login' || $path === 'register') {
    return;
}

$crumbs = [
    ['label' => 'Home', 'url' => site_url('/')],
];

if ($path === 'services') {
    $crumbs[] = ['label' => 'Services', 'url' => null];
} elseif (preg_match('#^services/[a-z0-9\-]+$#', $path)) {
    $crumbs[] = ['label' => 'Services', 'url' => site_url('services')];
    $crumbs[] = ['label' => 'Service Details', 'url' => null];
} elseif ($path === 'search') {
    $crumbs[] = ['label' => 'Search', 'url' => null];
} elseif ($path === 'providers') {
    $crumbs[] = ['label' => 'Find Providers', 'url' => null];
} elseif (preg_match('#^providers/\d+$#', $path)) {
    $crumbs[] = ['label' => 'Find Providers', 'url' => site_url('providers')];
    $crumbs[] = ['label' => 'Provider Profile', 'url' => null];
} elseif ($path === 'customer/dashboard') {
    $crumbs[] = ['label' => 'Customer Dashboard', 'url' => null];
} elseif ($path === 'customer/jobs') {
    $crumbs[] = ['label' => 'Dashboard', 'url' => site_url('customer/dashboard')];
    $crumbs[] = ['label' => 'My Job Requests', 'url' => null];
} elseif ($path === 'customer/jobs/create') {
    $crumbs[] = ['label' => 'My Job Requests', 'url' => site_url('customer/jobs')];
    $crumbs[] = ['label' => 'Post a Job Request', 'url' => null];
} elseif (preg_match('#^customer/jobs/\d+/edit$#', $path)) {
    $crumbs[] = ['label' => 'My Job Requests', 'url' => site_url('customer/jobs')];
    $crumbs[] = ['label' => 'Edit Job Request', 'url' => null];
} elseif (preg_match('#^customer/jobs/\d+$#', $path)) {
    $crumbs[] = ['label' => 'My Job Requests', 'url' => site_url('customer/jobs')];
    $crumbs[] = ['label' => 'Job Details', 'url' => null];
} elseif ($path === 'customer/bookings') {
    $crumbs[] = ['label' => 'Dashboard', 'url' => site_url('customer/dashboard')];
    $crumbs[] = ['label' => 'My Bookings', 'url' => null];
} elseif (preg_match('#^customer/bookings/\d+$#', $path)) {
    $crumbs[] = ['label' => 'My Bookings', 'url' => site_url('customer/bookings')];
    $crumbs[] = ['label' => 'Booking Details', 'url' => null];
} elseif ($path === 'provider/dashboard') {
    $crumbs[] = ['label' => 'Provider Dashboard', 'url' => null];
} elseif ($path === 'provider/profile/edit') {
    $crumbs[] = ['label' => 'Dashboard', 'url' => site_url('provider/dashboard')];
    $crumbs[] = ['label' => 'Manage Offerings', 'url' => null];
} elseif ($path === 'provider/jobs') {
    $crumbs[] = ['label' => 'Dashboard', 'url' => site_url('provider/dashboard')];
    $crumbs[] = ['label' => 'Matching Jobs', 'url' => null];
} elseif (preg_match('#^provider/jobs/\d+$#', $path)) {
    $crumbs[] = ['label' => 'Matching Jobs', 'url' => site_url('provider/jobs')];
    $crumbs[] = ['label' => 'Job Details', 'url' => null];
} elseif ($path === 'provider/quotations') {
    $crumbs[] = ['label' => 'Dashboard', 'url' => site_url('provider/dashboard')];
    $crumbs[] = ['label' => 'My Quotations', 'url' => null];
} elseif (preg_match('#^provider/quotations/\d+/edit$#', $path)) {
    $crumbs[] = ['label' => 'My Quotations', 'url' => site_url('provider/quotations')];
    $crumbs[] = ['label' => 'Edit Quotation', 'url' => null];
} elseif ($path === 'provider/bookings') {
    $crumbs[] = ['label' => 'Dashboard', 'url' => site_url('provider/dashboard')];
    $crumbs[] = ['label' => 'Bookings', 'url' => null];
} elseif (preg_match('#^provider/bookings/\d+$#', $path)) {
    $crumbs[] = ['label' => 'Bookings', 'url' => site_url('provider/bookings')];
    $crumbs[] = ['label' => 'Booking Details', 'url' => null];
} elseif ($path === 'notifications') {
    $crumbs[] = ['label' => 'Notifications', 'url' => null];
} elseif ($path === 'complaints') {
    $crumbs[] = ['label' => 'My Complaints', 'url' => null];
} elseif ($path === 'profile') {
    $crumbs[] = ['label' => 'My Profile', 'url' => null];
}

$backUrl = site_url('/');
if (count($crumbs) >= 2 && $crumbs[count($crumbs) - 2]['url'] !== null) {
    $backUrl = $crumbs[count($crumbs) - 2]['url'];
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0 small">
            <?php foreach ($crumbs as $i => $c): ?>
                <?php if ($i === count($crumbs) - 1 || $c['url'] === null): ?>
                    <li class="breadcrumb-item active" aria-current="page"><?= esc($c['label']) ?></li>
                <?php else: ?>
                    <li class="breadcrumb-item"><a href="<?= $c['url'] ?>" class="text-decoration-none"><?= esc($c['label']) ?></a></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </nav>
    <a href="<?= $backUrl ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i><span>Back</span>
    </a>
</div>
