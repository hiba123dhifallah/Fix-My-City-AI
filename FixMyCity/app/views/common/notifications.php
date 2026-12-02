<?php $typeIcons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'bell']; ?>
<div class="page-header">
    <div>
        <h1>Notifications</h1>
        <p>Suivez toutes les mises à jour qui vous concernent.</p>
    </div>
    <div class="page-header-actions">
        <?php if ($unreadCount > 0): ?>
            <form action="<?= url('/notifications/tout-lire') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline"><?= icon('check') ?> Tout marquer comme lu</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url('/notifications') ?>" class="filter-tab <?= !$unreadOnly ? 'active' : '' ?>">Toutes</a>
    <a href="<?= url('/notifications?filtre=non-lues') ?>" class="filter-tab <?= $unreadOnly ? 'active' : '' ?>">Non lues <span class="count"><?= (int) $unreadCount ?></span></a>
</div>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => $unreadOnly ? 'Aucune notification non lue' : 'Aucune notification', 'hint' => 'Vous êtes à jour !', 'iconName' => 'bell']); ?>
<?php else: ?>
    <div class="card">
        <?php foreach ($pagination['items'] as $n): ?>
            <form action="<?= url('/notifications/' . (int) $n['id'] . '/lire') ?>" method="post" class="notif-item-form">
                <?= csrf_field() ?>
                <button type="submit" class="notif-item <?= (int) $n['is_read'] ? '' : 'unread' ?>">
                    <span class="notif-icon notif-<?= e($n['type']) ?>"><?= icon($typeIcons[$n['type']] ?? 'bell') ?></span>
                    <span class="notif-text">
                        <strong><?= e($n['title']) ?></strong>
                        <span><?= e($n['message']) ?></span>
                        <small><?= e(format_date($n['created_at'], true)) ?> · <?= e(time_ago($n['created_at'])) ?></small>
                    </span>
                </button>
            </form>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
