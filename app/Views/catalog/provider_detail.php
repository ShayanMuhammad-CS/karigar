<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('providers') ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Providers</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h1 class="h3 mb-1"><?= esc($provider['name']) ?></h1>
                <p class="text-muted mb-0">
                    <?= esc($provider['city']) ?> &middot; <?= (int) $provider['experience'] ?> years experience
                </p>
            </div>
            <div class="text-end">
                <?php $status = (string) $provider['verification_status']; ?>
                <span class="badge <?= $status === 'verified' ? 'bg-success' : ($status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?> text-uppercase">
                    <?= esc($status) ?>
                </span>
                <div class="small text-muted mt-1">
                    <?php if ((int) $provider['review_count'] > 0): ?>
                        Rating: <strong><?= esc($provider['avg_rating']) ?>/5</strong> (<?= (int) $provider['review_count'] ?> reviews)
                    <?php else: ?>
                        No reviews yet
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <p class="mb-3"><?= esc($provider['description'] ?? 'No description provided.') ?></p>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted fw-semibold">Service Areas</div>
                    <div><?= esc($provider['service_areas']) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted fw-semibold">Availability</div>
                    <div><?= esc($provider['availability'] ?? 'Not specified') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-semibold">Offered Services</div>
    <div class="card-body">
        <?php if ($services === []): ?>
            <p class="text-muted mb-0">This provider has not listed specific services yet.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($services as $srv): ?>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <span class="badge bg-light text-primary border mb-1"><?= esc($srv['category_name']) ?></span>
                            <h2 class="h6 mb-1"><?= esc($srv['name']) ?></h2>
                            <p class="small text-muted mb-0"><?= esc($srv['description'] ?? '') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
