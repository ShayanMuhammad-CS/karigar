<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h1 class="h3 mb-1">Users &amp; Provider Verification</h1>
    <p class="text-muted mb-0">Search accounts, manage active/suspended status, and verify service providers.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= site_url('admin/users') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label for="role" class="form-label small">Role</label>
                <select name="role" id="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option>
                    <option value="provider" <?= $role === 'provider' ? 'selected' : '' ?>>Provider</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="verification" class="form-label small">Provider Verification</label>
                <select name="verification" id="verification" class="form-select">
                    <option value="">All</option>
                    <option value="pending" <?= $verification === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="verified" <?= $verification === 'verified' ? 'selected' : '' ?>>Verified</option>
                    <option value="rejected" <?= $verification === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small">Account Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
            </div>
            <div class="col-md-5">
                <label for="q" class="form-label small">Search</label>
                <div class="input-group">
                    <input type="text" name="q" id="q" class="form-control" placeholder="Name, email, or phone..." value="<?= esc($search) ?>">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= site_url('admin/users') ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Account</th>
                    <th>Provider Details</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No users matched your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <?php $isActive = (int) ($u['is_active'] ?? 1) === 1; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold small"><?= esc($u['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= esc($u['email']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border text-uppercase"><?= esc($u['role']) ?></span></td>
                            <td>
                                <span class="badge <?= $isActive ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $isActive ? 'Active' : 'Suspended' ?>
                                </span>
                            </td>
                            <td class="small">
                                <?php if ($u['role'] === 'provider' && ! empty($u['provider_profile_id'])): ?>
                                    <?php
                                    $vStatus = (string) $u['verification_status'];
                                    $vBadge  = $vStatus === 'verified' ? 'bg-success' : ($vStatus === 'rejected' ? 'bg-danger' : 'bg-warning text-dark');
                                    ?>
                                    <span class="badge <?= $vBadge ?> text-uppercase me-1"><?= esc($vStatus) ?></span>
                                    <span class="text-muted"><?= esc($u['city']) ?> (<?= esc($u['service_areas']) ?>)</span>
                                <?php else: ?>
                                    <span class="text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($u['role'] === 'provider' && ! empty($u['provider_profile_id'])): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary btn-verify-provider"
                                        data-bs-toggle="modal"
                                        data-bs-target="#verifyProviderModal"
                                        data-provider-id="<?= (int) $u['provider_profile_id'] ?>"
                                        data-provider-name="<?= esc($u['name']) ?>"
                                        data-current-status="<?= esc($u['verification_status']) ?>"
                                    >
                                        Verify
                                    </button>
                                <?php endif; ?>
                                <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?> btn-toggle-user"
                                        data-bs-toggle="modal"
                                        data-bs-target="#toggleUserModal"
                                        data-user-id="<?= (int) $u['id'] ?>"
                                        data-user-name="<?= esc($u['name']) ?>"
                                        data-next-action="<?= $isActive ? 'Suspend' : 'Activate' ?>"
                                    >
                                        <?= $isActive ? 'Suspend' : 'Activate' ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Provider Verification Modal -->
<div class="modal fade" id="verifyProviderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="verify-provider-form" action="" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5">Verify Provider: <span id="verify-provider-name"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="verification_status" class="form-label">Verification Status</label>
                    <select class="form-select" id="verification_status" name="verification_status" required>
                        <option value="verified">Verified</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Verification</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toggle Account Status Modal -->
<div class="modal fade" id="toggleUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5"><span id="toggle-action-title"></span> Account</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to <strong id="toggle-action-verb"></strong> the account for <strong id="toggle-user-name"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="toggle-user-form" action="" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">Confirm</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var verifyBase = '<?= site_url('admin/providers') ?>';
    var userBase   = '<?= site_url('admin/users') ?>';

    $('.btn-verify-provider').on('click', function () {
        $('#verify-provider-name').text($(this).data('provider-name'));
        $('#verification_status').val($(this).data('current-status'));
        $('#verify-provider-form').attr('action', verifyBase + '/' + $(this).data('provider-id') + '/verify');
    });

    $('.btn-toggle-user').on('click', function () {
        var action = $(this).data('next-action');
        $('#toggle-action-title').text(action);
        $('#toggle-action-verb').text(action.toLowerCase());
        $('#toggle-user-name').text($(this).data('user-name'));
        $('#toggle-user-form').attr('action', userBase + '/' + $(this).data('user-id') + '/toggle-status');
    });
});
</script>
<?= $this->endSection() ?>
