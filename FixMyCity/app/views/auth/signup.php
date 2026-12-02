<div class="auth-header">
    <h1>Créer un compte</h1>
    <p>Rejoignez FixMyCity et participez à l'amélioration de votre ville.</p>
</div>

<form action="<?= url('/inscription') ?>" method="post" class="form" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="form-group">
        <label class="form-label" for="full_name">Nom complet <span class="req">*</span></label>
        <div class="input-icon">
            <?= icon('user') ?>
            <input type="text" id="full_name" name="full_name" class="form-control<?= has_error('full_name') ?>" value="<?= e(old('full_name')) ?>"
                   placeholder="Prénom et nom" autocomplete="name" minlength="3" maxlength="120" required>
        </div>
        <?= field_error('full_name') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label" for="email">Adresse e-mail <span class="req">*</span></label>
            <div class="input-icon">
                <?= icon('mail') ?>
                <input type="email" id="email" name="email" class="form-control<?= has_error('email') ?>" value="<?= e(old('email')) ?>"
                       placeholder="vous@exemple.com" autocomplete="email" maxlength="150" required>
            </div>
            <?= field_error('email') ?>
        </div>
        <div class="form-group">
            <label class="form-label" for="phone">Téléphone <span class="req">*</span></label>
            <div class="input-icon">
                <?= icon('phone') ?>
                <input type="tel" id="phone" name="phone" class="form-control<?= has_error('phone') ?>" value="<?= e(old('phone')) ?>"
                       placeholder="06 12 34 56 78" autocomplete="tel" pattern="\+?[0-9 .\-()]{8,20}" required>
            </div>
            <?= field_error('phone') ?>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label" for="address">Adresse <span class="req">*</span></label>
        <div class="input-icon">
            <?= icon('map-pin') ?>
            <input type="text" id="address" name="address" class="form-control<?= has_error('address') ?>" value="<?= e(old('address')) ?>"
                   placeholder="Numéro, rue, quartier" autocomplete="street-address" minlength="5" maxlength="255" required>
        </div>
        <?= field_error('address') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label" for="password">Mot de passe <span class="req">*</span></label>
            <div class="input-icon password-field">
                <?= icon('lock') ?>
                <input type="password" id="password" name="password" class="form-control<?= has_error('password') ?>"
                       placeholder="8 caractères minimum" autocomplete="new-password" minlength="8" required data-strength>
                <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
            </div>
            <div class="strength" aria-hidden="true"><span class="strength-bar"></span></div>
            <small class="strength-label form-hint">Majuscule, minuscule et chiffre requis.</small>
            <?= field_error('password') ?>
        </div>
        <div class="form-group">
            <label class="form-label" for="password_confirmation">Confirmation <span class="req">*</span></label>
            <div class="input-icon password-field">
                <?= icon('lock') ?>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control<?= has_error('password_confirmation') ?>"
                       placeholder="Répétez le mot de passe" autocomplete="new-password" required data-match="password">
                <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
            </div>
            <?= field_error('password_confirmation') ?>
        </div>
    </div>

    <label class="checkbox<?= has_error('terms') ?>">
        <input type="checkbox" name="terms" value="1" required <?= checked(old('terms') === '1') ?>>
        <span>J'accepte les <a href="<?= url('/conditions-utilisation') ?>" target="_blank">conditions d'utilisation</a> et la politique de confidentialité.</span>
    </label>
    <?= field_error('terms') ?>

    <button type="submit" class="btn btn-primary btn-block btn-lg mt-2">
        <span class="btn-label">Créer mon compte</span> <?= icon('arrow-right') ?>
    </button>
</form>

<p class="auth-switch">Déjà inscrit ? <a href="<?= url('/connexion') ?>">Se connecter</a></p>
