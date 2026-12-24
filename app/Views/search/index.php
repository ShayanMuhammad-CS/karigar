<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\CatalogIcons;
use App\Libraries\ContactLinks;

$buildTabUrl = static function (string $targetTab) use ($filters): string {
    $params = array_filter([
        'type'          => $targetTab,
        'q'             => $filters['q'],
        'tag'           => $filters['tag'],
        'category_id'   => $filters['category_id'] > 0 ? $filters['category_id'] : '',
        'city'          => $filters['city'],
        'area'          => $filters['area'],
        'min_rating'    => $filters['min_rating'] > 0 ? $filters['min_rating'] : '',
        'min_price'     => $filters['min_price'],
        'max_price'     => $filters['max_price'],
        'availability'  => $filters['availability'],
        'verified_only' => $filters['verified_only'] ? '1' : '',
        'sort'          => $filters['sort'] !== 'relevance' ? $filters['sort'] : '',
    ], static fn ($v): bool => $v !== '' && $v !== null);

    return site_url('search') . ($params !== [] ? '?' . http_build_query($params) : '');
};

$buildTagUrl = static function (string $slug) use ($filters, $tab): string {
    $params = array_filter([
        'type'        => $tab !== 'all' ? $tab : '',
        'q'           => $filters['q'],
        'tag'         => $slug,
        'category_id' => $filters['category_id'] > 0 ? $filters['category_id'] : '',
        'city'        => $filters['city'],
    ], static fn ($v): bool => $v !== '' && $v !== null);

    return site_url('search') . '?' . http_build_query($params);
};

