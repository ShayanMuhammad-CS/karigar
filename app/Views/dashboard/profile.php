<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">My Profile</h1>
        <dl class="row mb-0">
            <dt class="col-sm-3">Name</dt>
            <dd class="col-sm-9"><?= esc($user['name'] ?? '') ?></dd>

            <dt class="col-sm-3">Email</dt>
            <dd class="col-sm-9"><?= esc($user['email'] ?? '') ?></dd>

            <dt class="col-sm-3">Phone</dt>
            <dd class="col-sm-9"><?= esc($user['phone'] ?? 'Not provided') ?></dd>

            <dt class="col-sm-3">Role</dt>
            <dd class="col-sm-9"><span class="badge bg-primary text-uppercase"><?= esc($user['role'] ?? '') ?></span></dd>

            <?php if (is_array($providerProfile ?? null)): ?>
                <dt class="col-sm-3">City</dt>
                <dd class="col-sm-9"><?= esc($providerProfile['city']) ?></dd>

                <dt class="col-sm-3">Service Areas</dt>
                <dd class="col-sm-9"><?= esc($providerProfile['service_areas']) ?></dd>

                <dt class="col-sm-3">Verification</dt>
                <dd class="col-sm-9"><span class="badge bg-secondary text-uppercase"><?= esc($providerProfile['verification_status']) ?></span></dd>
            <?php endif; ?>
        </dl>
    </div>
</div>
<?= $this->endSection() ?>
