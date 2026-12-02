<?php
$services = [
    ['flag', 'Réclamations citoyennes', 'Signalez nids-de-poule, lampadaires en panne ou fuites d’eau, photo à l’appui, et suivez leur traitement.', '/citoyen/signaler', 'green'],
    ['tree', 'Parcs et jardins', 'Arbres abîmés, bancs cassés, aires de jeux dégradées : aidez-nous à entretenir les espaces verts.', '/parcs', 'teal'],
    ['calendar', 'Événements et réservations', 'Festivals, ateliers, activités sportives : découvrez l’agenda local et réservez votre place.', '/evenements', 'blue'],
    ['heart', 'Associations et donations', 'Découvrez les associations de votre ville et soutenez leurs campagnes solidaires.', '/associations', 'rose'],
    ['recycle', 'Déchets et recyclage', 'Signalez les dépôts sauvages, apprenez les bons gestes de tri et trouvez un point de collecte.', '/recyclage', 'amber'],
    ['tool', 'Interventions municipales', 'Les équipes municipales planifient et réalisent les interventions, avec un compte rendu à la clé.', '/inscription', 'navy'],
];
$steps = [
    ['camera', 'Signalez', 'Prenez une photo et décrivez le problème.'],
    ['search', 'Traitement', 'Les agents municipaux reçoivent et analysent votre demande.'],
    ['truck', 'Intervention', 'Les équipes responsables interviennent sur le terrain.'],
    ['check-circle', 'Résolution', 'Consultez le résultat et la réponse de la municipalité.'],
];
$statItems = [
    ['complaints', 'Réclamations déposées', 'flag'],
    ['resolved', 'Réclamations résolues', 'check-circle'],
    ['interventions', 'Interventions réalisées', 'tool'],
    ['citizens', 'Citoyens inscrits', 'users'],
    ['events', 'Événements organisés', 'calendar'],
];
?>
<!-- ======================= HERO ======================= -->
<section class="hero">
    <div class="hero-bg" aria-hidden="true">
        <span class="blob blob-1"></span><span class="blob blob-2"></span>
    </div>
    <div class="container hero-inner">
        <div class="hero-content reveal">
            <span class="eyebrow"><?= icon('sparkles') ?> Plateforme citoyenne municipale</span>
            <h1>Votre ville, notre <span class="text-gradient">responsabilité commune.</span></h1>
            <p class="hero-lead">Signalez les problèmes, participez aux initiatives locales et contribuez à améliorer votre environnement grâce à FixMyCity.</p>
            <div class="hero-actions">
                <a href="<?= url('/citoyen/signaler') ?>" class="btn btn-primary btn-lg"><?= icon('flag') ?> Signaler un problème</a>
                <a href="#services" class="btn btn-outline btn-lg">Découvrir nos services <?= icon('arrow-right') ?></a>
            </div>
            <ul class="hero-trust">
                <li><?= icon('check') ?> Gratuit pour tous les habitants</li>
                <li><?= icon('check') ?> Suivi en temps réel</li>
                <li><?= icon('check') ?> Réponse des services municipaux</li>
            </ul>
        </div>
        <div class="hero-visual reveal" data-delay="150">
            <img src="<?= asset('images/hero-city.svg') ?>" alt="Illustration d'une ville intelligente avec des citoyens qui signalent des problèmes" width="560" height="460">
            <div class="floating-card fc-1">
                <span class="fc-icon bg-green"><?= icon('check') ?></span>
                <div><strong>Lampadaire réparé</strong><small>Résolue en 48 h</small></div>
            </div>
            <div class="floating-card fc-2">
                <span class="fc-icon bg-amber"><?= icon('bell') ?></span>
                <div><strong>Nouvelle réponse</strong><small>Service Voirie</small></div>
            </div>
        </div>
    </div>
</section>

<!-- ======================= STATISTIQUES ======================= -->
<section class="stats-band" aria-label="Statistiques de la plateforme">
    <div class="container stats-band-grid">
        <?php foreach ($statItems as $i => [$key, $label, $ic]): ?>
            <div class="stat-band-item reveal" data-delay="<?= $i * 80 ?>">
                <span class="stat-band-icon"><?= icon($ic) ?></span>
                <strong data-count="<?= (int) $stats[$key] ?>"><?= format_number($stats[$key]) ?></strong>
                <span><?= e($label) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="container stats-note">Chiffres calculés en temps réel à partir de la base de données de la plateforme.</p>
</section>

