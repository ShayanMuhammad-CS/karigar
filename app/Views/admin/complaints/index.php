<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$complaintBadges = [
    'open'         => 'bg-danger',
    'under_review' => 'bg-warning text-dark',
    'resolved'     => 'bg-success',
    'dismissed'    => 'bg-secondary',
];
?>
<div class="mb-4">
    <h1 class="h3 mb-1">Complaint Management</h1>
    <p class="text-muted mb-0">Review user complaints, inspect evidence, and record resolution outcomes.</p>
</div>

<ul class="nav nav-pills mb-4 gap-1">
    <?php
    $tabs = [
        ''             => 'All',
        'open'         => 'Open',
        'under_review' => 'Under Review',
        'resolved'     => 'Resolved',
        'dismissed'    => 'Dismissed',
    ];
    ?>
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === $key ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('admin/complaints' . ($key !== '' ? '?status=' . $key : '')) ?>">
                <?= esc($label) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($complaints === []): ?>
    <div class="alert alert-info">No complaints found for this filter.</div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Booking / Job</th>
                        <th>Submitted By</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $comp): ?>
                        <?php $badgeClass = $complaintBadges[$comp['status']] ?? 'bg-secondary'; ?>
                        <tr>
                            <td>#<?= (int) $comp['id'] ?></td>
                            <td>
                                <div class="fw-semibold small"><?= esc($comp['job_title']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">Booking #<?= (int) $comp['booking_id'] ?></div>
                            </td>
                            <td class="small">
                                <?= esc($comp['submitter_name']) ?>
                                <span class="badge bg-light text-dark border text-uppercase"><?= esc($comp['submitter_role']) ?></span>
                            </td>
                            <td class="small"><?= esc($comp['category']) ?></td>
                            <td><span class="badge <?= $badgeClass ?> text-uppercase"><?= esc(str_replace('_', ' ', $comp['status'])) ?></span></td>
                            <td class="small text-muted"><?= esc(date('M d, Y', strtotime((string) $comp['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= site_url('admin/complaints/' . (int) $comp['id']) ?>" class="btn btn-sm btn-primary">Review</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
