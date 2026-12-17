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

<div class="card border-0 shadow-sm">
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
