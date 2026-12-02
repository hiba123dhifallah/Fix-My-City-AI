<div class="page-header">
    <div>
        <h1>Paramètres</h1>
        <p>Informations de contact et liens affichés sur le site public.</p>
    </div>
</div>

<form action="<?= url('/administrateur/parametres') ?>" method="post" class="detail-grid" novalidate data-loading>
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-header"><h2><?= icon('settings') ?> Informations de la plateforme</h2></div>
        <div class="card-body">
            <?php foreach ($keys as $key => $label): ?>
                <div class="form-group">
                    <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                    <?php if ($key === 'about_text'): ?>
                        <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" class="form-control<?= has_error($key) ?>" rows="3" maxlength="1000"><?= e(old($key, $values[$key] ?? '')) ?></textarea>
                    <?php else: ?>
                        <input type="<?= $key === 'contact_email' ? 'email' : 'text' ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" class="form-control<?= has_error($key) ?>" maxlength="1000" value="<?= e(old($key, $values[$key] ?? '')) ?>">
                    <?php endif; ?>
                    <?= field_error($key) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <aside class="stack">
        <div class="card">
            <div class="card-header"><h3><?= icon('info') ?> Configuration technique</h3></div>
            <div class="card-body">
                <ul class="kv">
                    <li><span>Environnement</span><strong><?= e(APP_ENV) ?></strong></li>
                    <li><span>Version PHP</span><strong><?= e(PHP_VERSION) ?></strong></li>
                    <li><span>Base de données</span><strong><?= e(DB_NAME) ?></strong></li>
                    <li><span>Taille max. des images</span><strong><?= (int) (MAX_UPLOAD_SIZE / 1048576) ?> Mo</strong></li>
                    <li><span>Annulation réservation</span><strong><?= (int) RESERVATION_CANCEL_HOURS ?> h avant</strong></li>
                </ul>
                <p class="form-hint">Ces valeurs se modifient dans <code>config/config.php</code>.</p>
                <button type="submit" class="btn btn-primary btn-block mt-2"><span class="btn-label">Enregistrer les paramètres</span></button>
            </div>
        </div>
    </aside>
</form>
