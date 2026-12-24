<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="bg-white rounded-3 shadow-sm p-4 p-md-5 mb-4 border">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-2">
                Trusted Local Services Platform
            </span>
            <h1 class="display-6 fw-bold mb-3">Find trusted local services &amp; skilled professionals for every job.</h1>
            <p class="text-muted mb-4">
                Browse verified local service providers by skill, tag, city, and area—or post a job request in minutes to compare transparent quotations and book with confidence.
            </p>
            <form action="<?= site_url('search') ?>" method="get" class="row g-2 mb-3">
                <div class="col-sm-6">
                    <div class="karigar-suggest-wrap">
                        <input type="text" name="q" class="form-control" data-karigar-suggest autocomplete="off" placeholder="Search service, skill, tag, or provider...">
                    </div>
                </div>
                <div class="col-sm-4">
                    <input type="text" name="city" class="form-control" placeholder="City (e.g. Mardan)">
                </div>
                <div class="col-sm-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1 d-sm-none"></i>Search</button>
                </div>
            </form>
            <?php if (! empty($popularTags)): ?>
                <div class="mb-3 d-flex flex-wrap align-items-center gap-1">
                    <span class="small text-muted me-1"><i class="bi bi-fire text-warning me-1"></i>Popular:</span>
                    <?php foreach (array_slice($popularTags, 0, 7) as $tag): ?>
                        <a href="<?= site_url('search?tag=' . urlencode((string) $tag['slug'])) ?>" class="tag-chip tag-chip-sm">
                            #<?= esc($tag['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="d-flex flex-wrap gap-2">
                <?php if (session()->get('isLoggedIn') && session()->get('user_role') === 'customer'): ?>
                    <a href="<?= site_url('customer/jobs/create') ?>" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Post a Job Request
                    </a>
                <?php elseif (! session()->get('isLoggedIn')): ?>
                    <a href="<?= site_url('register') ?>" class="btn btn-primary">
                        <i class="bi bi-person-plus me-1"></i>Get Started Free
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('services') ?>" class="btn btn-outline-primary">
                    <i class="bi bi-grid me-1"></i>Browse Services
                </a>
                <a href="<?= site_url('providers') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-people me-1"></i>Find Providers
                </a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="bg-light rounded-3 p-4 border">
                <h2 class="h6 text-uppercase text-muted mb-3">How Karigar Works</h2>
                <div class="d-flex gap-3 mb-3">
                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;">1</span>
                    <div>
                        <div class="fw-semibold small">Search Services, Tags or Post a Job</div>
                        <div class="text-muted small">Discover verified local providers by skill, tag, rating, price &amp; area—or post a job with up to 3 photos.</div>
                    </div>
                </div>
                <div class="d-flex gap-3 mb-3">
                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;">2</span>
                    <div>
                        <div class="fw-semibold small">Compare Quotations &amp; Connect</div>
                        <div class="text-muted small">Compare pricing, timelines, and ratings side by side—or reach providers directly.</div>
                    </div>
                </div>
                <div class="d-flex gap-3">
                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;">3</span>
                    <div>
                        <div class="fw-semibold small">Book, Track &amp; Review</div>
                        <div class="text-muted small">Confirm your booking, coordinate via messages, and rate the provider after completion.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mb-2">
    <?php use App\Libraries\CatalogIcons; ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-grid-1x2 text-primary me-2"></i>Service Categories</h2>
        <a href="<?= site_url('services') ?>" class="btn btn-sm btn-outline-primary">View Full Catalog <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $cat): ?>
            <?php $catIcon = CatalogIcons::forCategory((string) $cat['name']); ?>
            <div class="col-sm-6 col-lg-4">
                <a href="<?= site_url('services?category=' . (int) $cat['id']) ?>" class="text-decoration-none text-dark">
                    <div class="card h-100 border shadow-sm card-hover">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                        <i class="bi <?= $catIcon ?>"></i>
                                    </span>
                                    <h3 class="h5 mb-0"><?= esc($cat['name']) ?></h3>
                                </div>
                                <span class="badge bg-light text-primary border"><?= (int) $cat['service_count'] ?> services</span>
                            </div>
                            <p class="small text-muted mb-0"><?= esc($cat['description'] ?? '') ?></p>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?= $this->endSection() ?>
