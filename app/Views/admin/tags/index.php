<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Tags &amp; Suggestions</h1>
        <p class="text-muted mb-0">Manage marketplace tags and review provider-suggested tags.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createTagModal">
        <i class="bi bi-plus-circle me-1"></i>New Tag
    </button>
</div>

<!-- Quick Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Tags</div>
                <div class="h4 mb-0"><?= (int) $stats['total'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Approved</div>
                <div class="h4 mb-0 text-success"><?= (int) $stats['approved'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Pending Approval</div>
                <div class="h4 mb-0 text-warning"><?= (int) $stats['pending'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Rejected</div>
                <div class="h4 mb-0 text-danger"><?= (int) $stats['rejected'] ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form action="<?= site_url('admin/tags') ?>" method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="f-status" class="form-label small">Status</label>
                <select name="status" id="f-status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="approved" <?= $filters['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="f-type" class="form-label small">Type</label>
                <select name="type" id="f-type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="skill" <?= $filters['type'] === 'skill' ? 'selected' : '' ?>>Skill</option>
                    <option value="service" <?= $filters['type'] === 'service' ? 'selected' : '' ?>>Service</option>
                    <option value="specialty" <?= $filters['type'] === 'specialty' ? 'selected' : '' ?>>Specialty</option>
                    <option value="general" <?= $filters['type'] === 'general' ? 'selected' : '' ?>>General</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="f-q" class="form-label small">Search</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="q" id="f-q" class="form-control" placeholder="Name, slug, or description..." value="<?= esc($filters['q']) ?>">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= site_url('admin/tags') ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tags Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Tags (<?= count($tags) ?>)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tag</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Usage</th>
                    <th>Suggested By</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tags === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No tags matched your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($tags as $tag): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold small">#<?= esc($tag['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <code><?= esc($tag['slug']) ?></code>
                                    <?php if (! empty($tag['description'])): ?>
                                        &middot; <?= esc($tag['description']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border text-capitalize"><?= esc($tag['type']) ?></span></td>
                            <td>
                                <?php $s = (string) $tag['status']; ?>
                                <span class="badge <?= $s === 'approved' ? 'bg-success' : ($s === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?> text-uppercase">
                                    <?= esc($s) ?>
                                </span>
                            </td>
                            <td class="small text-muted">
                                <?= (int) $tag['provider_count'] ?> providers &middot; <?= (int) $tag['service_count'] ?> services
                            </td>
                            <td class="small text-muted">
                                <?= ! empty($tag['suggester_name']) ? esc($tag['suggester_name']) : '<span class="text-muted">Admin</span>' ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($tag['status'] !== 'approved'): ?>
                                        <form action="<?= site_url('admin/tags/' . (int) $tag['id'] . '/approve') ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($tag['status'] === 'pending'): ?>
                                        <form action="<?= site_url('admin/tags/' . (int) $tag['id'] . '/reject') ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Reject">Reject</button>
                                        </form>
                                    <?php endif; ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary btn-edit-tag"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editTagModal"
                                        data-id="<?= (int) $tag['id'] ?>"
                                        data-name="<?= esc($tag['name']) ?>"
                                        data-type="<?= esc($tag['type']) ?>"
                                        data-status="<?= esc($tag['status']) ?>"
                                        data-description="<?= esc($tag['description'] ?? '') ?>"
                                    >Edit</button>
                                    <form action="<?= site_url('admin/tags/' . (int) $tag['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Delete this tag and remove it from all providers/services?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Tag Modal -->
<div class="modal fade" id="createTagModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= site_url('admin/tags') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Create Approved Tag</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="new-tag-name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="new-tag-name" name="name" maxlength="80" required>
                    </div>
                    <div class="mb-3">
                        <label for="new-tag-type" class="form-label">Type</label>
                        <select class="form-select" id="new-tag-type" name="type" required>
                            <option value="skill">Skill</option>
                            <option value="service">Service</option>
                            <option value="specialty">Specialty</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label for="new-tag-desc" class="form-label">Description</label>
                        <input type="text" class="form-control" id="new-tag-desc" name="description" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Tag</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Tag Modal -->
<div class="modal fade" id="editTagModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="edit-tag-form" action="" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Edit Tag</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-tag-name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="edit-tag-name" name="name" maxlength="80" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="edit-tag-type" class="form-label">Type</label>
                            <select class="form-select" id="edit-tag-type" name="type" required>
                                <option value="skill">Skill</option>
                                <option value="service">Service</option>
                                <option value="specialty">Specialty</option>
                                <option value="general">General</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="edit-tag-status" class="form-label">Status</label>
                            <select class="form-select" id="edit-tag-status" name="status" required>
                                <option value="approved">Approved</option>
                                <option value="pending">Pending</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="edit-tag-desc" class="form-label">Description</label>
                        <input type="text" class="form-control" id="edit-tag-desc" name="description" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var base = '<?= site_url('admin/tags') ?>';
    $('.btn-edit-tag').on('click', function () {
        var $btn = $(this);
        $('#edit-tag-name').val($btn.data('name'));
        $('#edit-tag-type').val($btn.data('type'));
        $('#edit-tag-status').val($btn.data('status'));
        $('#edit-tag-desc').val($btn.data('description'));
        $('#edit-tag-form').attr('action', base + '/' + $btn.data('id') + '/update');
    });
});
</script>
<?= $this->endSection() ?>
