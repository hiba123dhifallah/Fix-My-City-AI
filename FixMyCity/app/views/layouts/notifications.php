<?php
/** Menu déroulant des notifications (barre supérieure du tableau de bord). */
$typeIcons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'bell'];
?>
<div class="dropdown notif-dropdown">
    <button type="button" class="icon-btn dropdown-toggle" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
        <?= icon('bell') ?>
        <span class="notif-count <?= $unreadCount > 0 ? '' : 'hidden' ?>" data-notif-count><?= $unreadCount > 9 ? '9+' : (int) $unreadCount ?></span>
    </button>
    <div class="dropdown-menu dropdown-menu-right notif-menu">
        <div class="notif-menu-header">
            <strong>Notifications</strong>
            <?php if ($unreadCount > 0): ?>
                <form action="<?= url('/notifications/tout-lire') ?>" method="post" data-ajax-mark-all>
                    <?= csrf_field() ?>
                    <button type="submit" class="link-btn">Tout marquer comme lu</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="notif-list">
            <?php if (!$navNotifications): ?>
                <p class="notif-empty"><?= icon('inbox') ?> Aucune notification pour le moment.</p>
            <?php endif; ?>
            <?php foreach ($navNotifications as $n): ?>
                <form action="<?= url('/notifications/' . (int) $n['id'] . '/lire') ?>" method="post" class="notif-item-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="notif-item <?= (int) $n['is_read'] ? '' : 'unread' ?>">
                        <span class="notif-icon notif-<?= e($n['type']) ?>"><?= icon($typeIcons[$n['type']] ?? 'bell') ?></span>
                        <span class="notif-text">
                            <strong><?= e($n['title']) ?></strong>
                            <span><?= e(excerpt($n['message'], 90)) ?></span>
                            <small><?= e(time_ago($n['created_at'])) ?></small>
                        </span>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
        <a href="<?= url('/notifications') ?>" class="notif-menu-footer">Voir toutes les notifications</a>
    </div>
</div>
