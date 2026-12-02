<?php
/** Pied de document : notifications toast, modale de confirmation, scripts. */
?>
<div class="toast-container" id="toasts" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <?php $icons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info']; ?>
        <div class="toast toast-<?= e($flash['type']) ?>" role="status">
            <span class="toast-icon"><?= icon($icons[$flash['type']] ?? 'info') ?></span>
            <p><?= e($flash['message']) ?></p>
            <button type="button" class="toast-close" aria-label="Fermer"><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modale de confirmation générique (suppression, actions irréversibles) -->
<div class="modal" id="confirm-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="modal-dialog modal-sm">
        <div class="modal-body text-center">
            <div class="confirm-icon"><?= icon('alert') ?></div>
            <h3 id="confirm-title">Confirmer l'action</h3>
            <p id="confirm-message">Êtes-vous sûr de vouloir continuer ?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
            <button type="button" class="btn btn-danger" id="confirm-ok">Confirmer</button>
        </div>
    </div>
</div>

<script>
    window.FMC = {
        baseUrl: <?= json_encode(BASE_URL) ?>,
        csrf: <?= json_encode(csrf_token()) ?>,
        map: { lat: <?= (float) MAP_DEFAULT_LAT ?>, lng: <?= (float) MAP_DEFAULT_LNG ?>, zoom: <?= (int) MAP_DEFAULT_ZOOM ?> },
        maxUpload: <?= (int) MAX_UPLOAD_SIZE ?>
    };
</script>
<script src="<?= asset('js/main.js') ?>"></script>
<?php if ($layoutName === 'auth'): ?>
    <script src="<?= asset('js/auth.js') ?>"></script>
<?php endif; ?>
<?php if ($layoutName === 'dashboard'): ?>
    <script src="<?= asset('js/dashboard.js') ?>"></script>
<?php endif; ?>
<script src="<?= asset('js/complaints.js') ?>"></script>
</body>
</html>
