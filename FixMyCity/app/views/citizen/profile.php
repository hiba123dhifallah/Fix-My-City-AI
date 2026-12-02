<div class="page-header">
    <div>
        <h1>Mon profil</h1>
        <p>Gérez vos informations personnelles et la sécurité de votre compte.</p>
    </div>
</div>

<div class="detail-grid">
    <div class="stack">
        <div class="card reveal">
            <div class="card-header"><h2><?= icon('user') ?> Informations personnelles</h2></div>
            <div class="card-body">
                <form action="<?= url('/profil') ?>" method="post" novalidate data-validate data-loading>
                    <?= csrf_field() ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="full_name">Nom complet <span class="req">*</span></label>
                            <input type="text" id="full_name" name="full_name" class="form-control<?= has_error('full_name') ?>" value="<?= e(old('full_name', $user['full_name'])) ?>" minlength="3" maxlength="120" required>
                            <?= field_error('full_name') ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Adresse e-mail <span class="req">*</span></label>
                            <input type="email" id="email" name="email" class="form-control<?= has_error('email') ?>" value="<?= e(old('email', $user['email'])) ?>" required>
                            <?= field_error('email') ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="phone">Téléphone <span class="req">*</span></label>
                            <input type="tel" id="phone" name="phone" class="form-control<?= has_error('phone') ?>" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" required>
                            <?= field_error('phone') ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="address">Adresse <span class="req">*</span></label>
                            <input type="text" id="address" name="address" class="form-control<?= has_error('address') ?>" value="<?= e(old('address', $user['address'] ?? '')) ?>" minlength="5" required>
                            <?= field_error('address') ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><span class="btn-label">Enregistrer</span> <?= icon('check') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h2><?= icon('lock') ?> Changer le mot de passe</h2></div>
            <div class="card-body">
                <form action="<?= url('/profil/mot-de-passe') ?>" method="post" novalidate data-validate data-loading>
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="current_password">Mot de passe actuel</label>
                        <div class="input-icon password-field">
                            <?= icon('lock') ?>
                            <input type="password" id="current_password" name="current_password" class="form-control<?= has_error('current_password') ?>" required autocomplete="current-password">
                            <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
                        </div>
                        <?= field_error('current_password') ?>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Nouveau mot de passe</label>
                            <div class="input-icon password-field">
                                <?= icon('lock') ?>
                                <input type="password" id="password" name="password" class="form-control<?= has_error('password') ?>" minlength="8" required data-strength autocomplete="new-password">
                                <button type="button" class="toggle-password" aria-label="Afficher le mot de passe" data-toggle-password><?= icon('eye') ?></button>
                            </div>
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
                    </div>
                    <p class="form-hint">Au moins 8 caractères, dont une majuscule, une minuscule et un chiffre.</p>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-secondary"><span class="btn-label">Mettre à jour le mot de passe</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <aside class="stack">
        <div class="card profile-card reveal">
            <div class="card-body">
                <span class="avatar avatar-lg"><?= e(initials($user['full_name'])) ?></span>
                <h2><?= e($user['full_name']) ?></h2>
                <?= status_badge('role', $user['role']) ?>
                <ul class="info-list mt-2">
                    <li><?= icon('mail') ?><div><span>E-mail</span><?= e($user['email']) ?></div></li>
                    <?php if ($department): ?><li><?= icon('building') ?><div><span>Service</span><?= e($department['name']) ?></div></li><?php endif; ?>
                    <li><?= icon('calendar') ?><div><span>Membre depuis</span><?= e(format_date($user['created_at'])) ?></div></li>
                    <li><?= icon('clock') ?><div><span>Dernière connexion</span><?= e(format_date($user['last_login_at'], true)) ?></div></li>
                </ul>
            </div>
        </div>
        <?php if ($user['role'] === 'citizen'): ?>
            <div class="card reveal">
                <div class="card-header"><h3><?= icon('heart') ?> Association</h3></div>
                <div class="card-body">
                    <?php if ($association): ?>
                        <p><strong><?= e($association['name']) ?></strong><br><?= status_badge('association', $association['status']) ?></p>
                        <a href="<?= url('/associations/mon-espace') ?>" class="btn btn-outline btn-sm btn-block">Gérer mon association</a>
                    <?php else: ?>
                        <p class="text-muted">Vous représentez une association locale ? Inscrivez-la pour publier ses activités et ses campagnes de dons.</p>
                        <a href="<?= url('/associations/inscription') ?>" class="btn btn-outline btn-sm btn-block"><?= icon('plus') ?> Inscrire une association</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </aside>
</div>
