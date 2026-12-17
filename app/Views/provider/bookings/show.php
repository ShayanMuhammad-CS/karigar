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
$badgeClass = $bookingBadges[$booking['status']] ?? 'bg-secondary';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <a href="<?= site_url('provider/bookings') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Bookings
    </a>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($booking['status'] === 'pending'): ?>
            <form action="<?= site_url('provider/bookings/' . (int) $booking['id'] . '/accept') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check2-circle me-1"></i>Accept Booking
                </button>
            </form>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#declineBookingModal">
                <i class="bi bi-x-circle me-1"></i>Decline
            </button>
        <?php elseif ($booking['status'] === 'accepted'): ?>
            <form action="<?= site_url('provider/bookings/' . (int) $booking['id'] . '/start') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-info text-dark">
                    <i class="bi bi-play-circle me-1"></i>Mark In Progress
                </button>
            </form>
            <form action="<?= site_url('provider/bookings/' . (int) $booking['id'] . '/complete') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check-all me-1"></i>Mark Completed
                </button>
            </form>
        <?php elseif ($booking['status'] === 'in_progress'): ?>
            <form action="<?= site_url('provider/bookings/' . (int) $booking['id'] . '/complete') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check-all me-1"></i>Mark Completed
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <span class="badge bg-light text-primary border mb-2">
                    <?= esc($booking['category_name']) ?> &rsaquo; <?= esc($booking['service_name']) ?>
                </span>
                <h1 class="h3 mb-0"><?= esc($booking['job_title']) ?></h1>
                <div class="small text-muted mt-1">Booking #<?= (int) $booking['id'] ?></div>
            </div>
            <span class="badge <?= $badgeClass ?> text-uppercase fs-6">
                <?= esc(str_replace('_', ' ', $booking['status'])) ?>
            </span>
        </div>

        <p class="mb-4"><?= nl2br(esc($booking['job_description'])) ?></p>

        <?php if ($booking['status'] === 'cancelled' && ! empty($booking['cancellation_reason'])): ?>
            <div class="alert alert-secondary">
                <strong>Customer Cancellation Reason:</strong> <?= esc($booking['cancellation_reason']) ?>
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold">Customer</div>
                    <div class="fw-semibold"><?= esc($booking['customer_name']) ?></div>
                    <div class="small text-muted"><?= esc($booking['customer_phone'] ?? $booking['customer_email']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold">Your Quotation</div>
                    <div class="fw-semibold text-primary">PKR <?= number_format((float) $booking['price'], 2) ?></div>
                    <div class="small text-muted">Est. Time: <?= esc($booking['estimated_time']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold">Address</div>
                    <div><?= esc($booking['area']) ?>, <?= esc($booking['city']) ?></div>
                    <div class="small text-muted"><?= esc($booking['address']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->include('partials/booking_engagement') ?>

<!-- Decline Booking Confirmation Modal -->
<div class="modal fade" id="declineBookingModal" tabindex="-1" aria-labelledby="declineBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="declineBookingModalLabel">Decline Booking #<?= (int) $booking['id'] ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to decline this booking? The job request will re-open so the customer can select another quotation.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="<?= site_url('provider/bookings/' . (int) $booking['id'] . '/decline') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">Yes, Decline Booking</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
