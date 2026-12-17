<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$actionUrl       = $isEdit ? site_url('customer/jobs/' . (int) $job['id'] . '/update') : site_url('customer/jobs');
$selectedService = (int) old('service_id', (string) ($job['service_id'] ?? 0));
$selectedCat     = (int) old('category_id', (string) ($job['category_id'] ?? 0));
$existingCount   = count($photos);
?>
<div class="mb-3">
    <a href="<?= site_url('customer/jobs') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to My Job Requests
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h1 class="h3 mb-1"><?= $isEdit ? 'Edit Job Request' : 'Post a Job Request' ?></h1>
        <p class="text-muted small mb-4">Open requests remain active for 7 days and are shared with matching providers in your service area.</p>

        <form action="<?= $actionUrl ?>" method="post" enctype="multipart/form-data" id="job-request-form">
            <?= csrf_field() ?>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="job-category" class="form-label">Category</label>
                    <select id="job-category" name="category_id" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $selectedCat === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="service_id" class="form-label">Service Required <span class="text-danger">*</span></label>
                    <select id="service_id" name="service_id" class="form-select" required>
                        <option value="">Select a service...</option>
                        <?php foreach ($services as $srv): ?>
                            <option
                                value="<?= (int) $srv['id'] ?>"
                                data-category-id="<?= (int) $srv['category_id'] ?>"
                                <?= $selectedService === (int) $srv['id'] ? 'selected' : '' ?>
                            >
                                <?= esc($srv['name']) ?> (<?= esc($srv['category_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label for="title" class="form-label">Job Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="title" name="title" value="<?= esc(old('title', $job['title'] ?? '')) ?>" placeholder="e.g., Kitchen sink P-trap leaking under cabinet" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Detailed Description <span class="text-danger">*</span></label>
                <textarea class="form-control" id="description" name="description" rows="4" placeholder="Describe the issue, measurements, or specific requirements..." required><?= esc(old('description', $job['description'] ?? '')) ?></textarea>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="city" name="city" value="<?= esc(old('city', $job['city'] ?? '')) ?>" placeholder="e.g., Islamabad" required>
                </div>
                <div class="col-md-4">
                    <label for="area" class="form-label">Area / Sector <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="area" name="area" value="<?= esc(old('area', $job['area'] ?? '')) ?>" placeholder="e.g., F-7" required>
                </div>
                <div class="col-md-4">
                    <label for="service_method" class="form-label">Service Method <span class="text-danger">*</span></label>
                    <?php $method = old('service_method', $job['service_method'] ?? 'on_site'); ?>
                    <select id="service_method" name="service_method" class="form-select" required>
                        <option value="on_site" <?= $method === 'on_site' ? 'selected' : '' ?>>On-site visit</option>
                        <option value="pickup" <?= $method === 'pickup' ? 'selected' : '' ?>>Pickup &amp; return</option>
                        <option value="remote" <?= $method === 'remote' ? 'selected' : '' ?>>Remote consultation</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label for="address" class="form-label">Street Address <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="address" name="address" value="<?= esc(old('address', $job['address'] ?? '')) ?>" placeholder="House/Flat, Street, Sector" required>
                </div>
                <div class="col-md-4">
                    <label for="preferred_date" class="form-label">Preferred Date (optional)</label>
                    <input type="date" class="form-control" id="preferred_date" name="preferred_date" value="<?= esc(old('preferred_date', $job['preferred_date'] ?? '')) ?>">
                </div>
            </div>

            <?php if ($isEdit && $photos !== []): ?>
                <div class="mb-4">
                    <label class="form-label">Existing Photos (check to remove)</label>
                    <div class="row g-2">
                        <?php foreach ($photos as $photo): ?>
                            <div class="col-6 col-md-3">
                                <div class="border rounded p-2 bg-light text-center">
                                    <img src="<?= base_url($photo['image_path']) ?>" alt="Job photo" class="preview-thumb rounded mb-2">
                                    <div class="form-check d-inline-block">
                                        <input class="form-check-input remove-photo-cb" type="checkbox" name="remove_photos[]" value="<?= (int) $photo['id'] ?>" id="rm-<?= (int) $photo['id'] ?>">
                                        <label class="form-check-label small text-danger" for="rm-<?= (int) $photo['id'] ?>">Remove</label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="mb-4">
                <label for="photos" class="form-label">
                    Upload Photos (maximum 3 total, JPG/PNG/WebP, max 2 MB each)
                </label>
                <input type="file" class="form-control" id="photos" name="photos[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                <div class="form-text" id="photo-limit-help"></div>
                <div class="row g-2 mt-2" id="new-photos-preview"></div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= site_url('customer/jobs') ?>" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-circle me-1"></i><?= $isEdit ? 'Save Changes' : 'Post Job Request' ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var existingCount = <?= (int) $existingCount ?>;
    var maxPhotos = 3;

    // Filter service dropdown by category
    function filterServices() {
        var catId = $('#job-category').val();
        $('#service_id option').each(function () {
            var $opt = $(this);
            var optCat = $opt.data('category-id');
            if (!optCat || !catId || String(optCat) === String(catId)) {
                $opt.prop('disabled', false).show();
            } else {
                if ($opt.is(':selected')) {
                    $('#service_id').val('');
                }
                $opt.prop('disabled', true).hide();
            }
        });
    }

    function remainingSlots() {
        var removed = $('.remove-photo-cb:checked').length;
        return Math.max(0, maxPhotos - (existingCount - removed));
    }

    function updatePhotoPreviews() {
        var input = document.getElementById('photos');
        var files = input ? input.files : [];
        var slots = remainingSlots();
        var $preview = $('#new-photos-preview').empty();

        if (files.length > slots) {
            $('#photo-limit-help')
                .text('Too many photos selected (' + files.length + '). You can only add ' + slots + ' more.')
                .addClass('text-danger fw-semibold');
        } else {
            $('#photo-limit-help')
                .text('You can attach up to ' + slots + ' more photo(s).')
                .removeClass('text-danger fw-semibold');
        }

        Array.prototype.slice.call(files, 0, maxPhotos).forEach(function (file) {
            if (!file.type.match('image.*')) {
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                var $col = $('<div class="col-6 col-md-3"></div>');
                var $card = $('<div class="border rounded p-1 bg-light text-center"></div>');
                $card.append($('<img class="preview-thumb rounded" alt="Preview">').attr('src', e.target.result));
                $card.append($('<div class="small text-muted text-truncate mt-1"></div>').text(file.name));
                $col.append($card);
                $preview.append($col);
            };
            reader.readAsDataURL(file);
        });
    }

    $('#job-category').on('change', filterServices);
    $('#photos').on('change', updatePhotoPreviews);
    $('.remove-photo-cb').on('change', updatePhotoPreviews);

    filterServices();
    updatePhotoPreviews();
});
</script>
<?= $this->endSection() ?>
