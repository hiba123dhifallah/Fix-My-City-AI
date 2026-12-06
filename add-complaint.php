<?php
$isEdit = $complaint !== null;
$action = $isEdit ? '/citoyen/reclamations/' . $complaint['id'] . '/modifier' : '/citoyen/signaler';
$draft = $draft ?? null; // pré-remplissage proposé par l'assistant IA
$src = $complaint ?? $draft ?? [];
$currentCategory = old('category_id', $src['category_id'] ?? '');
?>
<nav class="breadcrumb">
    <a href="<?= url('/citoyen/tableau-de-bord') ?>">Tableau de bord</a> <?= icon('chevron-right') ?>
    <a href="<?= url('/citoyen/reclamations') ?>">Mes réclamations</a> <?= icon('chevron-right') ?>
    <span><?= $isEdit ? 'Modifier' : 'Signaler' ?></span>
</nav>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Modifier ma réclamation' : 'Signaler un problème' ?></h1>
        <p>Décrivez le problème le plus précisément possible : il sera transmis au service municipal compétent.</p>
    </div>
</div>

<?php if ($draft): ?>
    <div class="alert alert-info ai-banner">
        <?= icon('sparkles') ?>
        <div>
            <p><strong>Formulaire pré-rempli par l'assistant IA</strong> — gravité estimée : <?= e($draft['severity_label']) ?>, priorité suggérée : <?= e(status_label('priority', $draft['priority'])) ?>.</p>
            <p>Relisez et corrigez si besoin, puis indiquez la localisation. <?= $draft['photo'] ? 'La photo analysée sera jointe automatiquement (vous pouvez la remplacer).' : '' ?></p>
        </div>
    </div>
<?php endif; ?>

<form action="<?= url($action) ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <?php if ($draft): ?>
        <input type="hidden" name="ai_analysis" value="<?= (int) $draft['ai_id'] ?>">
    <?php endif; ?>
    <div class="card reveal">
        <div class="card-body">
            <p class="form-section-title"><?= icon('layers') ?> 1. Catégorie du problème</p>
            <div class="choice-grid<?= has_error('category_id') ?>" role="radiogroup" aria-label="Catégorie">
                <?php foreach ($categories as $i => $cat): ?>
                    <div class="choice">
                        <input type="radio" name="category_id" id="cat-<?= (int) $cat['id'] ?>" value="<?= (int) $cat['id'] ?>" <?= checked((string) $currentCategory === (string) $cat['id']) ?> <?= $i === 0 ? 'required' : '' ?>>
                        <label for="cat-<?= (int) $cat['id'] ?>" style="--c: <?= e($cat['color']) ?>"><?= icon($cat['icon']) ?><?= e($cat['name']) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?= field_error('category_id') ?>

            <p class="form-section-title"><?= icon('file') ?> 2. Description</p>
            <div class="form-group">
                <label class="form-label" for="title">Titre <span class="req">*</span></label>
                <input type="text" id="title" name="title" class="form-control<?= has_error('title') ?>" maxlength="150" minlength="5" required
                       value="<?= e(old('title', $src['title'] ?? '')) ?>" placeholder="Ex. : Lampadaire éteint devant le n° 12">
                <?= field_error('title') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Description détaillée <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-control<?= has_error('description') ?>" rows="6" maxlength="3000" minlength="15" required data-counter
                          placeholder="Depuis quand ? Quelle gravité ? Y a-t-il un danger ?"><?= e(old('description', $src['description'] ?? '')) ?></textarea>
                <?= field_error('description') ?>
            </div>

            <p class="form-section-title"><?= icon('map-pin') ?> 3. Localisation</p>
            <?php partial('location-fields', [
                'location' => old('location', $complaint['location'] ?? ''),
                'lat'      => old('latitude', $complaint['latitude'] ?? ''),
                'lng'      => old('longitude', $complaint['longitude'] ?? ''),
            ]); ?>
        </div>
    </div>

    <aside class="stack">
        <div class="card reveal" data-delay="100">
            <div class="card-body">
                <p class="form-section-title" style="margin-top:0"><?= icon('camera') ?> 4. Photo</p>
                <?php partial('photo-upload', ['name' => 'photo', 'label' => 'Photo du problème (recommandée)', 'current' => $complaint['photo'] ?? ($draft['photo'] ?? null), 'removable' => $isEdit]); ?>
                <div class="info-banner">
                    <?= icon('info') ?>
                    <p>Une photo nette aide les agents à évaluer rapidement l'intervention. Évitez de photographier des personnes.</p>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <span class="btn-label"><?= $isEdit ? 'Enregistrer les modifications' : 'Envoyer ma réclamation' ?></span> <?= icon('send') ?>
                </button>
                <a href="<?= url($isEdit ? '/citoyen/reclamations/' . $complaint['id'] : '/citoyen/reclamations') ?>" class="btn btn-ghost btn-block mt-1">Annuler</a>
            </div>
        </div>
    </aside>
</form>
