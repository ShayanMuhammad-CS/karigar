<?php
$currentUserId = (int) session()->get('user_id');
$complaintBadges = [
    'open'         => 'bg-danger',
    'under_review' => 'bg-warning text-dark',
    'resolved'     => 'bg-success',
    'dismissed'    => 'bg-secondary',
];
?>
<div class="row g-4 mt-1">
    <!-- Booking Messaging Thread -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-chat-dots me-1"></i>Booking Messages (<?= count($messages ?? []) ?>)
            </div>
            <div class="card-body d-flex flex-column">
                <div class="border rounded p-3 bg-light mb-3 flex-grow-1" style="max-height: 320px; overflow-y: auto;">
                    <?php if (($messages ?? []) === []): ?>
                        <p class="text-muted small mb-0">No messages yet. Coordinate timing or details below.</p>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <?php $isMine = (int) $msg['sender_id'] === $currentUserId; ?>
                            <div class="mb-2 d-flex flex-column <?= $isMine ? 'align-items-end' : 'align-items-start' ?>">
                                <div class="px-3 py-2 rounded-3 <?= $isMine ? 'bg-primary text-white' : 'bg-white border' ?>" style="max-width: 85%;">
                                    <div class="small fw-semibold <?= $isMine ? 'text-white-50' : 'text-muted' ?>">
                                        <?= esc($msg['sender_name']) ?>
                                    </div>
                                    <div class="small"><?= nl2br(esc($msg['message'])) ?></div>
                                </div>
                                <span class="text-muted" style="font-size: 0.7rem;">
                                    <?= esc(date('M d, H:i', strtotime((string) $msg['created_at']))) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form action="<?= site_url('bookings/' . (int) $booking['id'] . '/messages') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="input-group">
                        <input type="text" name="message" class="form-control" placeholder="Write a message..." required maxlength="2000">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send me-1"></i>Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Complaints Section -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-flag me-1"></i>Complaints (<?= count($complaints ?? []) ?>)</span>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#submitComplaintModal">
                    <i class="bi bi-exclamation-triangle me-1"></i>Report Issue
                </button>
            </div>
            <div class="card-body">
                <?php if (($complaints ?? []) === []): ?>
                    <p class="text-muted small mb-0">No complaints filed for this booking.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($complaints as $comp): ?>
                            <?php $cBadge = $complaintBadges[$comp['status']] ?? 'bg-secondary'; ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small"><?= esc($comp['category']) ?></strong>
                                    <span class="badge <?= $cBadge ?> text-uppercase"><?= esc(str_replace('_', ' ', $comp['status'])) ?></span>
                                </div>
                                <p class="small text-muted mb-1"><?= esc($comp['description']) ?></p>
                                <?php if (! empty($comp['resolution_notes'])): ?>
                                    <div class="small bg-light p-2 rounded">
                                        <strong>Admin Notes:</strong> <?= esc($comp['resolution_notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Submit Complaint Modal -->
<div class="modal fade" id="submitComplaintModal" tabindex="-1" aria-labelledby="submitComplaintModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= site_url('bookings/' . (int) $booking['id'] . '/complaints') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title h5" id="submitComplaintModalLabel">File a Complaint</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="complaint_category" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="complaint_category" name="category" required>
                            <option value="Service Quality">Service Quality</option>
                            <option value="No-Show / Late Arrival">No-Show / Late Arrival</option>
                            <option value="Pricing Dispute">Pricing Dispute</option>
                            <option value="Unprofessional Behavior">Unprofessional Behavior</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="complaint_description" class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="complaint_description" name="description" rows="3" minlength="10" required placeholder="Describe what happened..."></textarea>
                    </div>
                    <div class="mb-0">
                        <label for="evidence_image" class="form-label">Evidence Image (optional, JPG/PNG/WebP &le; 2 MB)</label>
                        <input type="file" class="form-control" id="evidence_image" name="evidence_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Submit Complaint</button>
                </div>
            </form>
        </div>
    </div>
</div>
