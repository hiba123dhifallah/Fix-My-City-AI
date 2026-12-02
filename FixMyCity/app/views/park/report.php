<?php
$issueIcons = ['damaged_tree' => 'tree', 'damaged_plants' => 'leaf', 'broken_bench' => 'tool', 'irrigation' => 'droplet', 'playground' => 'users', 'cleanliness' => 'sparkles', 'garden_degradation' => 'alert', 'other' => 'more'];
$currentType = old('issue_type', $_GET['type'] ?? '');
?>
<nav class="breadcrumb"><a href="<?= url('/parcs') ?>">Parcs et jardins</a> <?= icon('chevron-right') ?> <span>Signaler</span></nav>
<div class="page-header">
    <div>
        <h1>Signaler un problème dans un parc</h1>
        <p>Votre signalement sera transmis au service des espaces verts.</p>
    </div>
</div>

<form action="<?= url('/parcs/signaler') ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="card reveal">
        <div class="card-body">
            <p class="form-section-title"><?= icon('layers') ?> Type de problème</p>
            <div class="choice-grid<?= has_error('issue_type') ?>">
                <?php $first = true; foreach (type_options('park_issue') as $key => $label): ?>
                    <div class="choice">
                        <input type="radio" name="issue_type" id="type-<?= e($key) ?>" value="<?= e($key) ?>" <?= checked($currentType === $key) ?> <?= $first ? 'required' : '' ?>>
                        <label for="type-<?= e($key) ?>"><?= icon($issueIcons[$key]) ?><?= e($label) ?></label>
                    </div>
                <?php $first = false; endforeach; ?>
            </div>
            <?= field_error('issue_type') ?>

            <p class="form-section-title"><?= icon('file') ?> Détails</p>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="park_name">Parc ou jardin <span class="req">*</span></label>
                    <input type="text" id="park_name" name="park_name" class="form-control<?= has_error('park_name') ?>" required minlength="3" maxlength="150" value="<?= e(old('park_name')) ?>" placeholder="Ex. : Parc de la Ligue Arabe">
                    <?= field_error('park_name') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="title">Titre <span class="req">*</span></label>
                    <input type="text" id="title" name="title" class="form-control<?= has_error('title') ?>" required minlength="5" maxlength="150" value="<?= e(old('title')) ?>" placeholder="Ex. : Branche cassée au-dessus de l'allée">
                    <?= field_error('title') ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Description <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-control<?= has_error('description') ?>" rows="5" required minlength="15" maxlength="3000" data-counter><?= e(old('description')) ?></textarea>
                <?= field_error('description') ?>
            </div>
            <?php partial('location-fields', [
                'location' => old('location'), 'lat' => old('latitude'), 'lng' => old('longitude'),
                'label' => 'Emplacement précis dans le parc', 'placeholder' => 'Ex. : allée principale, près de la fontaine',
            ]); ?>
        </div>
    </div>
    <aside class="stack">
        <div class="card reveal" data-delay="100">
            <div class="card-body">
                <?php partial('photo-upload', ['name' => 'photo', 'label' => 'Photo (recommandée)']); ?>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label">Envoyer le signalement</span> <?= icon('send') ?></button>
                <a href="<?= url('/parcs') ?>" class="btn btn-ghost btn-block mt-1">Annuler</a>
            </div>
        </div>
    </aside>
</form>
