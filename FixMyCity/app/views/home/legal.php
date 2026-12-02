<section class="page-hero">
    <div class="container">
        <h1>Mentions légales</h1>
        <p>Informations relatives à l'éditeur et à l'utilisation de la plateforme FixMyCity.</p>
    </div>
</section>
<section class="section">
    <div class="container prose reveal">
        <h2>Éditeur de la plateforme</h2>
        <p>FixMyCity est une plateforme municipale de gestion des réclamations et des services aux citoyens.
            Adresse : <?= e($siteSettings['contact_address'] ?? 'Hôtel de Ville') ?> — E-mail : <?= e($siteSettings['contact_email'] ?? '') ?> — Téléphone : <?= e($siteSettings['contact_phone'] ?? '') ?>.</p>

        <h2>Hébergement</h2>
        <p>Les informations relatives à l'hébergeur doivent être complétées par la collectivité lors de la mise en production.</p>

        <h2>Données personnelles</h2>
        <p>Les données collectées (nom, e-mail, téléphone, adresse, signalements) sont utilisées exclusivement pour le traitement des demandes
            et le fonctionnement des services proposés. Les mots de passe sont stockés sous forme chiffrée (hachage sécurisé).
            Aucune donnée bancaire n'est collectée : les dons sont enregistrés sous forme de promesses.</p>
        <p>Vous pouvez demander l'accès, la rectification ou la suppression de vos données en contactant l'administration de la plateforme.</p>

        <h2>Photos envoyées</h2>
        <p>Les photos jointes aux signalements doivent concerner uniquement l'espace public. Évitez de photographier des personnes identifiables ou des plaques d'immatriculation.</p>

        <h2>Propriété intellectuelle</h2>
        <p>Les éléments graphiques et le code de la plateforme sont la propriété de leurs auteurs. Toute reproduction non autorisée est interdite.</p>
    </div>
</section>
