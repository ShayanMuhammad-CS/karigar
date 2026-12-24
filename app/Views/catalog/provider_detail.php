<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\ContactLinks;

$telHref      = ContactLinks::telHref($provider['phone'] ?? null);
$whatsappHref = ContactLinks::whatsappHref(
    $provider['phone'] ?? null,
    'Assalam-o-Alaikum ' . ($provider['name'] ?? '') . ', I found your profile on Karigar and would like to inquire about a service.'
);
$bookUrl = site_url('customer/jobs/create?city=' . urlencode((string) ($provider['city'] ?? '')));
?>
<div class="card shadow-sm border mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h1 class="h3 mb-1"><?= esc($provider['name']) ?></h1>
                <p class="text-muted mb-0">
                    <i class="bi bi-geo-alt me-1"></i><?= esc($provider['city']) ?> &middot; <?= (int) $provider['experience'] ?> years experience
                </p>
            </div>
            <div class="text-end">
                <?php $status = (string) $provider['verification_status']; ?>
                <span class="badge <?= $status === 'verified' ? 'bg-success' : ($status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?> text-uppercase">
                    <i class="bi <?= $status === 'verified' ? 'bi-patch-check-fill' : 'bi-clock' ?> me-1"></i><?= esc($status) ?>
                </span>
                <div class="small text-muted mt-1">
                    <?php if ((int) $provider['review_count'] > 0): ?>
                        <i class="bi bi-star-fill text-warning me-1"></i><strong><?= esc($provider['avg_rating']) ?>/5</strong> (<?= (int) $provider['review_count'] ?> reviews)
                    <?php else: ?>
                        No reviews yet
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <p class="mb-3"><?= esc($provider['description'] ?? 'No description provided.') ?></p>

        <?php if (! empty($tags)): ?>
            <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                <span class="small text-muted fw-semibold me-1"><i class="bi bi-tags text-primary me-1"></i>Skills &amp; Tags:</span>
                <?php foreach ($tags as $t): ?>
                    <a href="<?= site_url('search?tag=' . urlencode((string) $t['slug'])) ?>" class="tag-chip tag-chip-sm">
                        #<?= esc($t['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="<?= $bookUrl ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-calendar-plus"></i><span>Book / Request Quote</span>
            </a>
            <?php if ($whatsappHref !== null): ?>
                <a href="<?= esc($whatsappHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
                </a>
            <?php endif; ?>
            <?php if ($telHref !== null): ?>
                <a href="<?= esc($telHref) ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-telephone"></i><span>Call <?= esc($provider['phone']) ?></span>
                </a>
            <?php endif; ?>
        </div>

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

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Offered Services</div>
    <div class="card-body">
        <?php if ($services === []): ?>
            <p class="text-muted mb-0">This provider has not listed specific services yet.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($services as $srv): ?>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-light text-primary border"><?= esc($srv['category_name']) ?></span>
                                <?php if (! empty($srv['starting_price'])): ?>
                                    <span class="small text-success fw-semibold">From PKR <?= number_format((float) $srv['starting_price'], 0) ?></span>
                                <?php endif; ?>
                            </div>
                            <h2 class="h6 mb-1">
                                <?php if (! empty($srv['slug'])): ?>
                                    <a href="<?= site_url('services/' . $srv['slug']) ?>" class="text-decoration-none text-dark"><?= esc($srv['name']) ?></a>
                                <?php else: ?>
                                    <?= esc($srv['name']) ?>
                                <?php endif; ?>
                            </h2>
                            <p class="small text-muted mb-0"><?= esc($srv['description'] ?? '') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-star-fill text-warning me-1"></i>Customer Reviews (<?= count($reviews ?? []) ?>)</span>
        <?php if ((int) $provider['review_count'] > 0): ?>
            <span class="small text-muted">Average: <strong><?= esc($provider['avg_rating']) ?>/5</strong></span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (($reviews ?? []) === []): ?>
            <p class="text-muted mb-0">No customer reviews yet.</p>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($reviews as $rev): ?>
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div>
                                <strong><?= esc($rev['customer_name']) ?></strong>
                                <span class="text-muted small ms-2">&middot; <?= esc($rev['job_title']) ?></span>
                            </div>
                            <span class="text-warning small">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi <?= $i <= (int) $rev['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                <?php endfor; ?>
                            </span>
                        </div>
                        <?php if (! empty($rev['comment'])): ?>
                            <p class="mb-1 small"><?= esc($rev['comment']) ?></p>
                        <?php endif; ?>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <?= esc(date('M d, Y', strtotime((string) $rev['created_at']))) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
