<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php use App\Libraries\CatalogIcons; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-grid-1x2 text-primary me-2"></i>Service Catalog</h1>
        <p class="text-muted mb-0">Browse categories and services available across Karigar.</p>
    </div>
    <a href="<?= site_url('providers') ?>" class="btn btn-outline-primary">
        <i class="bi bi-people me-1"></i>Browse All Providers
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="card shadow-sm border">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-funnel me-1 text-primary"></i>Categories
            </div>
            <div class="list-group list-group-flush">
                <a href="<?= site_url('services') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === 0 ? 'active' : '' ?>">
                    <span><i class="bi bi-grid me-2"></i>All Categories</span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php $catIcon = CatalogIcons::forCategory((string) $cat['name']); ?>
                    <a href="<?= site_url('services?category=' . (int) $cat['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === (int) $cat['id'] ? 'active' : '' ?>">
                        <span><i class="bi <?= $catIcon ?> me-2"></i><?= esc($cat['name']) ?></span>
                        <span class="badge rounded-pill <?= $selectedCategory === (int) $cat['id'] ? 'bg-light text-dark' : 'bg-secondary' ?>">
                            <?= (int) $cat['service_count'] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <form action="<?= site_url('services') ?>" method="get" class="mb-3">
            <?php if ($selectedCategory > 0): ?>
                <input type="hidden" name="category" value="<?= $selectedCategory ?>">
            <?php endif; ?>
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" id="service-search" class="form-control" placeholder="Search services by name or keyword..." value="<?= esc($search) ?>">
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($search !== '' || $selectedCategory > 0): ?>
                    <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($services === []): ?>
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>No services matched your filter.</div>
        <?php else: ?>
            <div class="row g-3" id="services-grid">
                <?php foreach ($services as $service): ?>
                    <?php
                    $catIcon = CatalogIcons::forCategory((string) $service['category_name']);
                    $srvIcon = CatalogIcons::forService((string) $service['name'], (string) $service['category_name']);
                    ?>
                    <div class="col-md-6 service-card-item">
                        <div class="card h-100 shadow-sm border card-hover">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="bi <?= $catIcon ?> me-1"></i><?= esc($service['category_name']) ?>
                                    </span>
                                    <span class="rounded-3 bg-light border d-inline-flex align-items-center justify-content-center text-primary" style="width: 38px; height: 38px;">
                                        <i class="bi <?= $srvIcon ?> fs-5"></i>
                                    </span>
                                </div>
                                <h2 class="h5 card-title mb-2"><?= esc($service['name']) ?></h2>
                                <p class="card-text text-muted small flex-grow-1"><?= esc($service['description'] ?? '') ?></p>
                                <a href="<?= site_url('providers?service_id=' . (int) $service['id']) ?>" class="btn btn-sm btn-outline-primary align-self-start">
                                    Find Providers <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
