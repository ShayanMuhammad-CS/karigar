<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h1 class="h3 mb-1">Review Moderation</h1>
    <p class="text-muted mb-0">Inspect customer reviews and remove inappropriate content.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="<?= site_url('admin/reviews') ?>" method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="rating" class="form-label small">Rating</label>
                <select name="rating" id="rating" class="form-select">
                    <option value="">All Ratings</option>
                    <?php for ($r = 5; $r >= 1; $r--): ?>
                        <option value="<?= $r ?>" <?= $ratingFilter === $r ? 'selected' : '' ?>><?= $r ?> Star<?= $r > 1 ? 's' : '' ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-9">
                <label for="q" class="form-label small">Search</label>
                <div class="input-group">
                    <input type="text" name="q" id="q" class="form-control" placeholder="Search comment, customer, or provider..." value="<?= esc($search) ?>">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= site_url('admin/reviews') ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($reviews === []): ?>
    <div class="alert alert-info">No reviews matched your filter.</div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Customer &rarr; Provider</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td>#<?= (int) $rev['id'] ?></td>
                            <td class="small">
                                <div><strong><?= esc($rev['customer_name']) ?></strong> &rarr; <?= esc($rev['provider_name']) ?></div>
                                <div class="text-muted"><?= esc($rev['job_title']) ?></div>
                            </td>
                            <td class="text-warning small text-nowrap">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi <?= $i <= (int) $rev['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                <?php endfor; ?>
                            </td>
                            <td class="small"><?= esc($rev['comment'] ?? 'No comment') ?></td>
                            <td class="small text-muted text-nowrap"><?= esc(date('M d, Y', strtotime((string) $rev['created_at']))) ?></td>
                            <td class="text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger btn-delete-review"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteReviewModal"
                                    data-review-id="<?= (int) $rev['id'] ?>"
                                >
                                    Remove
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="deleteReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5">Remove Review</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to permanently remove review <strong id="del-review-label"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="del-review-form" action="" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">Yes, Remove Review</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    var baseDelUrl = '<?= site_url('admin/reviews') ?>';
    $('.btn-delete-review').on('click', function () {
        var id = $(this).data('review-id');
        $('#del-review-label').text('#' + id);
        $('#del-review-form').attr('action', baseDelUrl + '/' + id + '/delete');
    });
});
</script>
<?= $this->endSection() ?>
