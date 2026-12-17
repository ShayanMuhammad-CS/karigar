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
    <a href="<?= site_url('customer/bookings') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to My Bookings
    </a>
    <?php if (in_array($booking['status'], ['pending', 'accepted'], true)): ?>
        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelBookingModal">
            <i class="bi bi-x-circle me-1"></i>Cancel Booking
        </button>
    <?php endif; ?>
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

        <?php if ($booking['status'] === 'declined'): ?>
            <div class="alert alert-warning">
                The provider declined this booking. Your job request is open again—<a href="<?= site_url('customer/jobs/' . (int) $booking['job_request_id']) ?>" class="alert-link">select another valid quotation</a>.
            </div>
        <?php endif; ?>

        <?php if ($booking['status'] === 'cancelled' && ! empty($booking['cancellation_reason'])): ?>
            <div class="alert alert-secondary">
                <strong>Cancellation Reason:</strong> <?= esc($booking['cancellation_reason']) ?>
            </div>
        <?php endif; ?>

        <div class="row g-3 mt-2">
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold">Service Provider</div>
                    <div class="fw-semibold"><?= esc($booking['provider_name']) ?></div>
                    <div class="small text-muted"><?= esc($booking['provider_phone'] ?? $booking['provider_email']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold">Agreed Quotation</div>
                    <div class="fw-semibold text-primary">PKR <?= number_format((float) $booking['price'], 2) ?></div>
                    <div class="small text-muted">Est. Time: <?= esc($booking['estimated_time']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold">Location</div>
                    <div><?= esc($booking['area']) ?>, <?= esc($booking['city']) ?></div>
                    <div class="small text-muted"><?= esc($booking['address']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Review Section (only after completed booking) -->
<?php if ($booking['status'] === 'completed'): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-star-fill text-warning me-1"></i>Provider Review
        </div>
        <div class="card-body">
            <?php if (is_array($review ?? null)): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-warning">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi <?= $i <= (int) $review['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        <?php endfor; ?>
                    </span>
                    <span class="small text-muted">Submitted <?= esc(date('M d, Y', strtotime((string) $review['created_at']))) ?></span>
                </div>
                <p class="mb-0"><?= esc($review['comment'] ?? 'No written comment.') ?></p>
            <?php else: ?>
                <form action="<?= site_url('customer/bookings/' . (int) $booking['id'] . '/review') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating (1–5) <span class="text-danger">*</span></label>
                        <select class="form-select" id="rating" name="rating" required style="max-width: 220px;">
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Very Good</option>
                            <option value="3">3 - Good</option>
                            <option value="2">2 - Fair</option>
                            <option value="1">1 - Poor</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="review_comment" class="form-label">Review Comment (optional)</label>
                        <textarea class="form-control" id="review_comment" name="comment" rows="3" placeholder="Share your experience with this service provider..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i>Submit Review
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?= $this->include('partials/booking_engagement') ?>

<!-- Cancel Booking Modal -->
<div class="modal fade" id="cancelBookingModal" tabindex="-1" aria-labelledby="cancelBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= site_url('customer/bookings/' . (int) $booking['id'] . '/cancel') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5" id="cancelBookingModalLabel">Cancel Booking #<?= (int) $booking['id'] ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cancellation_reason" class="form-label">Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="3" minlength="5" required placeholder="Please explain why you are cancelling this booking..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep Booking</button>
                    <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
