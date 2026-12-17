<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$complaintBadges = [
    'open'         => 'bg-danger',
    'under_review' => 'bg-warning text-dark',
    'resolved'     => 'bg-success',
    'dismissed'    => 'bg-secondary',
];
$badgeClass = $complaintBadges[$complaint['status']] ?? 'bg-secondary';
?>
<div class="mb-3">
    <a href="<?= site_url('admin/complaints') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Complaints
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="badge bg-light text-dark border mb-1"><?= esc($complaint['category']) ?></span>
                        <h1 class="h4 mb-0">Complaint #<?= (int) $complaint['id'] ?></h1>
                    </div>
                    <span class="badge <?= $badgeClass ?> text-uppercase fs-6"><?= esc(str_replace('_', ' ', $complaint['status'])) ?></span>
                </div>

                <p class="mb-4"><?= nl2br(esc($complaint['description'])) ?></p>

                <div class="row g-3 small mb-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted fw-semibold">Submitted By</div>
                            <div><?= esc($complaint['submitter_name']) ?> (<?= esc($complaint['submitter_role']) ?>)</div>
                            <div class="text-muted"><?= esc($complaint['submitter_email']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted fw-semibold">Booking Context</div>
                            <div><?= esc($complaint['job_title']) ?></div>
                            <div class="text-muted">Customer: <?= esc($complaint['customer_name']) ?> &middot; Provider: <?= esc($complaint['provider_name']) ?></div>
                        </div>
                    </div>
                </div>

                <?php if (! empty($complaint['evidence_image'])): ?>
                    <div>
                        <div class="small fw-semibold mb-2">Evidence Image</div>
                        <img src="<?= base_url($complaint['evidence_image']) ?>" alt="Complaint evidence" class="img-fluid rounded border" style="max-height: 280px;">
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Administrator Resolution</div>
            <div class="card-body p-4">
                <form action="<?= site_url('admin/complaints/' . (int) $complaint['id'] . '/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <?php foreach (['open' => 'Open', 'under_review' => 'Under Review', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $complaint['status'] === $val ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="resolution_notes" class="form-label">Resolution Notes</label>
                        <textarea class="form-control" id="resolution_notes" name="resolution_notes" rows="5" placeholder="Record investigation findings and resolution outcome..."><?= esc(old('resolution_notes', $complaint['resolution_notes'] ?? '')) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Update Complaint</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
