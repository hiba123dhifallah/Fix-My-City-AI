<?php
/** Layout des pages d'authentification (écran partagé). */
$layoutName = 'auth';
require __DIR__ . '/header.php';
?>
<div class="auth-wrapper">
    <aside class="auth-aside">
        <a href="<?= url('/') ?>" class="brand brand-light">
            <img src="<?= asset('images/logo.svg') ?>" alt="" class="brand-logo" width="38" height="38">
            <span>Fix<strong>My</strong>City</span>
        </a>
        <div class="auth-aside-content">
            <h2>Votre ville, notre responsabilité commune.</h2>
            <p>Signalez, suivez et participez : chaque contribution rend notre ville plus agréable à vivre.</p>
            <ul class="auth-benefits">
                <li><?= icon('camera') ?> Signalez un problème en photo en moins d'une minute</li>
                <li><?= icon('bell') ?> Suivez le traitement en temps réel</li>
                <li><?= icon('calendar') ?> Réservez vos places aux événements locaux</li>
                <li><?= icon('heart') ?> Soutenez les associations de votre quartier</li>
            </ul>
        </div>
        <img src="<?= asset('images/hero-city.svg') ?>" alt="" class="auth-illustration">
    </aside>
    <main class="auth-main" id="main">
        <a href="<?= url('/') ?>" class="auth-back"><?= icon('arrow-left') ?> Retour à l'accueil</a>
        <div class="auth-card reveal">
            <?= $content ?>
        </div>
    </main>
</div>
<?php require __DIR__ . '/footer.php'; ?>
