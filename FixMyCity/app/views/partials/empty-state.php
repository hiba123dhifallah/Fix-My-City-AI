<?php
/** État vide illustré. Variables : $message, $hint (optionnel), $action ['label','url'] (optionnel), $iconName */
?>
<div class="empty-state">
    <div class="empty-illustration">
        <img src="<?= asset('images/empty.svg') ?>" alt="" width="160" height="120">
        <span class="empty-icon"><?= icon($iconName ?? 'inbox') ?></span>
    </div>
    <h3><?= e($message ?? 'Aucun élément à afficher') ?></h3>
    <?php if (!empty($hint)): ?>
        <p><?= e($hint) ?></p>
    <?php endif; ?>
    <?php if (!empty($action)): ?>
        <a href="<?= url($action['url']) ?>" class="btn btn-primary"><?= icon($action['icon'] ?? 'plus') ?> <?= e($action['label']) ?></a>
    <?php endif; ?>
</div>
