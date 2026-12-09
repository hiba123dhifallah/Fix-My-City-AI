<?php
/** Champs du formulaire d'association (inscription et modification). Variable : $association */
$val = static fn (string $key) => old($key, $association[$key] ?? '');
?>
<div class="form-row">
    <div class="form-group">
        <label class="form-label" for="name">Nom de l'association <span class="req">*</span></label>
        <input type="text" id="name" name="name" class="form-control<?= has_error('name') ?>" required minlength="3" maxlength="150" value="<?= e($val('name')) ?>">
        <?= field_error('name') ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="domain">Domaine d'action <span class="req">*</span></label>
        <input type="text" id="domain" name="domain" class="form-control<?= has_error('domain') ?>" required maxlength="100" list="domains" value="<?= e($val('domain')) ?>" placeholder="Ex. : Environnement">
        <datalist id="domains"><option value="Environnement"><option value="Solidarité"><option value="Culture et jeunesse"><option value="Sport"><option value="Santé"><option value="Éducation"></datalist>
        <?= field_error('domain') ?>
    </div>
</div>
<div class="form-group">
    <label class="form-label" for="description">Présentation <span class="req">*</span></label>
    <textarea id="description" name="description" class="form-control<?= has_error('description') ?>" rows="5" required minlength="30" maxlength="5000" data-counter
              placeholder="Mission, actions principales, public concerné…"><?= e($val('description')) ?></textarea>
    <?= field_error('description') ?>
</div>
<div class="form-group">
    <label class="form-label" for="address">Adresse <span class="req">*</span></label>
    <input type="text" id="address" name="address" class="form-control<?= has_error('address') ?>" required maxlength="255" value="<?= e($val('address')) ?>">
    <?= field_error('address') ?>
</div>
<div class="form-row-3">
    <div class="form-group">
        <label class="form-label" for="phone">Téléphone <span class="req">*</span></label>
        <input type="tel" id="phone" name="phone" class="form-control<?= has_error('phone') ?>" required value="<?= e($val('phone')) ?>">
        <?= field_error('phone') ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="email">E-mail <span class="req">*</span></label>
        <input type="email" id="email" name="email" class="form-control<?= has_error('email') ?>" required maxlength="150" value="<?= e($val('email')) ?>">
        <?= field_error('email') ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="founded_date">Date de création</label>
        <input type="date" id="founded_date" name="founded_date" class="form-control<?= has_error('founded_date') ?>" max="<?= date('Y-m-d') ?>" value="<?= e($val('founded_date')) ?>">
        <?= field_error('founded_date') ?>
    </div>
</div>
