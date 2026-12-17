<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$quoteBadges = [
    'pending'  => 'bg-success',
    'selected' => 'bg-warning text-dark',
    'accepted' => 'bg-primary',
    'declined' => 'bg-danger',
    'closed'   => 'bg-secondary',
    'expired'  => 'bg-dark',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">My Quotations</h1>
        <p class="text-muted mb-0">Review your submitted quotations and edit pending quotes while requests are open.</p>
    </div>
    <a href="<?= site_url('provider/jobs') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-card-checklist me-1"></i>Browse Matching Jobs
    </a>
</div>

<ul class="nav nav-pills mb-4 gap-1">
    <?php
    $tabs = [
        ''         => 'All',
        'pending'  => 'Pending',
        'selected' => 'Selected',
        'accepted' => 'Accepted',
        'declined' => 'Declined',
        'closed'   => 'Closed',
        'expired'  => 'Expired',
    ];
    ?>
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === $key ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('provider/quotations' . ($key !== '' ? '?status=' . $key : '')) ?>">
                <?= esc($label) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($quotations === []): ?>
    <div class="alert alert-info">No quotations found for this filter.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($quotations as $quote): ?>
            <?php $badgeClass = $quoteBadges[$quote['status']] ?? 'bg-secondary'; ?>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-primary border"><?= esc($quote['service_name']) ?></span>
                            <span class="badge <?= $badgeClass ?> text-uppercase"><?= esc($quote['status']) ?></span>
                        </div>
                        <h2 class="h5 mb-1"><?= esc($quote['job_title']) ?></h2>
                        <div class="small text-muted mb-2">
                            <i class="bi bi-person me-1"></i><?= esc($quote['customer_name']) ?> &middot;
                            <i class="bi bi-geo-alt me-1"></i><?= esc($quote['job_area']) ?>, <?= esc($quote['job_city']) ?>
                        </div>
                        <div class="p-2 bg-light rounded mb-3 d-flex justify-content-between">
                            <div><strong>PKR <?= number_format((float) $quote['price'], 2) ?></strong></div>
                            <div class="small text-muted"><?= esc($quote['estimated_time']) ?></div>
                        </div>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Expires <?= esc(date('M d, Y', strtotime((string) $quote['expires_at']))) ?></span>
                            <?php if ($quote['status'] === 'pending' && $quote['job_status'] === 'open'): ?>
                                <a href="<?= site_url('provider/quotations/' . (int) $quote['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil me-1"></i>Edit Quotation
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
