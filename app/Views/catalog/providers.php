<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php use App\Libraries\ContactLinks; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Find Service Providers</h1>
        <p class="text-muted mb-0">Discover local professionals by service, city, and service area.</p>
    </div>
    <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary">Browse Services</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="<?= site_url('providers') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="filter-category" class="form-label small">Category</label>
                <select name="category_id" id="filter-category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $filters['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= esc($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="filter-service" class="form-label small">Service</label>
                <select name="service_id" id="filter-service" class="form-select">
                    <option value="">All Services</option>
                    <?php foreach ($services as $srv): ?>
                        <option
                            value="<?= (int) $srv['id'] ?>"
                            data-category-id="<?= (int) $srv['category_id'] ?>"
                            <?= (int) $filters['service_id'] === (int) $srv['id'] ? 'selected' : '' ?>
                        >
                            <?= esc($srv['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="filter-city" class="form-label small">City</label>
                <input type="text" name="city" id="filter-city" list="city-options" class="form-control" placeholder="e.g. Islamabad" value="<?= esc($filters['city']) ?>">
                <datalist id="city-options">
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= esc($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="col-md-2">
                <label for="filter-area" class="form-label small">Area</label>
                <input type="text" name="area" id="filter-area" class="form-control" placeholder="e.g. F-7" value="<?= esc($filters['area']) ?>">
            </div>

            <div class="col-md-2">
                <label for="filter-q" class="form-label small">Keyword</label>
                <input type="text" name="q" id="filter-q" class="form-control" placeholder="Name or bio" value="<?= esc($filters['q']) ?>">
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="verified_only" value="1" id="verified-only" <?= $filters['verified_only'] ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="verified-only">Verified providers only</label>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= site_url('providers') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
                    <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($providers === []): ?>
    <div class="alert alert-info">No service providers matched your search criteria.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($providers as $provider): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h2 class="h5 mb-0"><?= esc($provider['name']) ?></h2>
                                <span class="text-muted small"><?= esc($provider['city']) ?> &middot; <?= (int) $provider['experience'] ?> yrs exp.</span>
                            </div>
                            <?php $status = (string) $provider['verification_status']; ?>
                            <span class="badge <?= $status === 'verified' ? 'bg-success' : ($status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?> text-uppercase">
                                <?= esc($status) ?>
                            </span>
                        </div>

                        <p class="small text-muted mb-2">
                            <?= esc($provider['description'] ?? 'No bio provided yet.') ?>
                        </p>

                        <div class="small mb-2">
                            <strong>Areas:</strong> <?= esc($provider['service_areas']) ?>
                        </div>

                        <?php if (! empty($provider['availability'])): ?>
                            <div class="small mb-2">
                                <strong>Availability:</strong> <?= esc($provider['availability']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (! empty($provider['offered_services'])): ?>
                            <div class="small mb-3">
                                <strong>Services:</strong> <?= esc($provider['offered_services']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                            <span class="small text-muted">
                                <?php if ((int) $provider['review_count'] > 0): ?>
                                    <i class="bi bi-star-fill text-warning me-1"></i><strong><?= esc($provider['avg_rating']) ?>/5</strong> (<?= (int) $provider['review_count'] ?>)
                                <?php else: ?>
                                    No reviews yet
                                <?php endif; ?>
                            </span>
                            <div class="d-flex align-items-center gap-1">
                                <?php
                                $waHref  = ContactLinks::whatsappHref($provider['phone'] ?? null, 'Assalam-o-Alaikum, I found your profile on Karigar.');
                                $telHref = ContactLinks::telHref($provider['phone'] ?? null);
                                ?>
                                <?php if ($waHref !== null): ?>
                                    <a href="<?= esc($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" title="WhatsApp <?= esc($provider['phone']) ?>">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($telHref !== null): ?>
                                    <a href="<?= esc($telHref) ?>" class="btn btn-sm btn-outline-secondary" title="Call <?= esc($provider['phone']) ?>">
                                        <i class="bi bi-telephone"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= site_url('providers/' . (int) $provider['id']) ?>" class="btn btn-sm btn-primary">View Profile</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var $categorySelect = $('#filter-category');
    var $serviceSelect  = $('#filter-service');

    function filterServiceOptions() {
        var catId = $categorySelect.val();
        $serviceSelect.find('option').each(function () {
            var $opt = $(this);
            var optCat = $opt.data('category-id');
            if (!optCat || !catId || String(optCat) === String(catId)) {
                $opt.prop('disabled', false).show();
            } else {
                if ($opt.is(':selected')) {
                    $serviceSelect.val('');
                }
                $opt.prop('disabled', true).hide();
            }
        });
    }

    $categorySelect.on('change', filterServiceOptions);
    filterServiceOptions();
});
</script>
<?= $this->endSection() ?>
