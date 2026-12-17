<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-1">Manage Provider Profile &amp; Offerings</h1>
        <p class="text-muted mb-0">Update your experience, service areas, availability, and services offered.</p>
    </div>
    <a href="<?= site_url('providers/' . (int) $profile['id']) ?>" class="btn btn-outline-secondary btn-sm">View Public Profile</a>
</div>

<form action="<?= site_url('provider/profile/update') ?>" method="post">
    <?= csrf_field() ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold">Profile, Areas &amp; Availability</div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" value="<?= esc(old('city', $profile['city'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="experience" class="form-label">Experience (Years)</label>
                            <input type="number" class="form-control" id="experience" name="experience" min="0" max="60" value="<?= esc(old('experience', (string) ($profile['experience'] ?? 0))) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="service_areas" class="form-label">Service Areas (comma-separated)</label>
                        <input type="text" class="form-control" id="service_areas" name="service_areas" value="<?= esc(old('service_areas', $profile['service_areas'] ?? '')) ?>" placeholder="F-6, F-7, G-9" required>
                        <div id="areas-preview" class="mt-2 d-flex flex-wrap gap-1"></div>
                    </div>

                    <div class="mb-3">
                        <label for="availability" class="form-label">Availability Schedule</label>
                        <input type="text" class="form-control" id="availability" name="availability" value="<?= esc(old('availability', $profile['availability'] ?? '')) ?>" placeholder="Mon-Sat, 9:00 AM - 7:00 PM" required>
                        <div class="mt-2 d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm availability-preset" data-value="Mon-Sat, 9:00 AM - 7:00 PM">Mon-Sat (9-7)</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm availability-preset" data-value="Daily, 8:00 AM - 8:00 PM">Daily (8-8)</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm availability-preset" data-value="Weekends Only, 10:00 AM - 6:00 PM">Weekends</button>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="description" class="form-label">Professional Bio</label>
                        <textarea class="form-control" id="description" name="description" rows="4" placeholder="Describe your expertise, tools, and specialties..."><?= esc(old('description', $profile['description'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Services Offered</span>
                    <span class="badge bg-primary" id="selected-services-count"><?= count($selectedServiceIds) ?> selected</span>
                </div>
                <div class="card-body" style="max-height: 520px; overflow-y: auto;">
                    <?php foreach ($groupedServices as $group): ?>
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="fw-semibold small text-uppercase text-muted mb-2"><?= esc($group['category_name']) ?></div>
                            <?php foreach ($group['services'] as $srv): ?>
                                <?php $checked = in_array((int) $srv['id'], $selectedServiceIds, true); ?>
                                <div class="form-check mb-1">
                                    <input
                                        class="form-check-input service-checkbox"
                                        type="checkbox"
                                        name="service_ids[]"
                                        value="<?= (int) $srv['id'] ?>"
                                        id="srv-<?= (int) $srv['id'] ?>"
                                        <?= $checked ? 'checked' : '' ?>
                                    >
                                    <label class="form-check-label" for="srv-<?= (int) $srv['id'] ?>">
                                        <?= esc($srv['name']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary px-4">Save Profile &amp; Offerings</button>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    function renderAreaBadges() {
        var raw = $('#service_areas').val() || '';
        var $preview = $('#areas-preview').empty();
        raw.split(',').forEach(function (item) {
            var trimmed = $.trim(item);
            if (trimmed.length > 0) {
                $preview.append($('<span class="badge bg-secondary"></span>').text(trimmed));
            }
        });
    }

    function updateSelectedCount() {
        var count = $('.service-checkbox:checked').length;
        $('#selected-services-count').text(count + ' selected');
    }

    $('#service_areas').on('input', renderAreaBadges);
    $('.availability-preset').on('click', function () {
        $('#availability').val($(this).data('value'));
    });
    $('.service-checkbox').on('change', updateSelectedCount);

    renderAreaBadges();
    updateSelectedCount();
});
</script>
<?= $this->endSection() ?>
