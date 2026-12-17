<?= $this->extend('layouts/admin') ?>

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
<div class="mb-4">
    <h1 class="h3 mb-1">Job Requests</h1>
    <p class="text-muted mb-0">Monitor customer job requests and intervene when necessary.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= site_url('admin/jobs') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="status" class="form-label small">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['open', 'pending_booking', 'booked', 'closed', 'expired'] as $st): ?>
                        <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= esc(ucfirst(str_replace('_', ' ', $st))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-9">
                <label for="q" class="form-label small">Search</label>
                <div class="input-group">
                    <input type="text" name="q" id="q" class="form-control" value="<?= esc($search) ?>" placeholder="Title, city, area, or customer...">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= site_url('admin/jobs') ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Job &amp; Service</th>
                    <th>Customer</th>
                    <th>Location</th>
                    <th>Quotes</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($jobs === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No job requests matched your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                        <?php $badgeClass = $statusBadges[$job['status']] ?? 'bg-secondary'; ?>
                        <tr>
                            <td>#<?= (int) $job['id'] ?></td>
                            <td>
                                <div class="fw-semibold small"><?= esc($job['title']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= esc($job['category_name']) ?> &rsaquo; <?= esc($job['service_name']) ?></div>
                            </td>
                            <td class="small"><?= esc($job['customer_name']) ?></td>
                            <td class="small"><?= esc($job['area']) ?>, <?= esc($job['city']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= (int) $job['quotation_count'] ?></span></td>
                            <td><span class="badge <?= $badgeClass ?> text-uppercase"><?= esc(str_replace('_', ' ', $job['status'])) ?></span></td>
                            <td class="text-end">
                                <?php if (in_array($job['status'], ['open', 'pending_booking'], true)): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger btn-admin-close-job"
                                        data-bs-toggle="modal"
                                        data-bs-target="#adminCloseJobModal"
                                        data-job-id="<?= (int) $job['id'] ?>"
                                        data-job-title="<?= esc($job['title']) ?>"
                                    >
                                        Close
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="adminCloseJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5">Close Job Request</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Close job request <strong id="admin-close-job-title"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="admin-close-job-form" action="" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">Yes, Close Job</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var base = '<?= site_url('admin/jobs') ?>';
    $('.btn-admin-close-job').on('click', function () {
        $('#admin-close-job-title').text($(this).data('job-title'));
        $('#admin-close-job-form').attr('action', base + '/' + $(this).data('job-id') + '/close');
    });
});
</script>
<?= $this->endSection() ?>
