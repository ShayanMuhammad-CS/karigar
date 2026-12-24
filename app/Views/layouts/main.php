<?php
$session    = session();
$isLoggedIn = (bool) $session->get('isLoggedIn');
$userRole   = (string) ($session->get('user_role') ?? '');
$userName   = (string) ($session->get('user_name') ?? '');
$unreadNotifCount = $isLoggedIn
    ? (new \App\Models\NotificationModel())->getUnreadCount((int) $session->get('user_id'))
    : 0;
$currentPath = trim(uri_string(), '/');
$dashUrl     = match ($userRole) {
    'admin'    => site_url('admin/dashboard'),
    'provider' => site_url('provider/dashboard'),
    default    => site_url('customer/dashboard'),
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Karigar') ?></title>
    <?php if (! empty($metaDescription)): ?>
        <meta name="description" content="<?= esc($metaDescription) ?>">
        <meta property="og:description" content="<?= esc($metaDescription) ?>">
    <?php endif; ?>
    <meta property="og:title" content="<?= esc($title ?? 'Karigar') ?>">
    <meta property="og:type" content="website">
    <?php if (! empty($canonicalUrl)): ?>
        <link rel="canonical" href="<?= esc($canonicalUrl) ?>">
        <meta property="og:url" content="<?= esc($canonicalUrl) ?>">
    <?php endif; ?>
    <?php if (! empty($jsonLd) && is_array($jsonLd)): ?>
        <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm karigar-navbar py-2">
        <div class="container">
            <a class="navbar-brand py-0 me-lg-4 d-flex align-items-center" href="<?= site_url('/') ?>">
                <img src="<?= base_url('assets/images/karigar-logo.png') ?>" alt="Karigar - Find, Book, Get It Done" height="42" class="d-inline-block align-top">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#karigarNav" aria-controls="karigarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="karigarNav">
                <ul class="navbar-nav me-auto align-items-lg-center gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentPath, 'services') ? 'active' : '' ?>" href="<?= site_url('services') ?>"><i class="bi bi-grid"></i><span>Services</span></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentPath, 'providers') ? 'active' : '' ?>" href="<?= site_url('providers') ?>"><i class="bi bi-people"></i><span>Find Providers</span></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentPath, 'search') ? 'active' : '' ?>" href="<?= site_url('search') ?>"><i class="bi bi-search"></i><span>Search</span></a>
                    </li>
                    <?php if ($isLoggedIn && $userRole === 'customer'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPath === 'customer/jobs' ? 'active' : '' ?>" href="<?= site_url('customer/jobs') ?>"><i class="bi bi-briefcase"></i><span>My Jobs</span></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentPath, 'customer/bookings') ? 'active' : '' ?>" href="<?= site_url('customer/bookings') ?>"><i class="bi bi-calendar-check"></i><span>My Bookings</span></a>
                        </li>
                        <li class="nav-item ms-lg-2">
                            <a class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1" href="<?= site_url('customer/jobs/create') ?>"><i class="bi bi-plus-circle"></i><span>Post a Job</span></a>
                        </li>
                    <?php elseif ($isLoggedIn && $userRole === 'provider'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentPath, 'provider/jobs') ? 'active' : '' ?>" href="<?= site_url('provider/jobs') ?>"><i class="bi bi-card-checklist"></i><span>Matching Jobs</span></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentPath, 'provider/quotations') ? 'active' : '' ?>" href="<?= site_url('provider/quotations') ?>"><i class="bi bi-file-earmark-text"></i><span>My Quotes</span></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentPath, 'provider/bookings') ? 'active' : '' ?>" href="<?= site_url('provider/bookings') ?>"><i class="bi bi-calendar-check"></i><span>Bookings</span></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentPath, 'provider/profile') ? 'active' : '' ?>" href="<?= site_url('provider/profile/edit') ?>"><i class="bi bi-sliders"></i><span>Offerings</span></a>
                        </li>
                    <?php elseif ($isLoggedIn && $userRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentPath, 'admin') ? 'active' : '' ?>" href="<?= site_url('admin/dashboard') ?>"><i class="bi bi-speedometer2"></i><span>Admin Panel</span></a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <?php if ($isLoggedIn): ?>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="<?= site_url('notifications') ?>" title="Notifications" aria-label="Notifications">
                                <i class="bi bi-bell"></i>
                                <?php if ($unreadNotifCount > 0): ?>
                                    <span class="badge rounded-pill bg-danger ms-1"><?= $unreadNotifCount ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="userAccountDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i>
                                <span><?= esc($userName) ?></span>
                                <span class="badge bg-primary text-uppercase"><?= esc($userRole) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userAccountDropdown">
                                <li><a class="dropdown-item" href="<?= $dashUrl ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person me-2"></i>Profile</a></li>
                                <?php if ($userRole !== 'admin'): ?>
                                    <li><a class="dropdown-item" href="<?= site_url('complaints') ?>"><i class="bi bi-flag me-2"></i>Complaints</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= site_url('login') ?>">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm" href="<?= site_url('register') ?>">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <?= $this->include('partials/breadcrumbs') ?>
        <?php if ($session->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc($session->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($session->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc($session->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php $errors = $session->getFlashdata('errors'); ?>
        <?php if (is_array($errors) && $errors !== []): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <script>
        window.KARIGAR_URLS = {
            suggest: '<?= site_url('search/suggest') ?>',
            search: '<?= site_url('search') ?>',
            services: '<?= site_url('services') ?>',
            providers: '<?= site_url('providers') ?>'
        };
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="<?= base_url('assets/js/app.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
