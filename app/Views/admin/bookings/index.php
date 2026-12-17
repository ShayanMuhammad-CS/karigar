<?= $this->extend('layouts/admin') ?>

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
<div class="mb-4">
    <h1 class="h3 mb-1">Bookings</h1>
    <p class="text-muted mb-0">Monitor platform bookings and intervene if an active booking must be cancelled.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= site_url('admin/bookings') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="status" class="form-label small">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['pending', 'accepted', 'in_progress', 'completed', 'declined', 'cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= esc(ucfirst(str_replace('_', ' ', $st))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-9">
                <label for="q" class="form-label small">Search</label>
                <div class="input-group">
                    <input type="text" name="q" id="q" class="form-control" value="<?= esc($search) ?>" placeholder="Job title, customer, or provider...">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= site_url('admin/bookings') ?>" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Provider</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No bookings matched your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <?php $badgeClass = $bookingBadges[$b['status']] ?? 'bg-secondary'; ?>
                        <tr>
                            <td>#<?= (int) $b['id'] ?></td>
                            <td>
                                <div class="fw-semibold small"><?= esc($b['job_title']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= esc($b['service_name']) ?> &middot; <?= esc($b['area']) ?>, <?= esc($b['city']) ?></div>
                            </td>
                            <td class="small"><?= esc($b['customer_name']) ?></td>
                            <td class="small"><?= esc($b['provider_name']) ?></td>
                            <td class="small fw-semibold">PKR <?= number_format((float) $b['price'], 2) ?></td>
                            <td><span class="badge <?= $badgeClass ?> text-uppercase"><?= esc(str_replace('_', ' ', $b['status'])) ?></span></td>
                            <td class="text-end">
                                <?php if (in_array($b['status'], ['pending', 'accepted', 'in_progress'], true)): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger btn-admin-cancel-booking"
                                        data-bs-toggle="modal"
                                        data-bs-target="#adminCancelBookingModal"
                                        data-booking-id="<?= (int) $b['id'] ?>"
                                    >
                                        Cancel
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

<div class="modal fade" id="adminCancelBookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="admin-cancel-booking-form" action="" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Cancel Booking <span id="admin-cancel-booking-label"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="admin_cancel_reason" class="form-label">Administrative Cancellation Reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="admin_cancel_reason" name="cancellation_reason" rows="3" minlength="5" required></textarea>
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

<?= $this->section('scripts') ?>
<script>
$(function () {
    var base = '<?= site_url('admin/bookings') ?>';
    $('.btn-admin-cancel-booking').on('click', function () {
        var id = $(this).data('booking-id');
        $('#admin-cancel-booking-label').text('#' + id);
        $('#admin-cancel-booking-form').attr('action', base + '/' + id + '/cancel');
    });
});
</script>
<?= $this->endSection() ?>
