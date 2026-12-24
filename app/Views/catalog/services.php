<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php use App\Libraries\CatalogIcons; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-grid-1x2 text-primary me-2"></i>Service Catalog</h1>
        <p class="text-muted mb-0">Browse categories, tags, and SEO-friendly service pages across Karigar.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('search') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search me-1"></i>Advanced Search</a>
        <a href="<?= site_url('providers') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-people me-1"></i>Browse All Providers</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="card shadow-sm border mb-3">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-funnel me-1 text-primary"></i>Categories
            </div>
            <div class="list-group list-group-flush">
                <a href="<?= site_url('services') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === 0 ? 'active' : '' ?>">
                    <span><i class="bi bi-grid me-2"></i>All Categories</span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php $catIcon = CatalogIcons::forCategory((string) $cat['name']); ?>
                    <a href="<?= site_url('services?category=' . (int) $cat['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === (int) $cat['id'] ? 'active' : '' ?>">
                        <span><i class="bi <?= $catIcon ?> me-2"></i><?= esc($cat['name']) ?></span>
                        <span class="badge rounded-pill <?= $selectedCategory === (int) $cat['id'] ? 'bg-light text-dark' : 'bg-secondary' ?>">
                            <?= (int) $cat['service_count'] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (! empty($popularTags)): ?>
            <div class="card shadow-sm border">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-tags me-1 text-primary"></i>Popular Tags
                </div>
                <div class="card-body d-flex flex-wrap gap-1">
                    <?php foreach ($popularTags as $t): ?>
                        <?php $isActive = ($selectedTag ?? '') === $t['slug']; ?>
                        <a href="<?= site_url('services?' . http_build_query(array_filter([
                            'category' => $selectedCategory > 0 ? $selectedCategory : null,
                            'q'        => $search !== '' ? $search : null,
                            'tag'      => $isActive ? null : $t['slug'],
                        ]))) ?>" class="tag-chip tag-chip-sm <?= $isActive ? 'active' : '' ?>">
                            #<?= esc($t['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-9">
        <form action="<?= site_url('services') ?>" method="get" class="row g-2 mb-3 align-items-center">
            <?php if ($selectedCategory > 0): ?>
                <input type="hidden" name="category" value="<?= $selectedCategory ?>">
            <?php endif; ?>
            <?php if (! empty($selectedTag)): ?>
                <input type="hidden" name="tag" value="<?= esc($selectedTag) ?>">
            <?php endif; ?>
            <div class="col-md-7">
                <div class="karigar-suggest-wrap">
                    <div class="input-group shadow-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" id="service-search" data-karigar-suggest autocomplete="off" class="form-control" placeholder="Search services by name, tag, or keyword..." value="<?= esc($search) ?>">
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <select name="sort" class="form-select shadow-sm" onchange="this.form.submit()">
                    <option value="relevance" <?= ($sort ?? 'relevance') === 'relevance' ? 'selected' : '' ?>>Sort: Relevance</option>
                    <option value="popular" <?= ($sort ?? '') === 'popular' ? 'selected' : '' ?>>Most Providers</option>
                    <option value="price_asc" <?= ($sort ?? '') === 'price_asc' ? 'selected' : '' ?>>Lowest Starting Price</option>
                    <option value="name" <?= ($sort ?? '') === 'name' ? 'selected' : '' ?>>Name (A–Z)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button class="btn btn-primary flex-grow-1" type="submit">Go</button>
                <?php if ($search !== '' || $selectedCategory > 0 || ! empty($selectedTag)): ?>
                    <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (! empty($activeTag)): ?>
            <div class="mb-3 d-flex align-items-center gap-2">
                <span class="small text-muted">Filtered by tag:</span>
                <a href="<?= site_url('services') ?>" class="tag-chip active tag-chip-sm text-decoration-none">
                    #<?= esc($activeTag['name']) ?> <i class="bi bi-x ms-1"></i>
                </a>
            </div>
        <?php endif; ?>

        <?php if ($services === []): ?>
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>No services matched your filter.</div>
        <?php else: ?>
            <div class="row g-3" id="services-grid">
                <?php foreach ($services as $service): ?>
                    <?php
                    $catIcon = CatalogIcons::forCategory((string) $service['category_name']);
                    $srvIcon = CatalogIcons::forService((string) $service['name'], (string) $service['category_name']);
                    $srvDetailUrl = ! empty($service['slug']) ? site_url('services/' . $service['slug']) : site_url('providers?service_id=' . (int) $service['id']);
                    ?>
                    <div class="col-md-6 service-card-item">
                        <div class="card h-100 shadow-sm border card-hover">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="bi <?= $catIcon ?> me-1"></i><?= esc($service['category_name']) ?>
                                    </span>
                                    <span class="rounded-3 bg-light border d-inline-flex align-items-center justify-content-center text-primary" style="width: 38px; height: 38px;">
                                        <i class="bi <?= $srvIcon ?> fs-5"></i>
                                    </span>
                                </div>
                                <h2 class="h5 card-title mb-2">
                                    <a href="<?= esc($srvDetailUrl) ?>" class="text-decoration-none text-dark"><?= esc($service['name']) ?></a>
                                </h2>
                                <p class="card-text text-muted small flex-grow-1 mb-2"><?= esc($service['description'] ?? '') ?></p>

                                <?php if (! empty($service['tags'])): ?>
                                    <div class="d-flex flex-wrap gap-1 mb-3">
                                        <?php foreach (array_slice($service['tags'], 0, 4) as $st): ?>
                                            <a href="<?= site_url('services?tag=' . urlencode((string) $st['slug'])) ?>" class="tag-chip tag-chip-sm">#<?= esc($st['name']) ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top mt-auto">
                                    <div class="small">
                                        <?php if ($service['min_price'] !== null): ?>
                                            <span class="text-success fw-semibold">From PKR <?= number_format((float) $service['min_price'], 0) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted"><?= (int) ($service['provider_count'] ?? 0) ?> provider<?= (int) ($service['provider_count'] ?? 0) === 1 ? '' : 's' ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="<?= esc($srvDetailUrl) ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                        <a href="<?= site_url('providers?service_id=' . (int) $service['id']) ?>" class="btn btn-sm btn-primary">
                                            Find Providers
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?= view('partials/pagination', ['pagination' => $pagination ?? []]) ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
