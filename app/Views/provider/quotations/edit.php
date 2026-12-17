<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('provider/quotations') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to My Quotations
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h1 class="h4 mb-1">Edit Quotation</h1>
        <p class="text-muted small mb-4">For job request: <strong><?= esc($job['title']) ?></strong></p>

        <form action="<?= site_url('provider/quotations/' . (int) $quotation['id'] . '/update') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="price" class="form-label">Price (PKR) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" value="<?= esc(old('price', (string) $quotation['price'])) ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="estimated_time" class="form-label">Estimated Time <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="estimated_time" name="estimated_time" value="<?= esc(old('estimated_time', $quotation['estimated_time'])) ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="availability" class="form-label">Availability</label>
                    <input type="text" class="form-control" id="availability" name="availability" value="<?= esc(old('availability', $quotation['availability'] ?? '')) ?>">
                </div>
            </div>
            <div class="mb-4">
                <label for="description" class="form-label">Scope &amp; Notes</label>
                <textarea class="form-control" id="description" name="description" rows="4"><?= esc(old('description', $quotation['description'] ?? '')) ?></textarea>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= site_url('provider/quotations') ?>" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Quotation</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
