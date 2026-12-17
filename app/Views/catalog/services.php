<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Service Catalog</h1>
        <p class="text-muted mb-0">Browse categories and services available across Karigar.</p>
    </div>
    <a href="<?= site_url('providers') ?>" class="btn btn-outline-primary">Browse All Providers</a>
</div>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-semibold">Categories</div>
            <div class="list-group list-group-flush">
                <a href="<?= site_url('services') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === 0 ? 'active' : '' ?>">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= site_url('services?category=' . (int) $cat['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === (int) $cat['id'] ? 'active' : '' ?>">
                        <span><?= esc($cat['name']) ?></span>
                        <span class="badge rounded-pill <?= $selectedCategory === (int) $cat['id'] ? 'bg-light text-dark' : 'bg-secondary' ?>">
                            <?= (int) $cat['service_count'] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <form action="<?= site_url('services') ?>" method="get" class="mb-3">
            <?php if ($selectedCategory > 0): ?>
                <input type="hidden" name="category" value="<?= $selectedCategory ?>">
            <?php endif; ?>
            <div class="input-group">
                <input type="text" name="q" id="service-search" class="form-control" placeholder="Search services by name or keyword..." value="<?= esc($search) ?>">
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($search !== '' || $selectedCategory > 0): ?>
                    <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($services === []): ?>
            <div class="alert alert-info">No services matched your filter.</div>
        <?php else: ?>
            <div class="row g-3" id="services-grid">
                <?php foreach ($services as $service): ?>
                    <div class="col-md-6 service-card-item">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <div class="mb-2">
                                    <span class="badge bg-light text-primary border"><?= esc($service['category_name']) ?></span>
                                </div>
                                <h2 class="h5 card-title"><?= esc($service['name']) ?></h2>
                                <p class="card-text text-muted small flex-grow-1"><?= esc($service['description'] ?? '') ?></p>
                                <a href="<?= site_url('providers?service_id=' . (int) $service['id']) ?>" class="btn btn-sm btn-outline-primary align-self-start">
                                    Find Providers
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
