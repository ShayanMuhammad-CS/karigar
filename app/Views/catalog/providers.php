<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php use App\Libraries\ContactLinks; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Find Service Providers</h1>
        <p class="text-muted mb-0">Discover local professionals by name, skill, tag, category, location, rating, price, and availability.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('search') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-search me-1"></i>Unified Search</a>
        <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary btn-sm">Browse Services</a>
    </div>
</div>

<div class="card shadow-sm border mb-3">
    <div class="card-body">
        <form action="<?= site_url('providers') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="filter-q" class="form-label small fw-semibold">Keyword / Skill / Tag</label>
                <div class="karigar-suggest-wrap">
                    <input type="text" name="q" id="filter-q" data-karigar-suggest autocomplete="off" class="form-control" placeholder="Name, skill, tag, bio..." value="<?= esc($filters['q']) ?>">
                </div>
            </div>

            <div class="col-md-3">
                <label for="filter-category" class="form-label small fw-semibold">Category</label>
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
                <label for="filter-service" class="form-label small fw-semibold">Service</label>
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

            <div class="col-md-3">
                <label for="filter-city" class="form-label small fw-semibold">City</label>
                <input type="text" name="city" id="filter-city" list="city-options" class="form-control" placeholder="e.g. Islamabad" value="<?= esc($filters['city']) ?>">
                <datalist id="city-options">
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= esc($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="col-md-2">
                <label for="filter-area" class="form-label small fw-semibold">Area</label>
                <input type="text" name="area" id="filter-area" class="form-control" placeholder="e.g. F-7" value="<?= esc($filters['area']) ?>">
            </div>

            <div class="col-md-2">
                <label for="filter-rating" class="form-label small fw-semibold">Min Rating</label>
                <select name="min_rating" id="filter-rating" class="form-select">
                    <option value="">Any</option>
                    <option value="4" <?= (float) ($filters['min_rating'] ?? 0) === 4.0 ? 'selected' : '' ?>>4.0+ ★</option>
                    <option value="3" <?= (float) ($filters['min_rating'] ?? 0) === 3.0 ? 'selected' : '' ?>>3.0+ ★</option>
                    <option value="2" <?= (float) ($filters['min_rating'] ?? 0) === 2.0 ? 'selected' : '' ?>>2.0+ ★</option>
                </select>
            </div>

            <div class="col-md-2">
                <label for="filter-min-price" class="form-label small fw-semibold">Min Price (PKR)</label>
                <input type="number" name="min_price" id="filter-min-price" min="0" class="form-control" placeholder="0" value="<?= esc($filters['min_price'] ?? '') ?>">
            </div>

            <div class="col-md-2">
                <label for="filter-max-price" class="form-label small fw-semibold">Max Price (PKR)</label>
                <input type="number" name="max_price" id="filter-max-price" min="0" class="form-control" placeholder="Any" value="<?= esc($filters['max_price'] ?? '') ?>">
            </div>

            <div class="col-md-2">
                <label for="filter-availability" class="form-label small fw-semibold">Availability</label>
                <select name="availability" id="filter-availability" class="form-select">
                    <option value="">Any</option>
                    <option value="daily" <?= ($filters['availability'] ?? '') === 'daily' ? 'selected' : '' ?>>Daily</option>
                    <option value="weekdays" <?= ($filters['availability'] ?? '') === 'weekdays' ? 'selected' : '' ?>>Weekdays / Mon–Sat</option>
                    <option value="weekends" <?= ($filters['availability'] ?? '') === 'weekends' ? 'selected' : '' ?>>Weekends</option>
                    <option value="emergency" <?= ($filters['availability'] ?? '') === 'emergency' ? 'selected' : '' ?>>Emergency / 24/7</option>
                </select>
            </div>

            <div class="col-md-2">
                <label for="filter-sort" class="form-label small fw-semibold">Sort By</label>
                <select name="sort" id="filter-sort" class="form-select">
                    <option value="relevance" <?= ($filters['sort'] ?? 'relevance') === 'relevance' ? 'selected' : '' ?>>Relevance</option>
                    <option value="rating" <?= ($filters['sort'] ?? '') === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                    <option value="experience" <?= ($filters['sort'] ?? '') === 'experience' ? 'selected' : '' ?>>Experience</option>
                    <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low–High</option>
                    <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High–Low</option>
                </select>
            </div>

            <?php if (! empty($filters['tag'])): ?>
                <input type="hidden" name="tag" value="<?= esc($filters['tag']) ?>">
            <?php endif; ?>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="verified_only" value="1" id="verified-only" <?= $filters['verified_only'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="verified-only">Verified providers only</label>
                    </div>
                    <?php if (! empty($activeTag)): ?>
                        <a href="<?= site_url('providers') ?>" class="tag-chip active tag-chip-sm text-decoration-none">
                            #<?= esc($activeTag['name']) ?> <i class="bi bi-x ms-1"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= site_url('providers') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
                    <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Popular & Related Tags Bar -->
<?php if (! empty($popularTags)): ?>
    <div class="d-flex flex-wrap align-items-center gap-1 mb-4">
        <span class="small text-muted fw-semibold me-1"><i class="bi bi-tags text-primary me-1"></i>Tags:</span>
        <?php foreach ($popularTags as $t): ?>
            <?php $isActive = ($filters['tag'] ?? '') === $t['slug']; ?>
            <a href="<?= site_url('providers?' . http_build_query(array_filter([
                'q'             => $filters['q'] !== '' ? $filters['q'] : null,
                'city'          => $filters['city'] !== '' ? $filters['city'] : null,
                'category_id'   => $filters['category_id'] > 0 ? $filters['category_id'] : null,
                'tag'           => $isActive ? null : $t['slug'],
                'verified_only' => $filters['verified_only'] ? '1' : null,
            ]))) ?>" class="tag-chip tag-chip-sm <?= $isActive ? 'active' : '' ?>">
                #<?= esc($t['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($providers === []): ?>
    <div class="alert alert-info">No service providers matched your search criteria.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($providers as $provider): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border card-hover">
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

                        <?php if (! empty($provider['tags'])): ?>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <?php foreach (array_slice($provider['tags'], 0, 5) as $pt): ?>
                                    <a href="<?= site_url('providers?tag=' . urlencode((string) $pt['slug'])) ?>" class="tag-chip tag-chip-sm">
                                        #<?= esc($pt['name']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="small mb-2">
                            <strong>Areas:</strong> <?= esc($provider['service_areas']) ?>
                        </div>

                        <?php if (! empty($provider['availability'])): ?>
                            <div class="small mb-2">
                                <strong>Availability:</strong> <?= esc($provider['availability']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (! empty($provider['offered_services'])): ?>
                            <div class="small mb-2">
                                <strong>Services:</strong> <?= esc($provider['offered_services']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (($provider['min_price'] ?? null) !== null): ?>
                            <div class="small text-success fw-semibold mb-2">
                                Starting from PKR <?= number_format((float) $provider['min_price'], 0) ?>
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

    <?= view('partials/pagination', ['pagination' => $pagination ?? []]) ?>

    <?php if (! empty($relatedTags)): ?>
        <div class="mt-4 pt-3 border-top">
            <span class="small text-muted fw-semibold me-2"><i class="bi bi-diagram-3 me-1"></i>Related tags:</span>
            <div class="d-inline-flex flex-wrap gap-1 mt-1">
                <?php foreach ($relatedTags as $rt): ?>
                    <a href="<?= site_url('providers?tag=' . urlencode((string) $rt['slug'])) ?>" class="tag-chip tag-chip-sm">
                        #<?= esc($rt['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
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
