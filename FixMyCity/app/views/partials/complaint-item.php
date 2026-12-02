<?php
/** Ligne de réclamation (liste). Variables : $c (réclamation), $link */
?>
<a href="<?= url($link) ?>" class="complaint-item" data-search-item>
    <span class="cat-icon" style="--c: <?= e($c['category_color']) ?>"><?= icon($c['category_icon']) ?></span>
    <div class="complaint-item-body">
        <span class="ref"><?= e($c['reference']) ?></span>
        <h3><?= e($c['title']) ?></h3>
        <div class="complaint-item-meta">
            <span><?= icon('layers') ?> <?= e($c['category_name']) ?></span>
            <span><?= icon('map-pin') ?> <?= e(excerpt($c['location'], 45)) ?></span>
            <span><?= icon('clock') ?> <?= e(format_date($c['created_at'])) ?></span>
        </div>
    </div>
    <div class="complaint-item-side">
        <?= status_badge('complaint', $c['status']) ?>
        <?php if (!empty($c['photo'])): ?>
            <span class="text-muted" title="Photo jointe"><?= icon('camera') ?></span>
        <?php endif; ?>
    </div>
</a>
