<?php
$ev = $event;
$isEdit = $ev !== null;
$val = static fn (string $key, $default = '') => old($key, $ev[$key] ?? $default);
?>
<nav class="breadcrumb"><a href="<?= url('/administrateur/evenements') ?>">Événements</a> <?= icon('chevron-right') ?> <span><?= $isEdit ? 'Modifier' : 'Créer' ?></span></nav>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? "Modifier l'événement" : 'Nouvel événement' ?></h1>
        <?php if ($isEdit): ?><p><?= (int) ($reserved ?? 0) ?> place(s) déjà réservée(s) : la capacité ne peut pas descendre en dessous.</p><?php endif; ?>
    </div>
</div>

<form action="<?= url($isEdit ? '/administrateur/evenements/' . $ev['id'] . '/modifier' : '/administrateur/evenements/creer') ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-body">
            <div class="form-group">
                <label class="form-label" for="title">Titre <span class="req">*</span></label>
                <input type="text" id="title" name="title" class="form-control<?= has_error('title') ?>" required minlength="5" maxlength="150" value="<?= e($val('title')) ?>">
                <?= field_error('title') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Description <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-control<?= has_error('description') ?>" rows="6" required minlength="20" maxlength="5000" data-counter><?= e($val('description')) ?></textarea>
                <?= field_error('description') ?>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="category">Catégorie <span class="req">*</span></label>
                    <select id="category" name="category" class="form-control<?= has_error('category') ?>" required>
                        <?php foreach (type_options('event_category') as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= selected($value, $val('category')) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="location">Lieu <span class="req">*</span></label>
                    <input type="text" id="location" name="location" class="form-control<?= has_error('location') ?>" required maxlength="255" value="<?= e($val('location')) ?>">
                    <?= field_error('location') ?>
                </div>
            </div>
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label" for="event_date">Date <span class="req">*</span></label>
                    <input type="date" id="event_date" name="event_date" class="form-control<?= has_error('event_date') ?>" required value="<?= e($val('event_date')) ?>">
                    <?= field_error('event_date') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="event_time">Heure de début <span class="req">*</span></label>
                    <input type="time" id="event_time" name="event_time" class="form-control<?= has_error('event_time') ?>" required value="<?= e(substr($val('event_time'), 0, 5)) ?>">
                    <?= field_error('event_time') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="end_time">Heure de fin</label>
                    <input type="time" id="end_time" name="end_time" class="form-control<?= has_error('end_time') ?>" value="<?= e(substr((string) $val('end_time'), 0, 5)) ?>">
                    <?= field_error('end_time') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="organizer">Organisateur <span class="req">*</span></label>
                    <input type="text" id="organizer" name="organizer" class="form-control<?= has_error('organizer') ?>" required maxlength="150" value="<?= e($val('organizer')) ?>">
                    <?= field_error('organizer') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="association_id">Association partenaire</label>
                    <select id="association_id" name="association_id" class="form-control">
                        <option value="">— Aucune —</option>
                        <?php foreach ($associations as $a): ?>
                            <option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], $val('association_id')) ?>><?= e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <aside class="stack">
        <div class="card">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="capacity">Capacité maximale <span class="req">*</span></label>
                    <input type="number" id="capacity" name="capacity" class="form-control<?= has_error('capacity') ?>" required min="1" max="100000" value="<?= e($val('capacity')) ?>">
                    <?= field_error('capacity') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="status">Statut</label>
                    <select id="status" name="status" class="form-control">
                        <?php foreach (status_options('event') as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= selected($value, $val('status', 'published')) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="checkbox mb-2">
                    <input type="checkbox" name="requires_approval" value="1" <?= checked((bool) (int) old('requires_approval', $ev['requires_approval'] ?? 0)) ?>>
                    <span>Les réservations doivent être validées</span>
                </label>
                <?php partial('photo-upload', ['name' => 'image', 'label' => "Image de l'événement", 'current' => $ev['image'] ?? null]); ?>
                <button type="submit" class="btn btn-primary btn-block"><span class="btn-label"><?= $isEdit ? 'Enregistrer' : "Créer l'événement" ?></span></button>
                <a href="<?= url('/administrateur/evenements') ?>" class="btn btn-ghost btn-block mt-1">Annuler</a>
            </div>
        </div>
    </aside>
</form>
