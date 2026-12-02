<?php
/** Pagination. Variable : $p (résultat de Model::paginate) */
if (($p['pages'] ?? 1) <= 1) {
    return;
}
$page = (int) $p['page'];
$pages = (int) $p['pages'];
$start = max(1, $page - 2);
$end = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="Pagination">
    <p class="pagination-info"><?= format_number($p['total']) ?> résultat<?= $p['total'] > 1 ? 's' : '' ?> — page <?= $page ?> sur <?= $pages ?></p>
    <div class="pagination-links">
        <?php if ($page > 1): ?>
            <a href="<?= e(query_with(['page' => $page - 1])) ?>" class="page-link" aria-label="Page précédente"><?= icon('chevron-left') ?></a>
        <?php endif; ?>
        <?php if ($start > 1): ?>
            <a href="<?= e(query_with(['page' => 1])) ?>" class="page-link">1</a>
            <?php if ($start > 2): ?><span class="page-gap">…</span><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $start; $i <= $end; $i++): ?>
            <a href="<?= e(query_with(['page' => $i])) ?>" class="page-link <?= $i === $page ? 'active' : '' ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($end < $pages): ?>
            <?php if ($end < $pages - 1): ?><span class="page-gap">…</span><?php endif; ?>
            <a href="<?= e(query_with(['page' => $pages])) ?>" class="page-link"><?= $pages ?></a>
        <?php endif; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e(query_with(['page' => $page + 1])) ?>" class="page-link" aria-label="Page suivante"><?= icon('chevron-right') ?></a>
        <?php endif; ?>
    </div>
</nav>
