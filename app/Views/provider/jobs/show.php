<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('provider/jobs') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Matching Job Requests
    </a>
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
            <span class="badge bg-success text-uppercase fs-6">Open</span>
        </div>

        <p class="mb-4"><?= nl2br(esc($job['description'])) ?></p>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-person me-1"></i>Customer</div>
                    <div><?= esc($job['customer_name']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-geo-alt me-1"></i>Location</div>
                    <div><?= esc($job['area']) ?>, <?= esc($job['city']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-calendar-event me-1"></i>Method &amp; Expiry</div>
                    <div class="text-capitalize"><?= esc(str_replace('_', ' ', $job['service_method'])) ?></div>
                    <div class="small text-muted">
                        Preferred: <?= $job['preferred_date'] ? esc($job['preferred_date']) : 'Flexible' ?> |
                        Expires: <?= esc(date('M d, Y', strtotime((string) $job['expires_at']))) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-images me-1"></i>Customer Photos (<?= count($photos) ?>)
    </div>
    <div class="card-body">
        <?php if ($photos === []): ?>
            <p class="text-muted mb-0">No photos attached to this request.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($photos as $photo): ?>
                    <div class="col-6 col-md-4">
                        <img
                            src="<?= base_url($photo['image_path']) ?>"
                            alt="Job photo"
                            class="job-thumb rounded border"
                            data-bs-toggle="modal"
                            data-bs-target="#providerPhotoModal"
                            data-photo-src="<?= base_url($photo['image_path']) ?>"
                        >
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quotation Submission / Status Card -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-file-earmark-text me-1"></i>Your Quotation
    </div>
    <div class="card-body p-4">
        <?php if (is_array($existingQuotation ?? null)): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <span class="badge bg-info text-dark text-uppercase me-2"><?= esc($existingQuotation['status']) ?></span>
                    <strong>PKR <?= number_format((float) $existingQuotation['price'], 2) ?></strong>
                    &middot; <?= esc($existingQuotation['estimated_time']) ?>
                </div>
                <?php if ($existingQuotation['status'] === 'pending' && $job['status'] === 'open'): ?>
                    <a href="<?= site_url('provider/quotations/' . (int) $existingQuotation['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-pencil me-1"></i>Edit Quotation
                    </a>
                <?php endif; ?>
            </div>
            <?php if (! empty($existingQuotation['description'])): ?>
                <p class="text-muted small mb-0"><?= esc($existingQuotation['description']) ?></p>
            <?php endif; ?>
        <?php else: ?>
            <form action="<?= site_url('provider/jobs/' . (int) $job['id'] . '/quote') ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="price" class="form-label">Price (PKR) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" value="<?= esc(old('price')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="estimated_time" class="form-label">Estimated Time <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="estimated_time" name="estimated_time" value="<?= esc(old('estimated_time')) ?>" placeholder="e.g., 2-3 hours" required>
                    </div>
                    <div class="col-md-4">
                        <label for="availability" class="form-label">Availability</label>
                        <input type="text" class="form-control" id="availability" name="availability" value="<?= esc(old('availability')) ?>" placeholder="e.g., Tomorrow 10 AM - 2 PM">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Scope &amp; Notes</label>
                    <textarea class="form-control" id="description" name="description" rows="3" placeholder="Explain what is included in your quotation..."><?= esc(old('description')) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send me-1"></i>Submit Quotation
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="providerPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark border-0">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center pt-0">
                <img id="provider-lightbox-img" src="" alt="Job photo preview" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    $('.job-thumb').on('click', function () {
        $('#provider-lightbox-img').attr('src', $(this).data('photo-src'));
    });
});
</script>
<?= $this->endSection() ?>
