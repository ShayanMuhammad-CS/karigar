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
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">My Job Requests</h1>
        <p class="text-muted mb-0">Track open requests, manage details, and review your request history.</p>
    </div>
    <a href="<?= site_url('customer/jobs/create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Post a Job Request
    </a>
</div>

<ul class="nav nav-pills mb-4 gap-1">
    <?php
    $tabs = [
        ''                => 'All',
        'open'            => 'Open',
        'pending_booking' => 'Pending Booking',
        'booked'          => 'Booked',
        'closed'          => 'Closed',
        'expired'         => 'Expired',
    ];
    ?>
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === $key ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('customer/jobs' . ($key !== '' ? '?status=' . $key : '')) ?>">
                <?= esc($label) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($jobs === []): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-briefcase fs-1 text-muted d-block mb-2"></i>
            <h2 class="h5">No job requests found</h2>
            <p class="text-muted mb-3">Post a job request to receive quotations from matching local service providers.</p>
            <a href="<?= site_url('customer/jobs/create') ?>" class="btn btn-primary">Post Your First Job</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($jobs as $job): ?>
            <?php $badgeClass = $statusBadges[$job['status']] ?? 'bg-secondary'; ?>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-primary border">
                                <?= esc($job['category_name']) ?> &rsaquo; <?= esc($job['service_name']) ?>
                            </span>
                            <span class="badge <?= $badgeClass ?> text-uppercase">
                                <?= esc(str_replace('_', ' ', $job['status'])) ?>
                            </span>
                        </div>

                        <h2 class="h5 card-title mb-1">
                            <a href="<?= site_url('customer/jobs/' . (int) $job['id']) ?>" class="text-decoration-none text-dark">
                                <?= esc($job['title']) ?>
                            </a>
                        </h2>
                        <p class="text-muted small mb-3"><?= esc(mb_strimwidth((string) $job['description'], 0, 130, '...')) ?></p>

                        <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
                            <span><i class="bi bi-geo-alt me-1"></i><?= esc($job['area']) ?>, <?= esc($job['city']) ?></span>
                            <span><i class="bi bi-images me-1"></i><?= (int) $job['photo_count'] ?>/3 photos</span>
                            <span><i class="bi bi-chat-square-text me-1"></i><?= (int) $job['quotation_count'] ?> quotes</span>
                        </div>

                        <div class="mt-auto pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="small text-muted">
                                <i class="bi bi-clock me-1"></i>Expires <?= esc(date('M d, Y', strtotime((string) $job['expires_at']))) ?>
                            </span>
                            <div class="d-flex gap-2">
                                <a href="<?= site_url('customer/jobs/' . (int) $job['id']) ?>" class="btn btn-sm btn-outline-primary">View</a>
                                <?php if ($job['status'] === 'open'): ?>
                                    <a href="<?= site_url('customer/jobs/' . (int) $job['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <?php endif; ?>
                                <?php if (in_array($job['status'], ['open', 'pending_booking'], true)): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger btn-close-job"
                                        data-bs-toggle="modal"
                                        data-bs-target="#closeJobModal"
                                        data-job-id="<?= (int) $job['id'] ?>"
                                        data-job-title="<?= esc($job['title']) ?>"
                                    >
                                        Close
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Close Job Confirmation Modal -->
<div class="modal fade" id="closeJobModal" tabindex="-1" aria-labelledby="closeJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="closeJobModalLabel">Close Job Request</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to close <strong id="close-job-title"></strong>? Providers will no longer be able to submit quotations for this request.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="close-job-form" action="" method="post">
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
    var baseCloseUrl = '<?= site_url('customer/jobs') ?>';
    $('.btn-close-job').on('click', function () {
        var jobId = $(this).data('job-id');
        var title = $(this).data('job-title');
        $('#close-job-title').text(title);
        $('#close-job-form').attr('action', baseCloseUrl + '/' + jobId + '/close');
    });
});
</script>
<?= $this->endSection() ?>
