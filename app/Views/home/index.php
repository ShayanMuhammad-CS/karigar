<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="bg-white rounded-3 shadow-sm p-4 p-md-5 mb-4 border">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-2">
                Trusted Local Services Platform
            </span>
            <h1 class="display-6 fw-bold mb-3">Find skilled local professionals for every home &amp; office job.</h1>
            <p class="text-muted mb-4">
                Post a job request in minutes, compare transparent quotations from verified local providers, and book with confidence.
            </p>
            <form action="<?= site_url('providers') ?>" method="get" class="row g-2 mb-3">
                <div class="col-sm-6">
                    <input type="text" name="q" class="form-control" placeholder="What service do you need? (e.g. Electrician)">
                </div>
                <div class="col-sm-4">
                    <input type="text" name="city" class="form-control" placeholder="City (e.g. Islamabad)">
                </div>
                <div class="col-sm-2 d-grid">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </form>
            <div class="d-flex flex-wrap gap-2">
                <?php if (session()->get('isLoggedIn') && session()->get('user_role') === 'customer'): ?>
                    <a href="<?= site_url('customer/jobs/create') ?>" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Post a Job Request
                    </a>
                <?php elseif (! session()->get('isLoggedIn')): ?>
                    <a href="<?= site_url('register') ?>" class="btn btn-outline-primary">
                        <i class="bi bi-person-plus me-1"></i>Get Started Free
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('services') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-grid me-1"></i>Browse All Services
                </a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="bg-light rounded-3 p-4 border">
                <h2 class="h6 text-uppercase text-muted mb-3">How Karigar Works</h2>
                <div class="d-flex gap-3 mb-3">
                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px;">1</span>
                    <div>
                        <div class="fw-semibold small">Post Your Job Request</div>
                        <div class="text-muted small">Describe the task, add up to 3 photos, and set your location.</div>
                    </div>
                </div>
                <div class="d-flex gap-3 mb-3">
                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px;">2</span>
                    <div>
                        <div class="fw-semibold small">Compare Provider Quotations</div>
                        <div class="text-muted small">Review pricing, estimated timelines, and verified ratings side by side.</div>
                    </div>
                </div>
                <div class="d-flex gap-3">
                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px;">3</span>
                    <div>
                        <div class="fw-semibold small">Confirm Booking &amp; Review</div>
                        <div class="text-muted small">Coordinate via booking messages and rate the provider after completion.</div>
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
