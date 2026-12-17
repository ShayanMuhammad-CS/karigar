<?= $this->extend('layouts/main') ?>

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
    <h1 class="h3 mb-1">My Complaints</h1>
    <p class="text-muted mb-0">Track the status and resolution notes of complaints you have submitted.</p>
</div>

<?php if ($complaints === []): ?>
    <div class="alert alert-info">You have not submitted any complaints. You can report an issue from any booking detail page.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($complaints as $comp): ?>
            <?php $badgeClass = $complaintBadges[$comp['status']] ?? 'bg-secondary'; ?>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-dark border"><?= esc($comp['category']) ?></span>
                            <span class="badge <?= $badgeClass ?> text-uppercase"><?= esc(str_replace('_', ' ', $comp['status'])) ?></span>
                        </div>
                        <h2 class="h6 mb-1"><?= esc($comp['job_title']) ?> (Booking #<?= (int) $comp['booking_id'] ?>)</h2>
                        <p class="small text-muted mb-2"><?= esc($comp['description']) ?></p>
                        <?php if (! empty($comp['resolution_notes'])): ?>
                            <div class="small bg-light p-2 rounded">
                                <strong>Resolution Notes:</strong> <?= esc($comp['resolution_notes']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
