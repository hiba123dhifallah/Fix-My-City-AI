<?php
/** Image envoyée ou visuel de remplacement. Variables : $src, $alt, $iconName, $class */
?>
<?php if (!empty($src)): ?>
    <a href="<?= e(upload_url($src)) ?>" class="photo-frame <?= e($class ?? '') ?>" data-lightbox>
        <img src="<?= e(upload_url($src)) ?>" alt="<?= e($alt ?? '') ?>" loading="lazy">
    </a>
<?php else: ?>
    <div class="photo-frame photo-placeholder <?= e($class ?? '') ?>">
        <?= icon($iconName ?? 'image') ?>
        <span>Aucune photo</span>
    </div>
<?php endif; ?>