<!-- ======================= SERVICES ======================= -->
<section class="section" id="services">
    <div class="container">
        <div class="section-header reveal">
            <span class="eyebrow">Nos services</span>
            <h2>Six services pour une ville plus agréable</h2>
            <p>Une seule plateforme pour échanger avec la municipalité et participer à la vie de votre quartier.</p>
        </div>
        <div class="services-grid">
            <?php foreach ($services as $i => [$ic, $name, $desc, $link, $color]): ?>
                <article class="service-card reveal" data-delay="<?= ($i % 3) * 100 ?>">
                    <span class="service-icon tone-<?= $color ?>"><?= icon($ic) ?></span>
                    <h3><?= e($name) ?></h3>
                    <p><?= e($desc) ?></p>
                    <a href="<?= url($link) ?>" class="service-link">Découvrir <?= icon('arrow-right') ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======================= COMMENT ÇA MARCHE ======================= -->
<section class="section section-alt" id="comment-ca-marche">
    <div class="container">
        <div class="section-header reveal">
            <span class="eyebrow">Comment ça marche ?</span>
            <h2>De votre signalement à la résolution</h2>
            <p>Un parcours simple et transparent, suivi étape par étape depuis votre espace citoyen.</p>
        </div>
        <ol class="steps">
            <?php foreach ($steps as $i => [$ic, $name, $desc]): ?>
                <li class="step reveal" data-delay="<?= $i * 120 ?>">
                    <span class="step-number"><?= $i + 1 ?></span>
                    <span class="step-icon"><?= icon($ic) ?></span>
                    <h3>Étape <?= $i + 1 ?> : <?= e($name) ?></h3>
                    <p><?= e($desc) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
        <div class="categories-cloud reveal">
            <p>Catégories de signalement :</p>
            <?php foreach ($categories as $cat): ?>
                <span class="chip" style="--chip: <?= e($cat['color']) ?>"><?= icon($cat['icon']) ?> <?= e($cat['name']) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======================= ÉVÉNEMENTS ======================= -->
<section class="section" id="evenements">
    <div class="container">
        <div class="section-header section-header-row reveal">
            <div>
                <span class="eyebrow">Agenda</span>
                <h2>Prochains événements</h2>
            </div>
            <a href="<?= url('/evenements') ?>" class="btn btn-outline">Tous les événements <?= icon('arrow-right') ?></a>
        </div>
        <?php if (!$upcomingEvents): ?>
            <?php partial('empty-state', ['message' => 'Aucun événement programmé pour le moment', 'iconName' => 'calendar']); ?>
        <?php else: ?>
            <div class="cards-grid">
                <?php foreach ($upcomingEvents as $i => $event): ?>
                    <?php partial('event-card', ['event' => $event, 'delay' => $i * 100]); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ======================= À PROPOS ======================= -->
<section class="section section-alt" id="a-propos">
    <div class="container about-grid">
        <div class="about-visual reveal">
            <div class="about-card">
                <?= icon('building') ?>
                <h3>Pour la municipalité</h3>
                <p>Centraliser les demandes, affecter les services, planifier les équipes et mesurer l'efficacité.</p>
            </div>
            <div class="about-card offset">
                <?= icon('users') ?>
                <h3>Pour les citoyens</h3>
                <p>Un canal unique, simple et transparent pour améliorer son cadre de vie.</p>
            </div>
            <div class="about-card">
                <?= icon('heart') ?>
                <h3>Pour les associations</h3>
                <p>Gagner en visibilité, publier ses activités et mobiliser la solidarité locale.</p>
            </div>
        </div>
        <div class="about-content reveal" data-delay="120">
            <span class="eyebrow">À propos</span>
            <h2>Une ville qui écoute, une ville qui agit</h2>
            <p>FixMyCity facilite la communication entre les citoyens, les associations et les services municipaux. Chaque signalement est transmis au service compétent, traité par un agent et suivi jusqu'à sa résolution.</p>
            <ul class="check-list">
                <li><?= icon('check-circle') ?> Faciliter les réclamations citoyennes</li>
                <li><?= icon('check-circle') ?> Améliorer la gestion des interventions municipales</li>
                <li><?= icon('check-circle') ?> Encourager la participation et la solidarité locale</li>
                <li><?= icon('check-circle') ?> Promouvoir le recyclage et la protection de l'environnement</li>
            </ul>
        </div>
    </div>
</section>

<!-- ======================= APPEL À L'ACTION ======================= -->
<section class="cta-band">
    <div class="container cta-inner reveal">
        <div>
            <h2>Un problème dans votre rue ?</h2>
            <p>Créez votre compte gratuitement et faites votre premier signalement en moins d'une minute.</p>
        </div>
        <div class="cta-actions">
            <?php if ($currentUser): ?>
                <a href="<?= url(dashboard_path()) ?>" class="btn btn-white btn-lg">Accéder à mon espace <?= icon('arrow-right') ?></a>
            <?php else: ?>
                <a href="<?= url('/inscription') ?>" class="btn btn-white btn-lg">Créer mon compte</a>
                <a href="<?= url('/connexion') ?>" class="btn btn-outline-light btn-lg">Se connecter</a>
            <?php endif; ?>
        </div>
    </div>
</section>
