<div class="auth-header">
    <div class="auth-icon"><?= icon('lock') ?></div>
    <h1>Mot de passe oublié</h1>
    <p>Indiquez votre adresse e-mail : nous générerons un lien pour choisir un nouveau mot de passe.</p>
</div>

<?php if (!empty($resetLink)): ?>
    <div class="alert alert-info">
        <?= icon('info') ?>
        <div>
            <strong>Mode développement</strong>
            <p>Aucun serveur d'e-mail n'est configuré. Voici le lien qui aurait été envoyé (valable 1 heure) :</p>
            <a href="<?= e($resetLink) ?>" class="break-all"><?= e($resetLink) ?></a>
        </div>
    </div>
<?php endif; ?>

<form action="<?= url('/mot-de-passe-oublie') ?>" method="post" class="form" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="form-group">
        <label class="form-label" for="email">Adresse e-mail</label>
        <div class="input-icon">
            <?= icon('mail') ?>
            <input type="email" id="email" name="email" class="form-control<?= has_error('email') ?>" value="<?= e(old('email')) ?>"
                   placeholder="vous@exemple.com" required autofocus>
        </div>
        <?= field_error('email') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label">Générer le lien</span> <?= icon('send') ?></button>
</form>

<p class="auth-switch"><a href="<?= url('/connexion') ?>"><?= icon('arrow-left') ?> Retour à la connexion</a></p>
