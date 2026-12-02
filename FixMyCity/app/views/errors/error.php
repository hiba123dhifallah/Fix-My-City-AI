<section class="error-page container">
    <div class="error-card reveal">
        <span class="error-code"><?= (int) $code ?></span>
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <?php if (!empty($details)): ?>
            <pre class="error-details"><?= e($details) ?></pre>
        <?php endif; ?>
        <div class="error-actions">
            <a href="<?= url('/') ?>" class="btn btn-primary"><?= icon('home') ?> Retour à l'accueil</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= url(dashboard_path()) ?>" class="btn btn-outline"><?= icon('grid') ?> Mon espace</a>
            <?php endif; ?>
        </div>
    </div>
</section>
