<?php
/**
 * Zone d'envoi d'image avec glisser-déposer et prévisualisation.
 * Variables : $name, $label, $current (chemin existant), $hint, $removable
 */
$current = $current ?? null;
?>
<div class="form-group">
    <label class="form-label" for="<?= e($name) ?>"><?= e($label ?? 'Photo') ?></label>
    <label class="upload-zone<?= has_error($name) ?> <?= $current ? 'has-preview' : '' ?>" data-upload-zone>
        <input type="file" name="<?= e($name) ?>" id="<?= e($name) ?>" accept="image/jpeg,image/png,image/webp" data-preview>
        <img class="upload-preview" src="<?= $current ? e(upload_url($current)) : '' ?>" alt="Aperçu de l'image" <?= $current ? '' : 'hidden' ?>>
        <span class="upload-placeholder">
            <?= icon('camera') ?>
            <strong>Cliquez ou glissez une photo ici</strong>
            <small><?= e($hint ?? 'JPG, PNG ou WEBP — 3 Mo maximum') ?></small>
        </span>
        <span class="upload-change"><?= icon('upload') ?> Changer l'image</span>
    </label>
    <?= field_error($name) ?>
    <?php if ($current && !empty($removable)): ?>
        <label class="checkbox mt-1"><input type="checkbox" name="remove_photo" value="1"> Supprimer la photo actuelle</label>
    <?php endif; ?>
</div>
