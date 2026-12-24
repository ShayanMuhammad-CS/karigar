<?php
/**
 * Reusable pagination partial preserving active query parameters.
 * Expected variables:
 *   $pagination: ['total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
 *   $baseUrl: string (optional, defaults to current_url())
 */
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$currentPage = (int) ($pagination['page'] ?? 1);
$totalItems = (int) ($pagination['total'] ?? 0);
$perPage = (int) ($pagination['per_page'] ?? 12);

if ($totalPages <= 1) {
    return;
}

$params = $_GET;
unset($params['page']);
$targetBase = $baseUrl ?? current_url();

$buildPageUrl = static function (int $p) use ($targetBase, $params): string {
    $q = array_merge($params, ['page' => $p]);
    return $targetBase . '?' . http_build_query($q);
};

$start = max(1, $currentPage - 2);
$end   = min($totalPages, $currentPage + 2);
$from  = ($currentPage - 1) * $perPage + 1;
$to    = min($totalItems, $currentPage * $perPage);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
    <div class="small text-muted">
        Showing <strong><?= $from ?>–<?= $to ?></strong> of <strong><?= $totalItems ?></strong> results
    </div>
    <nav aria-label="Search results pagination">
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $currentPage <= 1 ? '#' : esc($buildPageUrl($currentPage - 1)) ?>" aria-label="Previous">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>

            <?php if ($start > 1): ?>
                <li class="page-item"><a class="page-link" href="<?= esc($buildPageUrl(1)) ?>">1</a></li>
                <?php if ($start > 2): ?>
                    <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($p = $start; $p <= $end; $p++): ?>
                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= esc($buildPageUrl($p)) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?>
                    <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                <?php endif; ?>
                <li class="page-item"><a class="page-link" href="<?= esc($buildPageUrl($totalPages)) ?>"><?= $totalPages ?></a></li>
            <?php endif; ?>

            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $currentPage >= $totalPages ? '#' : esc($buildPageUrl($currentPage + 1)) ?>" aria-label="Next">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
</div>
