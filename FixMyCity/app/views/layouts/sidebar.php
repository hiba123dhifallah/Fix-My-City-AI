<?php
/** Barre latérale du tableau de bord (menu selon le rôle). */
$role = $currentUser['role'] ?? 'citizen';
$roleLabels = ['citizen' => 'Espace citoyen', 'agent' => 'Espace agent', 'admin' => 'Administration'];
?>
<aside class="sidebar" id="sidebar" aria-label="Menu du tableau de bord">
    <div class="sidebar-brand">
        <a href="<?= url('/') ?>" class="brand brand-light">
            <img src="<?= asset('images/logo.svg') ?>" alt="" class="brand-logo" width="34" height="34">
            <span>Fix<strong>My</strong>City</span>
        </a>
        <span class="sidebar-role"><?= e($roleLabels[$role] ?? '') ?></span>
    </div>

    <nav class="sidebar-nav">
        <?php foreach (sidebar_menu($role) as $item): ?>
            <?php if (is_string($item)): ?>
                <p class="sidebar-section"><?= e($item) ?></p>
            <?php else: ?>
                <a href="<?= url($item[1]) ?>" class="sidebar-link <?= sidebar_is_active($item) ? 'active' : '' ?>">
                    <?= icon($item[2]) ?>
                    <span><?= e($item[0]) ?></span>
                    <?php if ($item[1] === '/notifications' && $unreadCount > 0): ?>
                        <span class="sidebar-badge"><?= (int) $unreadCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <form action="<?= url('/deconnexion') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-link sidebar-logout"><?= icon('logout') ?><span>Déconnexion</span></button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
