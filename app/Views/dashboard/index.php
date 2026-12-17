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

        <?php if ($role === 'provider' && isset($providerProfile) && is_array($providerProfile)): ?>
            <div class="alert alert-info mb-0">
                <strong>Provider Profile:</strong>
                City: <?= esc($providerProfile['city']) ?> |
                Areas: <?= esc($providerProfile['service_areas']) ?> |
                Verification Status:
                <span class="badge bg-secondary text-uppercase"><?= esc($providerProfile['verification_status']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
