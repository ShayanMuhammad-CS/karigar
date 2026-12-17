<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-1">Matching Job Requests</h1>
        <p class="text-muted mb-0">Open customer requests matching your registered services and service areas.</p>
    </div>
    <a href="<?= site_url('provider/profile/edit') ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-sliders me-1"></i>Update Services &amp; Areas
    </a>
</div>

<?php if ($profile !== null): ?>
    <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="small">
            <strong>Your Coverage:</strong>
            <?= esc($profile['city']) ?> (<?= esc($profile['service_areas']) ?>) &middot;
            <strong>Services:</strong> <?= count($offeredServices) ?> active
        </div>
        <?php if ($offeredServices === []): ?>
            <a href="<?= site_url('provider/profile/edit') ?>" class="btn btn-sm btn-warning">Select Services to See Jobs</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= site_url('provider/jobs') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="filter-service" class="form-label small">Service</label>
                <select name="service_id" id="filter-service" class="form-select">
                    <option value="">All My Services</option>
                    <?php foreach ($offeredServices as $srv): ?>
                        <option value="<?= (int) $srv['id'] ?>" <?= (int) $filters['service_id'] === (int) $srv['id'] ? 'selected' : '' ?>>
                            <?= esc($srv['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter-area" class="form-label small">Area</label>
                <select name="area" id="filter-area" class="form-select">
                    <option value="">All My Areas</option>
                    <?php foreach ($areas as $areaName): ?>
                        <option value="<?= esc($areaName) ?>" <?= strtolower($filters['area']) === strtolower($areaName) ? 'selected' : '' ?>>
                            <?= esc($areaName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="filter-method" class="form-label small">Method</label>
                <select name="service_method" id="filter-method" class="form-select">
                    <option value="">Any</option>
                    <option value="on_site" <?= $filters['service_method'] === 'on_site' ? 'selected' : '' ?>>On-site</option>
                    <option value="pickup" <?= $filters['service_method'] === 'pickup' ? 'selected' : '' ?>>Pickup</option>
                    <option value="remote" <?= $filters['service_method'] === 'remote' ? 'selected' : '' ?>>Remote</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="filter-q" class="form-label small">Keyword</label>
                <div class="input-group">
                    <input type="text" name="q" id="filter-q" class="form-control" placeholder="Search title or description..." value="<?= esc($filters['q']) ?>">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= site_url('provider/jobs') ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($jobs === []): ?>
    <div class="alert alert-info">No open job requests currently match your registered services and areas.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($jobs as $job): ?>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-primary border">
                                <?= esc($job['category_name']) ?> &rsaquo; <?= esc($job['service_name']) ?>
                            </span>
                            <?php if ((int) $job['has_quoted'] === 1): ?>
                                <span class="badge bg-info text-dark">Quoted</span>
                            <?php else: ?>
                                <span class="badge bg-success">Open</span>
                            <?php endif; ?>
                        </div>

                        <h2 class="h5 card-title mb-1"><?= esc($job['title']) ?></h2>
                        <p class="text-muted small mb-3"><?= esc(mb_strimwidth((string) $job['description'], 0, 140, '...')) ?></p>

                        <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
                            <span><i class="bi bi-person me-1"></i><?= esc($job['customer_name']) ?></span>
                            <span><i class="bi bi-geo-alt me-1"></i><?= esc($job['area']) ?>, <?= esc($job['city']) ?></span>
                            <span><i class="bi bi-images me-1"></i><?= (int) $job['photo_count'] ?> photo(s)</span>
                        </div>

                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">
                                <i class="bi bi-clock me-1"></i>Expires <?= esc(date('M d, Y', strtotime((string) $job['expires_at']))) ?>
                            </span>
                            <a href="<?= site_url('provider/jobs/' . (int) $job['id']) ?>" class="btn btn-sm btn-primary">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
