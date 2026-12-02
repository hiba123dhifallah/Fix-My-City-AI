<div class="auth-header">
    <h1>Connexion</h1>
    <p>Heureux de vous revoir ! Connectez-vous pour accéder à votre espace.</p>
</div>

<form action="<?= url('/connexion') ?>" method="post" class="form" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="form-group">
        <label class="form-label" for="email">Adresse e-mail</label>
        <div class="input-icon">
            <?= icon('mail') ?>
            <input type="email" id="email" name="email" class="form-control<?= has_error('email') ?>" value="<?= e(old('email')) ?>"
                   placeholder="vous@exemple.com" autocomplete="email" required autofocus>
        </div>
        <?= field_error('email') ?>
    </div>

    <div class="form-group">
        <div class="label-row">
            <label class="form-label" for="password">Mot de passe</label>
            <a href="<?= url('/mot-de-passe-oublie') ?>" class="small-link">Mot de passe oublié ?</a>
        </div>
        <div class="input-icon password-field">
            <?= icon('lock') ?>
            <input type="password" id="password" name="password" class="form-control<?= has_error('password') ?>"
                   placeholder="Votre mot de passe" autocomplete="current-password" required>
            <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
        </div>
        <?= field_error('password') ?>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg">
        <span class="btn-label">Se connecter</span> <?= icon('arrow-right') ?>
    </button>
</form>

<p class="auth-switch">Pas encore de compte ? <a href="<?= url('/inscription') ?>">Créer un compte citoyen</a></p>

<?php if (APP_ENV === 'development'): ?>
    <details class="demo-accounts">
        <summary><?= icon('info') ?> Comptes de démonstration</summary>
        <ul>
            <li><button type="button" data-demo-login="admin@fixmycity.local" data-demo-pass="Admin@2026"><strong>Administrateur</strong> admin@fixmycity.local</button></li>
            <li><button type="button" data-demo-login="agent@fixmycity.local" data-demo-pass="Agent@2026"><strong>Agent (voirie)</strong> agent@fixmycity.local</button></li>
            <li><button type="button" data-demo-login="citoyen@fixmycity.local" data-demo-pass="Citoyen@2026"><strong>Citoyen</strong> citoyen@fixmycity.local</button></li>
        </ul>
        <small>Visible uniquement en mode développement (APP_ENV).</small>
    </details>
<?php endif; ?>
