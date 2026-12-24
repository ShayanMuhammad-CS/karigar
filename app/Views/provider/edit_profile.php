<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-1">Manage Provider Profile &amp; Offerings</h1>
        <p class="text-muted mb-0">Update your experience, service areas, availability, services, starting prices, and skill tags.</p>
    </div>
    <a href="<?= site_url('providers/' . (int) $profile['id']) ?>" class="btn btn-outline-secondary btn-sm">View Public Profile</a>
</div>

<form action="<?= site_url('provider/profile/update') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="tags_submitted" value="1">

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border h-100">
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
                            <button type="button" class="btn btn-outline-secondary btn-sm availability-preset" data-value="24/7 Emergency Service">24/7 Emergency</button>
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
            <div class="card shadow-sm border h-100">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Services Offered &amp; Starting Prices</span>
                    <span class="badge bg-primary" id="selected-services-count"><?= count($selectedServiceIds) ?> selected</span>
                </div>
                <div class="card-body" style="max-height: 470px; overflow-y: auto;">
                    <p class="small text-muted mb-3">Optional: add a starting price in PKR to appear in price-range searches.</p>
                    <?php foreach ($groupedServices as $group): ?>
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="fw-semibold small text-uppercase text-muted mb-2"><?= esc($group['category_name']) ?></div>
                            <?php foreach ($group['services'] as $srv): ?>
                                <?php
                                $sid     = (int) $srv['id'];
                                $checked = in_array($sid, $selectedServiceIds, true);
                                $price   = $servicePrices[$sid] ?? null;
                                ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <div class="form-check mb-0">
                                        <input
                                            class="form-check-input service-checkbox"
                                            type="checkbox"
                                            name="service_ids[]"
                                            value="<?= $sid ?>"
                                            id="srv-<?= $sid ?>"
                                            <?= $checked ? 'checked' : '' ?>
                                        >
                                        <label class="form-check-label small" for="srv-<?= $sid ?>">
                                            <?= esc($srv['name']) ?>
                                        </label>
                                    </div>
                                    <div class="input-group input-group-sm" style="width: 145px;">
                                        <span class="input-group-text">PKR</span>
                                        <input
                                            type="number"
                                            class="form-control service-price-input"
                                            name="starting_prices[<?= $sid ?>]"
                                            min="0"
                                            step="50"
                                            placeholder="Optional"
                                            value="<?= $price !== null ? esc((string) $price) : '' ?>"
                                        >
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Skills & Specialty Tags Selector -->
    <div class="card shadow-sm border mt-4">
        <div class="card-header bg-white fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-tags text-primary me-1"></i>Skills &amp; Specialty Tags</span>
            <div class="d-flex align-items-center gap-2">
                <input type="text" id="tag-filter-input" class="form-control form-control-sm" style="width: 200px;" placeholder="Filter tags...">
                <span class="badge bg-primary" id="selected-tags-count"><?= count($selectedTagIds ?? []) ?> selected</span>
            </div>
        </div>
        <div class="card-body">
            <p class="small text-muted mb-3">Select approved tags that describe your skills and specialties so customers can discover you faster.</p>
            <?php foreach (($groupedTags ?? []) as $groupKey => $group): ?>
                <?php if ($group['tags'] === []) continue; ?>
                <div class="mb-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2"><?= esc($group['label']) ?></div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($group['tags'] as $tag): ?>
                            <?php
                            $tid     = (int) $tag['id'];
                            $checked = in_array($tid, $selectedTagIds ?? [], true);
                            ?>
                            <div class="tag-select-pill" data-tag-name="<?= esc(strtolower((string) $tag['name'])) ?>">
                                <input
                                    type="checkbox"
                                    class="btn-check tag-checkbox"
                                    name="tag_ids[]"
                                    value="<?= $tid ?>"
                                    id="tag-<?= $tid ?>"
                                    autocomplete="off"
                                    <?= $checked ? 'checked' : '' ?>
                                >
                                <label class="btn btn-outline-secondary btn-sm rounded-pill" for="tag-<?= $tid ?>">
                                    #<?= esc($tag['name']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check2-circle me-1"></i>Save Profile, Offerings &amp; Tags
        </button>
    </div>
</form>

<!-- Suggest a New Tag Section -->
<div class="card shadow-sm border mt-4" id="suggest-tag">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-lightbulb text-warning me-1"></i>Suggest a New Tag
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-lg-6">
                <p class="small text-muted mb-3">Can't find a skill or specialty tag that matches your work? Suggest one for administrator review. Approved tags are automatically added to your profile.</p>
                <form action="<?= site_url('provider/tags/suggest') ?>" method="post" class="vstack gap-2">
                    <?= csrf_field() ?>
                    <div class="row g-2">
                        <div class="col-sm-7">
                            <label for="suggest-tag-name" class="form-label small fw-semibold mb-1">Tag Name</label>
                            <input type="text" class="form-control form-control-sm" id="suggest-tag-name" name="tag_name" placeholder="e.g. Smart Home Automation" maxlength="80" required>
                        </div>
                        <div class="col-sm-5">
                            <label for="suggest-tag-type" class="form-label small fw-semibold mb-1">Type</label>
                            <select class="form-select form-select-sm" id="suggest-tag-type" name="tag_type" required>
                                <option value="skill">Skill / Technique</option>
                                <option value="specialty">Specialty / Badge</option>
                                <option value="service">Service Type</option>
                                <option value="general">General</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="suggest-tag-desc" class="form-label small fw-semibold mb-1">Short Description (Optional)</label>
                        <input type="text" class="form-control form-control-sm" id="suggest-tag-desc" name="tag_description" maxlength="255" placeholder="Briefly explain when this tag applies">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-send me-1"></i>Submit Suggestion
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-lg-6">
                <div class="small fw-semibold text-muted mb-2">Your Tag Suggestions</div>
                <?php if (empty($suggestedTags)): ?>
                    <p class="small text-muted mb-0">You haven't suggested any tags yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tag</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($suggestedTags as $st): ?>
                                    <tr>
                                        <td class="small fw-semibold">#<?= esc($st['name']) ?></td>
                                        <td class="small text-muted text-capitalize"><?= esc($st['type']) ?></td>
                                        <td>
                                            <?php $s = (string) $st['status']; ?>
                                            <span class="badge <?= $s === 'approved' ? 'bg-success' : ($s === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?> text-uppercase">
                                                <?= esc($s) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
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
        $('#selected-services-count').text($('.service-checkbox:checked').length + ' selected');
    }

    function updateTagCount() {
        $('#selected-tags-count').text($('.tag-checkbox:checked').length + ' selected');
    }

    $('#service_areas').on('input', renderAreaBadges);
    $('.availability-preset').on('click', function () {
        $('#availability').val($(this).data('value'));
    });
    $('.service-checkbox').on('change', updateSelectedCount);
    $('.tag-checkbox').on('change', updateTagCount);

    $('#tag-filter-input').on('input', function () {
        var q = $.trim($(this).val() || '').toLowerCase();
        $('.tag-select-pill').each(function () {
            var name = String($(this).data('tag-name') || '');
            $(this).toggle(q === '' || name.indexOf(q) !== -1);
        });
    });

    renderAreaBadges();
    updateSelectedCount();
    updateTagCount();
});
</script>
<?= $this->endSection() ?>
