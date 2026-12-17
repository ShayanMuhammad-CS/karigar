<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$bookingBadges = [
    'pending'     => 'bg-warning text-dark',
    'accepted'    => 'bg-primary',
    'in_progress' => 'bg-info text-dark',
    'completed'   => 'bg-success',
    'declined'    => 'bg-danger',
    'cancelled'   => 'bg-secondary',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Provider Bookings</h1>
        <p class="text-muted mb-0">Confirm pending bookings, update service status, and review completed jobs.</p>
    </div>
    <a href="<?= site_url('provider/quotations') ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-file-earmark-text me-1"></i>My Quotations
    </a>
</div>

<ul class="nav nav-pills mb-4 gap-1">
    <?php
    $tabs = [
        ''            => 'All',
        'pending'     => 'Pending',
        'accepted'    => 'Accepted',
        'in_progress' => 'In Progress',
        'completed'   => 'Completed',
        'declined'    => 'Declined',
        'cancelled'   => 'Cancelled',
    ];
    ?>
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === $key ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('provider/bookings' . ($key !== '' ? '?status=' . $key : '')) ?>">
                <?= esc($label) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($bookings === []): ?>
    <div class="alert alert-info">No bookings found for this filter.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($bookings as $booking): ?>
            <?php $badgeClass = $bookingBadges[$booking['status']] ?? 'bg-secondary'; ?>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-primary border"><?= esc($booking['service_name']) ?></span>
                            <span class="badge <?= $badgeClass ?> text-uppercase"><?= esc(str_replace('_', ' ', $booking['status'])) ?></span>
                        </div>
                        <h2 class="h5 mb-1"><?= esc($booking['job_title']) ?></h2>
                        <div class="small text-muted mb-2">
                            <i class="bi bi-person me-1"></i>Customer: <?= esc($booking['customer_name']) ?> &middot;
                            <i class="bi bi-geo-alt me-1"></i><?= esc($booking['area']) ?>, <?= esc($booking['city']) ?>
                        </div>
                        <div class="p-2 bg-light rounded mb-3 d-flex justify-content-between">
                            <strong>PKR <?= number_format((float) $booking['price'], 2) ?></strong>
                            <span class="small text-muted"><?= esc($booking['estimated_time']) ?></span>
                        </div>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Booking #<?= (int) $booking['id'] ?></span>
                            <a href="<?= site_url('provider/bookings/' . (int) $booking['id']) ?>" class="btn btn-sm btn-primary">Manage Booking</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
