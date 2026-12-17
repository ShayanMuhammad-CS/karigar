<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">Notifications</h1>
        <p class="text-muted mb-0">Stay updated on quotations, booking confirmations, messages, and complaint updates.</p>
    </div>
    <?php if (($unreadCount ?? 0) > 0): ?>
        <form action="<?= site_url('notifications/read-all') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-check2-all me-1"></i>Mark All Read (<?= (int) $unreadCount ?>)
            </button>
        </form>
    <?php endif; ?>
</div>

<ul class="nav nav-pills mb-4 gap-1">
    <li class="nav-item">
        <a class="nav-link <?= $filter === '' ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('notifications') ?>">All</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'unread' ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('notifications?filter=unread') ?>">Unread</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'read' ? 'active' : 'bg-white border text-dark' ?>" href="<?= site_url('notifications?filter=read') ?>">Read</a>
    </li>
</ul>

<?php if ($notifications === []): ?>
    <div class="alert alert-info">No notifications found.</div>
<?php else: ?>
    <div class="list-group shadow-sm">
        <?php foreach ($notifications as $notif): ?>
            <?php $isUnread = (int) $notif['is_read'] === 0; ?>
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-start gap-2 <?= $isUnread ? 'bg-light border-start border-4 border-primary' : '' ?>">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <strong class="<?= $isUnread ? 'text-dark' : 'text-muted' ?>"><?= esc($notif['title']) ?></strong>
                        <?php if ($isUnread): ?>
                            <span class="badge bg-primary">New</span>
                        <?php endif; ?>
                    </div>
                    <p class="mb-1 small text-muted"><?= esc($notif['message']) ?></p>
                    <span class="text-muted" style="font-size: 0.75rem;">
                        <?= esc(date('M d, Y H:i', strtotime((string) $notif['created_at']))) ?>
                    </span>
                </div>
                <?php if ($isUnread): ?>
                    <form action="<?= site_url('notifications/' . (int) $notif['id'] . '/read') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Mark Read</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
