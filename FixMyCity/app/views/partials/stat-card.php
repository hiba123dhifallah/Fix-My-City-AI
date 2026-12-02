<?php
/** Carte statistique. Variables : $value, $label, $iconName, $tone, $link (optionnel), $delay */
$tag = !empty($link) ? 'a' : 'div';
?>
<<?= $tag ?> class="stat-card reveal" data-delay="<?= (int) ($delay ?? 0) ?>"<?= !empty($link) ? ' href="' . e(url($link)) . '"' : '' ?>>
    <span class="stat-icon tone-<?= e($tone ?? 'green') ?>"><?= icon($iconName ?? 'activity') ?></span>
    <span>
        <span class="stat-value" data-count="<?= (float) $value ?>"><?= format_number($value) ?></span>
        <span class="stat-label"><?= e($label) ?></span>
    </span>
</<?= $tag ?>>
