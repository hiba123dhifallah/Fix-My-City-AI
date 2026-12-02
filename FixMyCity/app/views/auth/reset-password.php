<div class="auth-header">
    <div class="auth-icon"><?= icon('shield') ?></div>
    <h1>Nouveau mot de passe</h1>
    <p>Choisissez un mot de passe sécurisé pour votre compte.</p>
</div>

<form action="<?= url('/reinitialiser-mot-de-passe') ?>" method="post" class="form" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="form-group">
        <label class="form-label" for="password">Nouveau mot de passe</label>
        <div class="input-icon password-field">
            <?= icon('lock') ?>
            <input type="password" id="password" name="password" class="form-control<?= has_error('password') ?>" minlength="8" required data-strength autocomplete="new-password">
            <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
        </div>
        <div class="strength" aria-hidden="true"><span class="strength-bar"></span></div>
        <small class="strength-label form-hint">Majuscule, minuscule et chiffre requis.</small>
        <?= field_error('password') ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="password_confirmation">Confirmation</label>
        <div class="input-icon password-field">
            <?= icon('lock') ?>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control<?= has_error('password_confirmation') ?>" required data-match="password" autocomplete="new-password">
            <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
        </div>
        <?= field_error('password_confirmation') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label">Enregistrer</span> <?= icon('check') ?></button>
</form>
