<?php
/** Layout tableau de bord : barre latérale + barre supérieure + contenu. */
$layoutName = 'dashboard';
require __DIR__ . '/header.php';
?>
<div class="app">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn sidebar-toggle" aria-label="Ouvrir le menu" data-sidebar-toggle><?= icon('menu') ?></button>
            <div class="topbar-title">
                <span class="topbar-date"><?= e(ucfirst(format_date_long(date('Y-m-d')))) ?></span>
            </div>
            <div class="topbar-actions">
                <?php if (($currentUser['role'] ?? '') === 'citizen'): ?>
                    <a href="<?= url('/citoyen/signaler') ?>" class="btn btn-primary btn-sm hide-mobile"><?= icon('plus') ?> Signaler</a>
                <?php endif; ?>
                <a href="<?= url('/') ?>" class="icon-btn" aria-label="Site public" title="Site public"><?= icon('home') ?></a>
                <?php require __DIR__ . '/notifications.php'; ?>
                <div class="dropdown user-dropdown">
                    <button type="button" class="user-chip dropdown-toggle" aria-haspopup="true" aria-expanded="false">
                        <span class="avatar"><?= e(initials($currentUser['full_name'] ?? '')) ?></span>
                        <span class="user-chip-text hide-mobile">
                            <strong><?= e($currentUser['full_name'] ?? '') ?></strong>
                            <small><?= e(status_label('role', $currentUser['role'] ?? '')) ?></small>
                        </span>
                        <?= icon('chevron-down', 'hide-mobile') ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a href="<?= url(dashboard_path()) ?>" class="dropdown-item"><?= icon('grid') ?> Tableau de bord</a>
                        <a href="<?= url('/profil') ?>" class="dropdown-item"><?= icon('user') ?> Mon profil</a>
                        <a href="<?= url('/notifications') ?>" class="dropdown-item"><?= icon('bell') ?> Notifications</a>
                        <form action="<?= url('/deconnexion') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item text-danger"><?= icon('logout') ?> Déconnexion</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main" class="content">
            <?= $content ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
