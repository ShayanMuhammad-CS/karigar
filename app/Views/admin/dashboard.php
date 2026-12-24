<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Admin Dashboard</h1>
        <p class="text-muted mb-0">Marketplace overview, verification queues, and moderation alerts.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('admin/users?verification=pending') ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-shield-check me-1"></i>Pending Verifications (<?= (int) $stats['pending_verifications'] ?>)
        </a>
        <a href="<?= site_url('admin/tags?status=pending') ?>" class="btn btn-sm btn-outline-warning">
            <i class="bi bi-tags me-1"></i>Pending Tags (<?= (int) ($stats['pending_tags'] ?? 0) ?>)
        </a>
        <a href="<?= site_url('admin/complaints?status=open') ?>" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-flag me-1"></i>Open Complaints (<?= (int) $stats['open_complaints'] ?>)
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Users</span>
                    <i class="bi bi-people text-primary fs-4"></i>
                </div>
                <div class="h3 mb-1"><?= (int) $stats['total_users'] ?></div>
                <div class="small text-muted">
                    <?= (int) $stats['customers'] ?> customers &middot; <?= (int) $stats['providers'] ?> providers
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Catalog</span>
                    <i class="bi bi-grid text-success fs-4"></i>
                </div>
                <div class="h3 mb-1"><?= (int) $stats['services'] ?></div>
                <div class="small text-muted">
                    Services across <?= (int) $stats['categories'] ?> categories
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Job Requests</span>
                    <i class="bi bi-briefcase text-info fs-4"></i>
                </div>
                <div class="h3 mb-1"><?= (int) $stats['total_jobs'] ?></div>
                <div class="small text-muted">
                    <?= (int) $stats['open_jobs'] ?> currently open
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Bookings &amp; Trust</span>
                    <i class="bi bi-calendar-check text-warning fs-4"></i>
                </div>
                <div class="h3 mb-1"><?= (int) $stats['total_bookings'] ?></div>
                <div class="small text-muted">
                    <?= (int) $stats['active_bookings'] ?> active &middot; <?= (int) $stats['completed_bookings'] ?> completed &middot; <?= (int) $stats['total_reviews'] ?> reviews
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-shield-exclamation me-1"></i>Pending Provider Verifications</span>
                <a href="<?= site_url('admin/users?verification=pending') ?>" class="btn btn-sm btn-link text-decoration-none">View All</a>
            </div>
            <div class="card-body">
                <?php if ($pendingProviders === []): ?>
                    <p class="text-muted small mb-0">No pending provider verifications.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($pendingProviders as $pp): ?>
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small"><?= esc($pp['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <?= esc($pp['city']) ?> &middot; <?= (int) $pp['experience'] ?> yrs exp.
                                    </div>
                                </div>
                                <a href="<?= site_url('admin/users?role=provider&verification=pending') ?>" class="btn btn-sm btn-outline-primary">Review</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-flag me-1"></i>Recent Complaints</span>
                <a href="<?= site_url('admin/complaints') ?>" class="btn btn-sm btn-link text-decoration-none">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recentComplaints === []): ?>
                    <p class="text-muted small mb-0">No complaints recorded.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentComplaints as $comp): ?>
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small">#<?= (int) $comp['id'] ?> &middot; <?= esc($comp['category']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <?= esc($comp['submitter_name']) ?> &middot; <?= esc(str_replace('_', ' ', $comp['status'])) ?>
                                    </div>
                                </div>
                                <a href="<?= site_url('admin/complaints/' . (int) $comp['id']) ?>" class="btn btn-sm btn-outline-secondary">Inspect</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
