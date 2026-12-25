<div class="module-page module-page--collection-points">
<?php
$mapPoints = array_map(static fn ($p) => [
    'id'      => (int) $p['id'],
    'name'    => $p['name'],
    'address' => $p['address'],
    'hours'   => $p['opening_hours'],
    'lat'     => $p['latitude'] !== null ? (float) $p['latitude'] : null,
    'lng'     => $p['longitude'] !== null ? (float) $p['longitude'] : null,
], $points);
?>
<nav class="breadcrumb"><a href="<?= url('/recyclage') ?>">Déchets et recyclage</a> <?= icon('chevron-right') ?> <span>Points de collecte</span></nav>
<div class="page-header">
    <div>
        <h1>Points de collecte</h1>
        <p>Déchetteries, colonnes de tri et bornes spécialisées de la ville.</p>
    </div>
</div>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Rechercher par nom, adresse ou type de déchet (verre, piles…)" value="<?= e($q) ?>" aria-label="Rechercher">
    </div>
</form>

<?php if (!$points): ?>
    <?php partial('empty-state', ['message' => 'Aucun point de collecte trouvé', 'iconName' => 'map-pin']); ?>
<?php else: ?>
    <div class="points-layout">
        <div class="card points-list">
            <?php foreach ($points as $p): ?>
                <div class="point-card" data-point-id="<?= (int) $p['id'] ?>" tabindex="0">
                    <span class="list-icon tone-green"><?= icon('map-pin') ?></span>
                    <div>
                        <h3><?= e($p['name']) ?></h3>
                        <p><?= e($p['address']) ?></p>
                        <p><?= icon('clock') ?> <?= e($p['opening_hours']) ?></p>
                        <div class="tag-list mt-1">
                            <?php foreach (array_filter(array_map('trim', explode(',', $p['accepted_types']))) as $type): ?>
                                <span class="tag"><?= e($type) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($p['description']): ?><p class="mt-1"><?= e($p['description']) ?></p><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="map map-lg" data-points-map data-points="<?= e(json_encode($mapPoints, JSON_UNESCAPED_UNICODE)) ?>">
            <p class="map-fallback"><?= icon('globe') ?> La carte interactive nécessite une connexion Internet (OpenStreetMap). La liste reste consultable.</p>
        </div>
    </div>
<?php endif; ?>

</div>
