<?php
/**
 * Champ adresse + carte pour placer un repère (coordonnées optionnelles).
 * Variables : $location, $lat, $lng, $label, $placeholder
 */
?>
<div class="form-group">
    <label class="form-label" for="location"><?= e($label ?? 'Adresse ou emplacement') ?> <span class="req">*</span></label>
    <div class="input-icon">
        <?= icon('map-pin') ?>
        <input type="text" name="location" id="location" class="form-control<?= has_error('location') ?>" maxlength="255" required
               value="<?= e($location ?? '') ?>" placeholder="<?= e($placeholder ?? 'Ex. : 12 rue des Écoles, devant la pharmacie') ?>">
    </div>
    <?= field_error('location') ?>
</div>
<div class="form-group">
    <div class="map-picker-head">
        <span class="form-label">Position sur la carte <small class="text-muted">(facultatif)</small></span>
        <button type="button" class="btn btn-ghost btn-sm" data-geolocate><?= icon('map-pin') ?> Ma position</button>
    </div>
    <div class="map map-picker" id="map-picker" data-map-picker
         data-lat="<?= e($lat ?? '') ?>" data-lng="<?= e($lng ?? '') ?>">
        <p class="map-fallback"><?= icon('globe') ?> La carte nécessite une connexion Internet. Vous pouvez simplement saisir l'adresse ci-dessus.</p>
    </div>
    <input type="hidden" name="latitude" id="latitude" value="<?= e($lat ?? '') ?>">
    <input type="hidden" name="longitude" id="longitude" value="<?= e($lng ?? '') ?>">
    <p class="form-hint">Cliquez sur la carte pour placer un repère précis.</p>
</div>