$totalCombined = (int) $providerResult['total'] + (int) $serviceResult['total'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-search text-primary me-2"></i>Discover Providers &amp; Services</h1>
        <p class="text-muted mb-0">
            Search by name, skill, tag, category, description, or location.
            <?php if ($filters['q'] !== '' || $activeTag !== null || $filters['city'] !== ''): ?>
                <span class="badge bg-light text-dark border ms-1"><?= $totalCombined ?> result<?= $totalCombined === 1 ? '' : 's' ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('services') ?>" class="btn btn-sm btn-outline-secondary">Catalog</a>
        <a href="<?= site_url('providers') ?>" class="btn btn-sm btn-outline-secondary">All Providers</a>
    </div>
</div>

<!-- Top Smart Search Bar -->
<div class="card border shadow-sm mb-3">
    <div class="card-body py-3">
        <form action="<?= site_url('search') ?>" method="get" class="row g-2 align-items-center">
            <input type="hidden" name="type" value="<?= esc($tab) ?>">
            <?php if ($filters['tag'] !== ''): ?>
                <input type="hidden" name="tag" value="<?= esc($filters['tag']) ?>">
            <?php endif; ?>
            <div class="col-md-6">
                <div class="karigar-suggest-wrap">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control" data-karigar-suggest autocomplete="off"
                               placeholder="Try 'electrician', 'UPS', 'leak detection', 'Mardan'..." value="<?= esc($filters['q']) ?>">
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <input type="text" name="city" list="search-city-list" class="form-control" placeholder="City (e.g. Islamabad)" value="<?= esc($filters['city']) ?>">
                <datalist id="search-city-list">
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= esc($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                <a href="<?= site_url('search') ?>" class="btn btn-outline-secondary" title="Reset filters">Reset</a>
            </div>
        </form>

        <!-- Active Filter Chips -->
        <?php if ($activeTag !== null || $filters['q'] !== '' || $filters['city'] !== ''): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2 pt-2 border-top">
                <span class="small text-muted">Active:</span>
                <?php if ($filters['q'] !== ''): ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        Keyword: <?= esc($filters['q']) ?>
                    </span>
                <?php endif; ?>
                <?php if ($activeTag !== null): ?>
                    <a href="<?= esc($buildTagUrl('')) ?>" class="tag-chip active tag-chip-sm text-decoration-none">
                        #<?= esc($activeTag['name']) ?> <i class="bi bi-x ms-1"></i>
                    </a>
                <?php endif; ?>
                <?php if ($filters['city'] !== ''): ?>
                    <span class="badge bg-light text-dark border"><i class="bi bi-geo-alt me-1"></i><?= esc($filters['city']) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Popular Tags Strip -->
<?php if (! empty($popularTags)): ?>
    <div class="d-flex flex-wrap align-items-center gap-1 mb-4">
        <span class="small text-muted fw-semibold me-1"><i class="bi bi-tags me-1 text-primary"></i>Popular Tags:</span>
        <?php foreach ($popularTags as $t): ?>
            <?php $isActive = $filters['tag'] === $t['slug']; ?>
            <a href="<?= esc($buildTagUrl($isActive ? '' : (string) $t['slug'])) ?>"
               class="tag-chip tag-chip-sm <?= $isActive ? 'active' : '' ?>">
                #<?= esc($t['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Filter Sidebar -->
    <div class="col-lg-3">
        <div class="card border shadow-sm search-filter-card">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-sliders me-1 text-primary"></i>Filters</span>
                <a href="<?= site_url('search') ?>" class="small text-decoration-none">Clear all</a>
            </div>
            <div class="card-body">
                <form action="<?= site_url('search') ?>" method="get" class="vstack gap-3">
                    <input type="hidden" name="type" value="<?= esc($tab) ?>">
                    <?php if ($filters['q'] !== ''): ?>
                        <input type="hidden" name="q" value="<?= esc($filters['q']) ?>">
                    <?php endif; ?>
                    <?php if ($filters['tag'] !== ''): ?>
                        <input type="hidden" name="tag" value="<?= esc($filters['tag']) ?>">
                    <?php endif; ?>

                    <div>
                        <label for="s-category" class="form-label small fw-semibold mb-1">Category</label>
                        <select name="category_id" id="s-category" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) $filters['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= esc($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="s-city" class="form-label small fw-semibold mb-1">City</label>
                        <input type="text" name="city" id="s-city" list="search-city-list" class="form-control form-control-sm" value="<?= esc($filters['city']) ?>" placeholder="e.g. Mardan">
                    </div>

                    <div>
                        <label for="s-area" class="form-label small fw-semibold mb-1">Area / Sector</label>
                        <input type="text" name="area" id="s-area" class="form-control form-control-sm" value="<?= esc($filters['area']) ?>" placeholder="e.g. F-7, Cantt">
                    </div>

                    <div>
                        <label for="s-rating" class="form-label small fw-semibold mb-1">Minimum Rating</label>
                        <select name="min_rating" id="s-rating" class="form-select form-select-sm">
                            <option value="">Any Rating</option>
                            <option value="4" <?= (float) $filters['min_rating'] === 4.0 ? 'selected' : '' ?>>4.0+ Stars</option>
                            <option value="3" <?= (float) $filters['min_rating'] === 3.0 ? 'selected' : '' ?>>3.0+ Stars</option>
                            <option value="2" <?= (float) $filters['min_rating'] === 2.0 ? 'selected' : '' ?>>2.0+ Stars</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label small fw-semibold mb-1">Price Range (PKR)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" name="min_price" min="0" class="form-control form-control-sm" placeholder="Min" value="<?= esc($filters['min_price']) ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" min="0" class="form-control form-control-sm" placeholder="Max" value="<?= esc($filters['max_price']) ?>">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="s-availability" class="form-label small fw-semibold mb-1">Availability</label>
                        <select name="availability" id="s-availability" class="form-select form-select-sm">
                            <option value="">Any Schedule</option>
                            <option value="daily" <?= $filters['availability'] === 'daily' ? 'selected' : '' ?>>Daily</option>
                            <option value="weekdays" <?= $filters['availability'] === 'weekdays' ? 'selected' : '' ?>>Weekdays / Mon–Sat</option>
                            <option value="weekends" <?= $filters['availability'] === 'weekends' ? 'selected' : '' ?>>Weekends</option>
                            <option value="emergency" <?= $filters['availability'] === 'emergency' ? 'selected' : '' ?>>Emergency / 24/7</option>
                        </select>
                    </div>

                    <div>
                        <label for="s-sort" class="form-label small fw-semibold mb-1">Sort By</label>
                        <select name="sort" id="s-sort" class="form-select form-select-sm">
                            <option value="relevance" <?= $filters['sort'] === 'relevance' ? 'selected' : '' ?>>Most Relevant</option>
                            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                            <option value="experience" <?= $filters['sort'] === 'experience' ? 'selected' : '' ?>>Most Experienced</option>
                            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
                        </select>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="verified_only" value="1" id="s-verified" <?= $filters['verified_only'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="s-verified">Verified providers only</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filters</button>
                </form>

                <?php if (! empty($relatedTags)): ?>
                    <hr>
                    <div class="small fw-semibold text-muted mb-2">Related Tags</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($relatedTags as $rt): ?>
                            <a href="<?= esc($buildTagUrl((string) $rt['slug'])) ?>" class="tag-chip tag-chip-sm">
                                #<?= esc($rt['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Results Column -->
    <div class="col-lg-9">
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'all' ? 'active fw-semibold' : '' ?>" href="<?= esc($buildTabUrl('all')) ?>">
                    All <span class="badge bg-light text-dark border ms-1"><?= $totalCombined ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'providers' ? 'active fw-semibold' : '' ?>" href="<?= esc($buildTabUrl('providers')) ?>">
                    Providers <span class="badge bg-light text-dark border ms-1"><?= (int) $providerResult['total'] ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'services' ? 'active fw-semibold' : '' ?>" href="<?= esc($buildTabUrl('services')) ?>">
                    Services <span class="badge bg-light text-dark border ms-1"><?= (int) $serviceResult['total'] ?></span>
                </a>
            </li>
        </ul>

        <?php if ($totalCombined === 0): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-search fs-1 text-muted d-block mb-2"></i>
                    <h2 class="h5">No matching providers or services found</h2>
                    <p class="text-muted small mb-3">Try broadening your keyword, removing a tag filter, or adjusting the price/rating range.</p>
                    <a href="<?= site_url('search') ?>" class="btn btn-outline-primary btn-sm">Reset All Filters</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Providers Section -->
        <?php if ($tab !== 'services' && $providerResult['items'] !== []): ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0"><i class="bi bi-people text-primary me-1"></i>Service Providers (<?= (int) $providerResult['total'] ?>)</h2>
                <?php if ($tab === 'all' && $providerResult['total'] > count($providerResult['items'])): ?>
                    <a href="<?= esc($buildTabUrl('providers')) ?>" class="small text-decoration-none">View all providers &rarr;</a>
                <?php endif; ?>
            </div>
            <div class="row g-3 mb-4">
                <?php foreach ($providerResult['items'] as $provider): ?>
                    <div class="col-md-6">
                        <div class="card h-100 border shadow-sm card-hover">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h3 class="h6 mb-0">
                                            <a href="<?= site_url('providers/' . (int) $provider['id']) ?>" class="text-decoration-none text-dark">
                                                <?= esc($provider['name']) ?>
                                            </a>
                                        </h3>
                                        <div class="text-muted small">
                                            <i class="bi bi-geo-alt me-1"></i><?= esc($provider['city']) ?> &middot; <?= (int) $provider['experience'] ?> yrs exp.
                                        </div>
                                    </div>
                                    <?php $status = (string) $provider['verification_status']; ?>
                                    <span class="badge <?= $status === 'verified' ? 'bg-success' : ($status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?> text-uppercase">
                                        <?= esc($status) ?>
                                    </span>
                                </div>

                                <p class="small text-muted mb-2"><?= esc($provider['description'] ?? 'No bio provided yet.') ?></p>

                                <?php if (! empty($provider['tags'])): ?>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <?php foreach (array_slice($provider['tags'], 0, 5) as $pt): ?>
                                            <a href="<?= esc($buildTagUrl((string) $pt['slug'])) ?>" class="tag-chip tag-chip-sm">#<?= esc($pt['name']) ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($provider['min_price'] !== null): ?>
                                    <div class="small text-success fw-semibold mb-2">
                                        From PKR <?= number_format((float) $provider['min_price'], 0) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="small text-muted">
                                        <?php if ((int) $provider['review_count'] > 0): ?>
                                            <i class="bi bi-star-fill text-warning me-1"></i><strong><?= esc($provider['avg_rating']) ?></strong> (<?= (int) $provider['review_count'] ?>)
                                        <?php else: ?>
                                            No reviews yet
                                        <?php endif; ?>
                                    </span>
                                    <div class="d-flex gap-1">
                                        <?php
                                        $waHref = ContactLinks::whatsappHref($provider['phone'] ?? null, 'Assalam-o-Alaikum, I found your profile on Karigar.');
                                        ?>
                                        <?php if ($waHref !== null): ?>
                                            <a href="<?= esc($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                                        <?php endif; ?>
                                        <a href="<?= site_url('providers/' . (int) $provider['id']) ?>" class="btn btn-sm btn-primary">View Profile</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($tab === 'providers'): ?>
                <?= view('partials/pagination', ['pagination' => $providerResult]) ?>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Services Section -->
        <?php if ($tab !== 'providers' && $serviceResult['items'] !== []): ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0"><i class="bi bi-grid text-primary me-1"></i>Services (<?= (int) $serviceResult['total'] ?>)</h2>
                <?php if ($tab === 'all' && $serviceResult['total'] > count($serviceResult['items'])): ?>
                    <a href="<?= esc($buildTabUrl('services')) ?>" class="small text-decoration-none">View all services &rarr;</a>
                <?php endif; ?>
            </div>
            <div class="row g-3">
                <?php foreach ($serviceResult['items'] as $srv): ?>
                    <?php
                    $catIcon = CatalogIcons::forCategory((string) $srv['category_name']);
                    $srvUrl  = ! empty($srv['slug']) ? site_url('services/' . $srv['slug']) : site_url('providers?service_id=' . (int) $srv['id']);
                    ?>
                    <div class="col-md-6">
                        <div class="card h-100 border shadow-sm card-hover">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="bi <?= $catIcon ?> me-1"></i><?= esc($srv['category_name']) ?>
                                    </span>
                                    <span class="small text-muted"><?= (int) $srv['provider_count'] ?> provider<?= (int) $srv['provider_count'] === 1 ? '' : 's' ?></span>
                                </div>
                                <h3 class="h6 mb-1">
                                    <a href="<?= esc($srvUrl) ?>" class="text-decoration-none text-dark"><?= esc($srv['name']) ?></a>
                                </h3>
                                <p class="small text-muted mb-2 flex-grow-1"><?= esc($srv['description'] ?? '') ?></p>

                                <?php if (! empty($srv['tags'])): ?>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <?php foreach (array_slice($srv['tags'], 0, 4) as $st): ?>
                                            <a href="<?= esc($buildTagUrl((string) $st['slug'])) ?>" class="tag-chip tag-chip-sm">#<?= esc($st['name']) ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">
                                    <span class="small text-success fw-semibold">
                                        <?= $srv['min_price'] !== null ? 'From PKR ' . number_format((float) $srv['min_price'], 0) : 'Get custom quote' ?>
                                    </span>
                                    <a href="<?= esc($srvUrl) ?>" class="btn btn-sm btn-outline-primary">View Service</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($tab === 'services'): ?>
                <?= view('partials/pagination', ['pagination' => $serviceResult]) ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
