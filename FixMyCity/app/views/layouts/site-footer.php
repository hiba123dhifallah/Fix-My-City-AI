<?php
/** Pied de page du site public. */
$s = $siteSettings;
$socials = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X / Twitter', 'linkedin' => 'LinkedIn'];
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-about">
            <a href="<?= url('/') ?>" class="brand brand-light">
                <img src="<?= asset('images/logo.svg') ?>" alt="" class="brand-logo" width="36" height="36">
                <span>Fix<strong>My</strong>City</span>
            </a>
            <p><?= e($s['about_text'] ?? 'FixMyCity rapproche les citoyens, les associations et les services municipaux.') ?></p>
            <p class="footer-slogan">« <?= e(APP_SLOGAN) ?> »</p>
            <div class="socials">
                <?php foreach ($socials as $key => $label): ?>
                    <a href="<?= e($s[$key . '_url'] ?? '#') ?>" aria-label="<?= e($label) ?>" target="_blank" rel="noopener noreferrer"><?= icon($key) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <h4>Liens utiles</h4>
            <ul>
                <li><a href="<?= url('/') ?>">Accueil</a></li>
                <li><a href="<?= url('/connexion') ?>">Connexion</a></li>
                <li><a href="<?= url('/inscription') ?>">Créer un compte</a></li>
                <li><a href="<?= url('/') ?>#comment-ca-marche">Comment ça marche</a></li>
                <li><a href="<?= url('/') ?>#a-propos">À propos</a></li>
            </ul>
        </div>
        <div>
            <h4>Services</h4>
            <ul>
                <li><a href="<?= url('/citoyen/signaler') ?>">Réclamations citoyennes</a></li>
                <li><a href="<?= url('/parcs') ?>">Parcs et jardins</a></li>
                <li><a href="<?= url('/evenements') ?>">Événements</a></li>
                <li><a href="<?= url('/associations') ?>">Associations</a></li>
                <li><a href="<?= url('/donations') ?>">Donations</a></li>
                <li><a href="<?= url('/recyclage') ?>">Déchets et recyclage</a></li>
            </ul>
        </div>
        <div>
            <h4>Contact</h4>
            <ul class="footer-contact">
                <li><?= icon('map-pin') ?> <?= e($s['contact_address'] ?? 'Hôtel de Ville') ?></li>
                <li><?= icon('phone') ?> <?= e($s['contact_phone'] ?? '') ?></li>
                <li><?= icon('mail') ?> <a href="mailto:<?= e($s['contact_email'] ?? '') ?>"><?= e($s['contact_email'] ?? '') ?></a></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© <?= date('Y') ?> FixMyCity. Tous droits réservés.</p>
        <p>
            <a href="<?= url('/mentions-legales') ?>">Mentions légales</a>
            <span aria-hidden="true">·</span>
            <a href="<?= url('/conditions-utilisation') ?>">Conditions d'utilisation</a>
        </p>
    </div>
</footer>
