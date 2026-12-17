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
                <a href="<?= site_url('services') ?>" class="btn btn-primary btn-sm">Browse Services</a>
                <a href="<?= site_url('providers') ?>" class="btn btn-outline-primary btn-sm">Find Providers</a>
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
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('provider/profile/edit') ?>" class="btn btn-primary btn-sm">Manage Profile, Areas &amp; Services</a>
                <a href="<?= site_url('providers/' . (int) $providerProfile['id']) ?>" class="btn btn-outline-secondary btn-sm">View Public Profile</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
