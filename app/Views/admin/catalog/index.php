<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Categories &amp; Services</h1>
        <p class="text-muted mb-0">Create and edit marketplace categories and services.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
            <i class="bi bi-plus-circle me-1"></i>New Category
        </button>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createServiceModal">
            <i class="bi bi-plus-circle me-1"></i>New Service
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Categories -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Categories (<?= count($categories) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Services</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold small"><?= esc($cat['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= esc($cat['description'] ?? '') ?></div>
                                </td>
                                <td><span class="badge bg-secondary"><?= (int) $cat['service_count'] ?></span></td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary btn-edit-category"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editCategoryModal"
                                        data-id="<?= (int) $cat['id'] ?>"
                                        data-name="<?= esc($cat['name']) ?>"
                                        data-description="<?= esc($cat['description'] ?? '') ?>"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Services -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form action="<?= site_url('admin/catalog') ?>" method="get" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label for="category_id" class="form-label small">Category</label>
                        <select name="category_id" id="category_id" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= $selectedCategory === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= esc($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label for="q" class="form-label small">Search Service</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" id="q" class="form-control" value="<?= esc($search) ?>" placeholder="Service name...">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="<?= site_url('admin/catalog') ?>" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Services (<?= count($services) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Service</th>
                            <th>Category</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $srv): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold small"><?= esc($srv['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= esc($srv['description'] ?? '') ?></div>
                                    <?php if (! empty($srv['tags'])): ?>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <?php foreach ($srv['tags'] as $st): ?>
                                                <span class="badge bg-light text-dark border fw-normal" style="font-size: 0.68rem;">#<?= esc($st['name']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-primary border"><?= esc($srv['category_name']) ?></span></td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary btn-edit-service"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editServiceModal"
                                        data-id="<?= (int) $srv['id'] ?>"
                                        data-category-id="<?= (int) $srv['category_id'] ?>"
                                        data-name="<?= esc($srv['name']) ?>"
                                        data-description="<?= esc($srv['description'] ?? '') ?>"
                                        data-tag-ids="<?= esc(implode(',', array_column($srv['tags'] ?? [], 'id'))) ?>"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Category Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= site_url('admin/categories') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Create Category</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cat-name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="cat-name" name="name" required>
                    </div>
                    <div class="mb-0">
                        <label for="cat-desc" class="form-label">Description</label>
                        <textarea class="form-control" id="cat-desc" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="edit-category-form" action="" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Edit Category</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-cat-name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="edit-cat-name" name="name" required>
                    </div>
                    <div class="mb-0">
                        <label for="edit-cat-desc" class="form-label">Description</label>
                        <textarea class="form-control" id="edit-cat-desc" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Service Modal -->
<div class="modal fade" id="createServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= site_url('admin/services') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Create Service</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="srv-cat" class="form-label">Category</label>
                        <select class="form-select" id="srv-cat" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= esc($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="srv-name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="srv-name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="srv-desc" class="form-label">Description</label>
                        <textarea class="form-control" id="srv-desc" name="description" rows="3"></textarea>
                    </div>
                    <?php if (! empty($approvedTags)): ?>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Tags</label>
                            <div class="border rounded p-2 d-flex flex-wrap gap-2" style="max-height: 150px; overflow-y: auto;">
                                <?php foreach ($approvedTags as $t): ?>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="checkbox" name="tag_ids[]" value="<?= (int) $t['id'] ?>" id="new-srv-tag-<?= (int) $t['id'] ?>">
                                        <label class="form-check-label small" for="new-srv-tag-<?= (int) $t['id'] ?>">#<?= esc($t['name']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Service Modal -->
<div class="modal fade" id="editServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="edit-service-form" action="" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="tags_submitted" value="1">
                <div class="modal-header">
                    <h2 class="modal-title h5">Edit Service</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-srv-cat" class="form-label">Category</label>
                        <select class="form-select" id="edit-srv-cat" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= esc($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit-srv-name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="edit-srv-name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-srv-desc" class="form-label">Description</label>
                        <textarea class="form-control" id="edit-srv-desc" name="description" rows="3"></textarea>
                    </div>
                    <?php if (! empty($approvedTags)): ?>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Tags</label>
                            <div class="border rounded p-2 d-flex flex-wrap gap-2" style="max-height: 150px; overflow-y: auto;">
                                <?php foreach ($approvedTags as $t): ?>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input edit-srv-tag-cb" type="checkbox" name="tag_ids[]" value="<?= (int) $t['id'] ?>" id="edit-srv-tag-<?= (int) $t['id'] ?>">
                                        <label class="form-check-label small" for="edit-srv-tag-<?= (int) $t['id'] ?>">#<?= esc($t['name']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Service</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var catBase = '<?= site_url('admin/categories') ?>';
    var srvBase = '<?= site_url('admin/services') ?>';

    $('.btn-edit-category').on('click', function () {
        $('#edit-cat-name').val($(this).data('name'));
        $('#edit-cat-desc').val($(this).data('description'));
        $('#edit-category-form').attr('action', catBase + '/' + $(this).data('id') + '/update');
    });

    $('.btn-edit-service').on('click', function () {
        $('#edit-srv-cat').val($(this).data('category-id'));
        $('#edit-srv-name').val($(this).data('name'));
        $('#edit-srv-desc').val($(this).data('description'));
        var rawTags = String($(this).data('tag-ids') || '');
        var ids = rawTags ? rawTags.split(',').map(function (v) { return $.trim(v); }) : [];
        $('.edit-srv-tag-cb').each(function () {
            $(this).prop('checked', ids.indexOf(String($(this).val())) !== -1);
        });
        $('#edit-service-form').attr('action', srvBase + '/' + $(this).data('id') + '/update');
    });
});
</script>
<?= $this->endSection() ?>
