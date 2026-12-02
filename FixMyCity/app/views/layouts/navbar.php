<?php
/** Barre de navigation publique. */
$home = url('/');
$isHome = current_path() === '/' || current_path() === '/accueil';
$anchor = static fn (string $id) => $isHome ? '#' . $id : $home . '#' . $id;
?>
<header class="navbar" id="navbar">
    <div class="container navbar-inner">
        <a href="<?= url('/') ?>" class="brand" aria-label="FixMyCity — accueil">
            <img src="<?= asset('images/logo.svg') ?>" alt="" class="brand-logo" width="36" height="36">
            <span>Fix<strong>My</strong>City</span>
        </a>

        <button class="nav-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="nav-menu">
            <span></span><span></span><span></span>
        </button>

        <nav class="nav-menu" id="nav-menu" aria-label="Navigation principale">
            <ul class="nav-links">
                <li><a href="<?= url('/') ?>" class="<?= $isHome ? 'active' : '' ?>">Accueil</a></li>
                <li><a href="<?= e($anchor('services')) ?>">Nos services</a></li>
                <li><a href="<?= e($anchor('comment-ca-marche')) ?>">Comment ça marche</a></li>
                <li><a href="<?= url('/evenements') ?>" class="<?= nav_active('/evenements') ?>">Événements</a></li>
                <li><a href="<?= url('/associations') ?>" class="<?= nav_active('/associations') ?>">Associations</a></li>
                <li><a href="<?= e($anchor('a-propos')) ?>">À propos</a></li>
            </ul>
            <div class="nav-actions">
                <?php if ($currentUser): ?>
                    <a href="<?= url(dashboard_path()) ?>" class="btn btn-primary btn-sm"><?= icon('grid') ?> Mon espace</a>
                <?php else: ?>
                    <a href="<?= url('/connexion') ?>" class="btn btn-ghost btn-sm">Connexion</a>
                    <a href="<?= url('/inscription') ?>" class="btn btn-primary btn-sm">Inscription</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
