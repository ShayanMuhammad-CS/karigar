<?php
$session          = session();
$userName         = (string) ($session->get('user_name') ?? 'Admin');
$unreadNotifCount = (new \App\Models\NotificationModel())->getUnreadCount((int) $session->get('user_id'));
$currentUri       = trim(uri_string(), '/');

$navItems = [
    ['url' => 'admin/dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard', 'match' => 'admin/dashboard'],
    ['url' => 'admin/users', 'icon' => 'bi-people', 'label' => 'Users & Providers', 'match' => 'admin/users'],
    ['url' => 'admin/catalog', 'icon' => 'bi-grid', 'label' => 'Categories & Services', 'match' => 'admin/catalog'],
    ['url' => 'admin/tags', 'icon' => 'bi-tags', 'label' => 'Tags & Suggestions', 'match' => 'admin/tags'],
    ['url' => 'admin/jobs', 'icon' => 'bi-briefcase', 'label' => 'Job Requests', 'match' => 'admin/jobs'],
    ['url' => 'admin/bookings', 'icon' => 'bi-calendar-check', 'label' => 'Bookings', 'match' => 'admin/bookings'],
    ['url' => 'admin/complaints', 'icon' => 'bi-flag', 'label' => 'Complaints', 'match' => 'admin/complaints'],
    ['url' => 'admin/reviews', 'icon' => 'bi-star', 'label' => 'Review Moderation', 'match' => 'admin/reviews'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Karigar Admin') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <style>
        .admin-sidebar {
            width: 250px;
            min-height: 100vh;
        }
        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.78);
            border-radius: 0.375rem;
            padding: 0.55rem 0.85rem;
        }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.14);
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>
<body class="bg-light">
<div class="d-flex">
    <!-- Desktop Sidebar -->
    <aside class="admin-sidebar bg-dark text-white d-none d-lg-flex flex-column p-3 flex-shrink-0">
        <a href="<?= site_url('admin/dashboard') ?>" class="d-flex align-items-center justify-content-center bg-white rounded p-2 mb-3 text-decoration-none">
            <img src="<?= base_url('assets/images/karigar-logo.png') ?>" alt="Karigar Admin" height="38" class="img-fluid">
        </a>
        <ul class="nav nav-pills flex-column gap-1 mb-auto">
            <?php foreach ($navItems as $item): ?>
                <?php $active = str_starts_with($currentUri, $item['match']); ?>
                <li class="nav-item">
                    <a href="<?= site_url($item['url']) ?>" class="nav-link <?= $active ? 'active' : '' ?>">
                        <i class="bi <?= $item['icon'] ?> me-2"></i><?= esc($item['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <hr class="border-secondary">
        <div class="d-grid gap-2">
            <a href="<?= site_url('services') ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>Public Catalog
            </a>
            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="adminOffcanvas" aria-labelledby="adminOffcanvasLabel">
        <div class="offcanvas-header">
            <a href="<?= site_url('admin/dashboard') ?>" class="bg-white rounded px-2 py-1 text-decoration-none">
                <img src="<?= base_url('assets/images/karigar-logo.png') ?>" alt="Karigar Admin" height="32">
            </a>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <?php foreach ($navItems as $item): ?>
                    <?php $active = str_starts_with($currentUri, $item['match']); ?>
                    <li class="nav-item">
                        <a href="<?= site_url($item['url']) ?>" class="nav-link text-white <?= $active ? 'active' : '' ?>">
                            <i class="bi <?= $item['icon'] ?> me-2"></i><?= esc($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <hr class="border-secondary">
            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Logout</button>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 d-flex flex-column min-vh-100" style="min-width: 0;">
        <header class="bg-white border-bottom px-4 py-2 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminOffcanvas">
                    <i class="bi bi-list"></i>
                </button>
                <span class="text-muted small d-none d-sm-inline">Marketplace Administration</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= site_url('notifications') ?>" class="text-dark text-decoration-none position-relative" title="Notifications">
                    <i class="bi bi-bell fs-5"></i>
                    <?php if ($unreadNotifCount > 0): ?>
                        <span class="badge rounded-pill bg-danger"><?= $unreadNotifCount ?></span>
                    <?php endif; ?>
                </a>
                <span class="small text-muted">
                    <i class="bi bi-person-circle me-1"></i><?= esc($userName) ?>
                </span>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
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
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
