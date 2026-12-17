<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$statusBadges = [
    'open'            => 'bg-success',
    'pending_booking' => 'bg-warning text-dark',
    'booked'          => 'bg-primary',
    'closed'          => 'bg-secondary',
    'expired'         => 'bg-danger',
];
$badgeClass = $statusBadges[$job['status']] ?? 'bg-secondary';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <a href="<?= site_url('customer/jobs') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to My Job Requests
    </a>
    <div class="d-flex gap-2">
        <?php if ($job['status'] === 'open'): ?>
            <a href="<?= site_url('customer/jobs/' . (int) $job['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-pencil me-1"></i>Edit Request
            </a>
        <?php endif; ?>
        <?php if (in_array($job['status'], ['open', 'pending_booking'], true)): ?>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#closeJobModal">
                <i class="bi bi-x-circle me-1"></i>Close Request
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <span class="badge bg-light text-primary border mb-2">
                    <?= esc($job['category_name']) ?> &rsaquo; <?= esc($job['service_name']) ?>
                </span>
                <h1 class="h3 mb-0"><?= esc($job['title']) ?></h1>
            </div>
            <span class="badge <?= $badgeClass ?> text-uppercase fs-6">
                <?= esc(str_replace('_', ' ', $job['status'])) ?>
            </span>
        </div>

        <p class="mb-4"><?= nl2br(esc($job['description'])) ?></p>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-geo-alt me-1"></i>Location</div>
                    <div><?= esc($job['area']) ?>, <?= esc($job['city']) ?></div>
                    <div class="small text-muted"><?= esc($job['address']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-calendar-event me-1"></i>Schedule &amp; Method</div>
                    <div class="text-capitalize"><?= esc(str_replace('_', ' ', $job['service_method'])) ?></div>
                    <div class="small text-muted">
                        Preferred Date: <?= $job['preferred_date'] ? esc($job['preferred_date']) : 'Flexible' ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-clock me-1"></i>7-Day Window</div>
                    <div>Expires: <?= esc(date('M d, Y H:i', strtotime((string) $job['expires_at']))) ?></div>
                    <div class="small text-muted">Posted: <?= esc(date('M d, Y', strtotime((string) $job['created_at']))) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-images me-1"></i>Attached Photos (<?= count($photos) ?>/3)</span>
    </div>
    <div class="card-body">
        <?php if ($photos === []): ?>
            <p class="text-muted mb-0">No photos attached to this job request.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($photos as $photo): ?>
                    <div class="col-6 col-md-4">
                        <img
                            src="<?= base_url($photo['image_path']) ?>"
                            alt="Job photo"
                            class="job-thumb rounded border"
                            data-bs-toggle="modal"
                            data-bs-target="#photoLightboxModal"
                            data-photo-src="<?= base_url($photo['image_path']) ?>"
                        >
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quotations Comparison Section -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-chat-square-text me-1"></i>Quotations (<?= count($quotations ?? []) ?>)</span>
        <?php if (is_array($activeBooking ?? null)): ?>
            <a href="<?= site_url('customer/bookings/' . (int) $activeBooking['id']) ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-calendar-check me-1"></i>View Active Booking (<?= esc(ucfirst(str_replace('_', ' ', $activeBooking['status']))) ?>)
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (($quotations ?? []) === []): ?>
            <p class="text-muted mb-0">No quotations submitted yet. Matching providers will appear here as they respond.</p>
        <?php else: ?>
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
            <div class="row g-3">
                <?php foreach ($quotations as $quote): ?>
                    <?php
                    $qBadge     = $quoteBadges[$quote['status']] ?? 'bg-secondary';
                    $isValid    = $quote['status'] === 'pending' && strtotime((string) $quote['expires_at']) > time();
                    $canSelect  = $job['status'] === 'open' && $isValid && ! is_array($activeBooking ?? null);
                    ?>
                    <div class="col-md-6">
                        <div class="card h-100 border <?= $canSelect ? 'border-primary-subtle' : '' ?> card-hover">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h2 class="h5 mb-0">
                                            <a href="<?= site_url('providers/' . (int) $quote['provider_id']) ?>" class="text-decoration-none">
                                                <?= esc($quote['provider_name']) ?>
                                            </a>
                                        </h2>
                                        <div class="small text-muted">
                                            <?= esc($quote['provider_city']) ?> &middot; <?= (int) $quote['provider_experience'] ?> yrs exp.
                                            <?php if ((int) $quote['review_count'] > 0): ?>
                                                &middot; <strong><?= esc($quote['avg_rating']) ?>/5</strong> (<?= (int) $quote['review_count'] ?>)
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="badge <?= $qBadge ?> text-uppercase"><?= esc($quote['status']) ?></span>
                                </div>

                                <div class="p-2 bg-light rounded mb-2 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small text-muted">Quoted Price</div>
                                        <div class="h5 mb-0 text-primary">PKR <?= number_format((float) $quote['price'], 2) ?></div>
                                    </div>
                                    <div class="text-end">
                                        <div class="small text-muted">Est. Time</div>
                                        <div class="fw-semibold small"><?= esc($quote['estimated_time']) ?></div>
                                    </div>
                                </div>

                                <?php if (! empty($quote['availability'])): ?>
                                    <div class="small mb-1"><strong>Availability:</strong> <?= esc($quote['availability']) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($quote['description'])): ?>
                                    <p class="small text-muted mb-2"><?= esc($quote['description']) ?></p>
                                <?php endif; ?>

                                <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                    <span class="small text-muted">Valid until <?= esc(date('M d, Y', strtotime((string) $quote['expires_at']))) ?></span>
                                    <?php if ($canSelect): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary btn-select-quote"
                                            data-bs-toggle="modal"
                                            data-bs-target="#selectQuoteModal"
                                            data-quote-id="<?= (int) $quote['id'] ?>"
                                            data-provider-name="<?= esc($quote['provider_name']) ?>"
                                            data-price="PKR <?= number_format((float) $quote['price'], 2) ?>"
                                        >
                                            <i class="bi bi-check2-circle me-1"></i>Select Quotation
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Select Quotation Confirmation Modal -->
<div class="modal fade" id="selectQuoteModal" tabindex="-1" aria-labelledby="selectQuoteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="selectQuoteModalLabel">Confirm Quotation Selection</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Select quotation from <strong id="select-quote-provider"></strong> for <strong id="select-quote-price"></strong>?
                This will create a <strong>Pending</strong> booking and pause new quotations until the provider responds.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="select-quote-form" action="" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">Confirm Selection</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox Modal -->
<div class="modal fade" id="photoLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark border-0">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center pt-0">
                <img id="lightbox-img" src="" alt="Job photo preview" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>

<!-- Close Job Confirmation Modal -->
<div class="modal fade" id="closeJobModal" tabindex="-1" aria-labelledby="closeJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="closeJobModalLabel">Close Job Request</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to close <strong><?= esc($job['title']) ?></strong>? Providers will no longer be able to submit quotations.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="<?= site_url('customer/jobs/' . (int) $job['id'] . '/close') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">Yes, Close Request</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    $('.job-thumb').on('click', function () {
        $('#lightbox-img').attr('src', $(this).data('photo-src'));
    });

    var quoteBaseUrl = '<?= site_url('customer/quotations') ?>';
    $('.btn-select-quote').on('click', function () {
        $('#select-quote-provider').text($(this).data('provider-name'));
        $('#select-quote-price').text($(this).data('price'));
        $('#select-quote-form').attr('action', quoteBaseUrl + '/' + $(this).data('quote-id') + '/select');
    });
});
</script>
<?= $this->endSection() ?>
