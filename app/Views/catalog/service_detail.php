<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\CatalogIcons;
use App\Libraries\ContactLinks;

$catIcon = CatalogIcons::forCategory((string) $service['category_name']);
$srvIcon = CatalogIcons::forService((string) $service['name'], (string) $service['category_name']);
?>

<!-- SEO-Friendly Service Hero -->
<section class="bg-white border rounded-3 shadow-sm p-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <a href="<?= site_url('services?category=' . (int) $service['category_id']) ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none">
                    <i class="bi <?= $catIcon ?> me-1"></i><?= esc($service['category_name']) ?>
                </a>
                <?php if ($priceRange !== null): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        Starting PKR <?= number_format($priceRange['min'], 0) ?><?= $priceRange['max'] > $priceRange['min'] ? ' – ' . number_format($priceRange['max'], 0) : '' ?>
                    </span>
                <?php endif; ?>
                <span class="badge bg-light text-dark border">
                    <?= (int) $providerResult['total'] ?> Provider<?= (int) $providerResult['total'] === 1 ? '' : 's' ?>
                </span>
            </div>
            <h1 class="h2 fw-bold mb-2"><?= esc($service['name']) ?></h1>
            <p class="text-muted mb-3"><?= esc($service['description'] ?: 'Connect with verified professionals offering ' . $service['name'] . ' across Karigar.') ?></p>

            <?php if (! empty($tags)): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($tags as $t): ?>
                        <a href="<?= site_url('search?tag=' . urlencode((string) $t['slug'])) ?>" class="tag-chip tag-chip-sm">
                            #<?= esc($t['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="d-inline-flex align-items-center justify-content-center rounded-4 bg-primary-subtle text-primary mb-3" style="width: 72px; height: 72px;">
                <i class="bi <?= $srvIcon ?> fs-1"></i>
            </div>
            <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                <a href="<?= site_url('customer/jobs/create?service_id=' . (int) $service['id']) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Post a Job Request
                </a>
                <a href="<?= site_url('providers?service_id=' . (int) $service['id']) ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>Filter Providers
                </a>
            </div>
        </div>
    </div>
</section>

<div class="row g-4">
    <div class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Providers Offering <?= esc($service['name']) ?></h2>
            <form method="get" class="d-flex gap-2">
                <select name="city" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Cities</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= esc($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Lowest Price</option>
                    <option value="experience" <?= $sort === 'experience' ? 'selected' : '' ?>>Most Experienced</option>
                </select>
            </form>
        </div>

        <?php if ($providerResult['items'] === []): ?>
            <div class="alert alert-info">
                No providers are currently listed for this service<?= $city !== '' ? ' in ' . esc($city) : '' ?>.
                <a href="<?= site_url('customer/jobs/create') ?>" class="alert-link">Post a job request</a> to invite quotes.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($providerResult['items'] as $provider): ?>
                    <?php
                    $servicePrice = null;
                    foreach ($provider['services_list'] as $ps) {
                        if ((int) $ps['service_id'] === (int) $service['id'] && $ps['starting_price'] !== null) {
                            $servicePrice = (float) $ps['starting_price'];
                            break;
                        }
                    }
                    ?>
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
                                        <span class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?= esc($provider['city']) ?> &middot; <?= (int) $provider['experience'] ?> yrs exp.</span>
                                    </div>
                                    <?php $status = (string) $provider['verification_status']; ?>
                                    <span class="badge <?= $status === 'verified' ? 'bg-success' : 'bg-warning text-dark' ?> text-uppercase">
                                        <?= esc($status) ?>
                                    </span>
                                </div>
                                <p class="small text-muted mb-2"><?= esc($provider['description'] ?? '') ?></p>

                                <?php if ($servicePrice !== null): ?>
                                    <div class="small text-success fw-semibold mb-2">Starting at PKR <?= number_format($servicePrice, 0) ?></div>
                                <?php endif; ?>

                                <?php if (! empty($provider['tags'])): ?>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <?php foreach (array_slice($provider['tags'], 0, 4) as $pt): ?>
                                            <a href="<?= site_url('search?tag=' . urlencode((string) $pt['slug'])) ?>" class="tag-chip tag-chip-sm">#<?= esc($pt['name']) ?></a>
                                        <?php endforeach; ?>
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
                                        <?php $waHref = ContactLinks::whatsappHref($provider['phone'] ?? null, 'Assalam-o-Alaikum, I found your ' . $service['name'] . ' service on Karigar.'); ?>
                                        <?php if ($waHref !== null): ?>
                                            <a href="<?= esc($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success"><i class="bi bi-whatsapp"></i></a>
                                        <?php endif; ?>
                                        <a href="<?= site_url('providers/' . (int) $provider['id']) ?>" class="btn btn-sm btn-primary">View Profile</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?= view('partials/pagination', ['pagination' => $providerResult]) ?>
        <?php endif; ?>
    </div>

    <div class="col-lg-3">
        <?php if (! empty($relatedTags)): ?>
            <div class="card border shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-tags text-primary me-1"></i>Related Tags</div>
                <div class="card-body d-flex flex-wrap gap-1">
                    <?php foreach ($relatedTags as $rt): ?>
                        <a href="<?= site_url('search?tag=' . urlencode((string) $rt['slug'])) ?>" class="tag-chip tag-chip-sm">#<?= esc($rt['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (! empty($relatedServices)): ?>
            <div class="card border shadow-sm">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-grid text-primary me-1"></i>Related Services</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($relatedServices as $rs): ?>
                        <a href="<?= site_url('services/' . ($rs['slug'] ?? '')) ?>" class="list-group-item list-group-item-action small">
                            <?= esc($rs['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
