<?php
/** Layout public : barre de navigation + contenu + pied de page. */
$layoutName = 'public';
require __DIR__ . '/header.php';
require __DIR__ . '/navbar.php';
?>
<main id="main" class="public-main">
    <?php if (!empty($fullWidth)): ?>
        <?= $content ?>
    <?php else: ?>
        <div class="page-content"><div class="container"><?= $content ?></div></div>
    <?php endif; ?>
</main>
<?php
require __DIR__ . '/site-footer.php';
require __DIR__ . '/footer.php';
