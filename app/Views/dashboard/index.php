<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 mb-0"><?= esc($heading) ?></h1>
            <span class="badge bg-primary text-uppercase"><?= esc($role) ?></span>
        </div>

        <p class="text-muted mb-3">
            Signed in as <strong><?= esc(session()->get('user_name')) ?></strong>
            (<?= esc(session()->get('user_email')) ?>).
        </p>

        <?php if ($role === 'customer'): ?>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('customer/jobs/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Post a Job Request</a>
                <a href="<?= site_url('customer/jobs') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-briefcase me-1"></i>My Job Requests</a>
                <a href="<?= site_url('customer/bookings') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-check me-1"></i>My Bookings</a>
                <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-grid me-1"></i>Browse Services</a>
                <a href="<?= site_url('providers') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search me-1"></i>Find Providers</a>
            </div>
        <?php endif; ?>

        <?php if ($role === 'provider' && isset($providerProfile) && is_array($providerProfile)): ?>
            <div class="alert alert-info mb-3">
                <strong>Provider Profile:</strong>
                City: <?= esc($providerProfile['city']) ?> |
                Areas: <?= esc($providerProfile['service_areas']) ?> |
                Availability: <?= esc($providerProfile['availability'] ?? 'Not set') ?> |
                Verification Status:
                <span class="badge bg-secondary text-uppercase"><?= esc($providerProfile['verification_status']) ?></span>
            </div>
            <?php if (! empty($providerTags)): ?>
                <div class="mb-3 d-flex flex-wrap align-items-center gap-1">
                    <span class="small text-muted fw-semibold me-1"><i class="bi bi-tags text-primary me-1"></i>Your Tags:</span>
                    <?php foreach ($providerTags as $pt): ?>
                        <a href="<?= site_url('search?tag=' . urlencode((string) $pt['slug'])) ?>" class="tag-chip tag-chip-sm">#<?= esc($pt['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (($pendingSuggestionsCount ?? 0) > 0): ?>
                <div class="small text-muted mb-3">
                    <i class="bi bi-hourglass-split text-warning me-1"></i>
                    You have <strong><?= (int) $pendingSuggestionsCount ?></strong> tag suggestion<?= (int) $pendingSuggestionsCount === 1 ? '' : 's' ?> awaiting admin approval.
                    <a href="<?= site_url('provider/profile/edit#suggest-tag') ?>" class="text-decoration-none">View status</a>
                </div>
            <?php endif; ?>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('provider/jobs') ?>" class="btn btn-primary btn-sm"><i class="bi bi-card-checklist me-1"></i>Matching Job Requests</a>
                <a href="<?= site_url('provider/quotations') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-text me-1"></i>My Quotations</a>
                <a href="<?= site_url('provider/bookings') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-check me-1"></i>My Bookings</a>
                <a href="<?= site_url('provider/profile/edit') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-sliders me-1"></i>Manage Offerings &amp; Tags</a>
            </div>
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('admin/complaints') ?>" class="btn btn-primary btn-sm"><i class="bi bi-flag me-1"></i>Review Complaints</a>
                <a href="<?= site_url('admin/reviews') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-star me-1"></i>Moderate Reviews</a>
                <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-grid me-1"></i>View Catalog</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
