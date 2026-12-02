<?php
$isEdit = $user !== null;
$val = static fn (string $key, $default = '') => old($key, $user[$key] ?? $default);
$active = $isEdit ? (bool) (int) $user['is_active'] : true;
?>
<nav class="breadcrumb"><a href="<?= url('/administrateur/utilisateurs') ?>">Utilisateurs</a> <?= icon('chevron-right') ?> <span><?= $isEdit ? 'Modifier' : 'Créer' ?></span></nav>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? e($user['full_name']) : 'Nouvel utilisateur' ?></h1>
        <p><?= $isEdit ? 'Modifiez les informations et le rôle du compte.' : 'Créez un compte citoyen, agent municipal ou administrateur.' ?></p>
    </div>
</div>

<form action="<?= url($isEdit ? '/administrateur/utilisateurs/' . $user['id'] . '/modifier' : '/administrateur/utilisateurs/creer') ?>" method="post" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="full_name">Nom complet <span class="req">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control<?= has_error('full_name') ?>" required minlength="3" maxlength="120" value="<?= e($val('full_name')) ?>">
                    <?= field_error('full_name') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Adresse e-mail <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="form-control<?= has_error('email') ?>" required maxlength="150" value="<?= e($val('email')) ?>">
                    <?= field_error('email') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="phone">Téléphone</label>
                    <input type="tel" id="phone" name="phone" class="form-control<?= has_error('phone') ?>" value="<?= e($val('phone')) ?>">
                    <?= field_error('phone') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="address">Adresse</label>
                    <input type="text" id="address" name="address" class="form-control<?= has_error('address') ?>" maxlength="255" value="<?= e($val('address')) ?>">
                    <?= field_error('address') ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Mot de passe <?= $isEdit ? '<small class="text-muted">(laisser vide pour ne pas changer)</small>' : '<span class="req">*</span>' ?></label>
                <div class="input-icon password-field">
                    <?= icon('lock') ?>
                    <input type="password" id="password" name="password" class="form-control<?= has_error('password') ?>" <?= $isEdit ? '' : 'required' ?> minlength="8" data-strength autocomplete="new-password">
                    <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
                </div>
                <?= field_error('password') ?>
                <p class="form-hint">8 caractères minimum avec majuscule, minuscule et chiffre.</p>
            </div>
        </div>
    </div>
    <aside class="stack">
        <div class="card">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="role">Rôle <span class="req">*</span></label>
                    <select id="role" name="role" class="form-control<?= has_error('role') ?>" data-status-select>
                        <?php foreach (status_options('role') as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= selected($value, $val('role', 'citizen')) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('role') ?>
                </div>
                <div class="form-group" data-show-for="agent">
                    <label class="form-label" for="department_id">Service municipal</label>
                    <select id="department_id" name="department_id" class="form-control<?= has_error('department_id') ?>">
                        <option value="">— Aucun service —</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $val('department_id')) ?>><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('department_id') ?>
                    <p class="form-hint">L'agent verra les réclamations de ce service.</p>
                </div>
                <label class="checkbox mb-2"><input type="checkbox" name="is_active" value="1" <?= checked($active) ?>> <span>Compte actif</span></label>
                <button type="submit" class="btn btn-primary btn-block"><span class="btn-label"><?= $isEdit ? 'Enregistrer' : 'Créer le compte' ?></span></button>
                <a href="<?= url('/administrateur/utilisateurs') ?>" class="btn btn-ghost btn-block mt-1">Annuler</a>
            </div>
        </div>
    </aside>
</form>
