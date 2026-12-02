<?php
$isEdit = $campaign !== null;
$val = static fn (string $key, $default = '') => old($key, $campaign[$key] ?? $default);
?>
<nav class="breadcrumb"><a href="<?= url('/associations/mon-espace') ?>">Mon association</a> <?= icon('chevron-right') ?> <span><?= $isEdit ? 'Modifier la campagne' : 'Nouvelle campagne' ?></span></nav>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Modifier la campagne' : 'Nouvelle campagne de dons' ?></h1>
        <p>Pour <?= e($association['name']) ?>. Les contributions sont enregistrées comme promesses de dons.</p>
    </div>
</div>

<form action="<?= url($isEdit ? '/donations/' . $campaign['id'] . '/modifier' : '/donations/creer') ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="card reveal">
        <div class="card-body">
            <div class="form-group">
                <label class="form-label" for="title">Titre <span class="req">*</span></label>
                <input type="text" id="title" name="title" class="form-control<?= has_error('title') ?>" required minlength="5" maxlength="150" value="<?= e($val('title')) ?>">
                <?= field_error('title') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Description du projet <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-control<?= has_error('description') ?>" rows="7" required minlength="30" maxlength="5000" data-counter><?= e($val('description')) ?></textarea>
                <?= field_error('description') ?>
            </div>
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label" for="goal_amount">Objectif (<?= e(CURRENCY) ?>) <span class="req">*</span></label>
                    <input type="number" id="goal_amount" name="goal_amount" class="form-control<?= has_error('goal_amount') ?>" required min="100" step="0.01" value="<?= e($val('goal_amount')) ?>">
                    <?= field_error('goal_amount') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="start_date">Début <span class="req">*</span></label>
                    <input type="date" id="start_date" name="start_date" class="form-control<?= has_error('start_date') ?>" required value="<?= e($val('start_date', date('Y-m-d'))) ?>">
                    <?= field_error('start_date') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="end_date">Fin <span class="req">*</span></label>
                    <input type="date" id="end_date" name="end_date" class="form-control<?= has_error('end_date') ?>" required value="<?= e($val('end_date')) ?>">
                    <?= field_error('end_date') ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="status">Statut</label>
                <select id="status" name="status" class="form-control">
                    <?php foreach (['draft' => 'Brouillon (non visible)', 'active' => 'En cours (visible)', 'completed' => 'Terminée'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= selected($value, $val('status', 'active')) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <aside class="stack">
        <div class="card reveal" data-delay="100">
            <div class="card-body">
                <?php partial('photo-upload', ['name' => 'image', 'label' => 'Image de la campagne', 'current' => $campaign['image'] ?? null]); ?>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label"><?= $isEdit ? 'Enregistrer' : 'Lancer la campagne' ?></span></button>
                <a href="<?= url('/associations/mon-espace') ?>" class="btn btn-ghost btn-block mt-1">Annuler</a>
            </div>
        </div>
    </aside>
</form>
