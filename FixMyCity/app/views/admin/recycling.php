<div class="page-header">
    <div>
        <h1>Recyclage</h1>
        <p>Points de collecte et campagnes de recyclage de la ville.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/agent/campagnes') ?>" class="btn btn-outline"><?= icon('calendar') ?> Gérer les campagnes</a>
        <a href="<?= url('/administrateur/categories#tri') ?>" class="btn btn-outline"><?= icon('layers') ?> Catégories de tri</a>
        <button type="button" class="btn btn-primary" data-modal-open="point-modal" data-fill='{"is_active":1}' data-title="Nouveau point de collecte"><?= icon('plus') ?> Point de collecte</button>
    </div>
</div>

<div class="section-title" style="margin-top:0"><h2><?= icon('map-pin') ?> Points de collecte</h2></div>
<?php if (!$points): ?>
    <?php partial('empty-state', ['message' => 'Aucun point de collecte', 'iconName' => 'map-pin']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Point de collecte</th><th>Déchets acceptés</th><th>Horaires</th><th>Coordonnées</th><th>État</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($points as $p): ?>
                <tr>
                    <td class="td-main"><strong class="cell-main"><?= e($p['name']) ?></strong><span class="cell-sub"><?= e($p['address']) ?></span></td>
                    <td data-label="Déchets"><?= e($p['accepted_types']) ?></td>
                    <td data-label="Horaires"><?= e($p['opening_hours']) ?></td>
                    <td data-label="Coordonnées"><?= $p['latitude'] !== null ? e(round((float) $p['latitude'], 4) . ', ' . round((float) $p['longitude'], 4)) : '—' ?></td>
                    <td data-label="État"><?= status_badge('active', (string) (int) $p['is_active']) ?></td>
                    <td>
                        <div class="table-actions">
                            <button type="button" class="btn btn-ghost btn-sm" title="Modifier" data-modal-open="point-modal" data-title="Modifier le point de collecte"
                                    data-fill='<?= e(json_encode(array_intersect_key($p, array_flip(['id', 'name', 'address', 'accepted_types', 'opening_hours', 'description', 'latitude', 'longitude', 'is_active'])), JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
                            <form action="<?= url('/administrateur/points-de-collecte/' . $p['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer le point de collecte « <?= e($p['name']) ?> » ?" data-confirm-label="Supprimer">
                                <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="section-title"><h2><?= icon('recycle') ?> Campagnes</h2></div>
<?php if (!$campaigns): ?>
    <?php partial('empty-state', ['message' => 'Aucune campagne', 'iconName' => 'recycle']); ?>
<?php else: ?>
    <div class="card">
        <ul class="list">
            <?php foreach ($campaigns as $rc): ?>
                <li>
                    <a href="<?= url('/agent/campagnes?participants=' . $rc['id']) ?>" class="list-item">
                        <span class="mini-date"><strong><?= date('d', strtotime($rc['campaign_date'])) ?></strong><small><?= e(month_short($rc['campaign_date'])) ?></small></span>
                        <span class="list-item-body"><span class="list-item-title"><?= e($rc['title']) ?></span><span class="list-item-meta"><?= e($rc['location']) ?> · <?= (int) $rc['participants_count'] ?> participant(s) · créée par <?= e($rc['creator_name'] ?? '—') ?></span></span>
                        <?= status_badge('recycling', $rc['status']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="modal" id="point-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= url('/administrateur/points-de-collecte') ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal-header"><h3>Point de collecte</h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Nom <span class="req">*</span></label><input type="text" name="name" class="form-control" required minlength="3" maxlength="150"></div>
                    <div class="form-group"><label class="form-label">Adresse <span class="req">*</span></label><input type="text" name="address" class="form-control" required maxlength="255"></div>
                </div>
                <div class="form-group"><label class="form-label">Déchets acceptés (séparés par des virgules) <span class="req">*</span></label><input type="text" name="accepted_types" class="form-control" required maxlength="255" placeholder="Verre, plastique, papier"></div>
                <div class="form-group"><label class="form-label">Horaires <span class="req">*</span></label><input type="text" name="opening_hours" class="form-control" required maxlength="255" placeholder="Lun–Sam : 8h00–18h00"></div>
                <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" maxlength="2000"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Latitude</label><input type="number" step="0.0000001" min="-90" max="90" name="latitude" class="form-control" placeholder="<?= e(MAP_DEFAULT_LAT) ?>"></div>
                    <div class="form-group"><label class="form-label">Longitude</label><input type="number" step="0.0000001" min="-180" max="180" name="longitude" class="form-control" placeholder="<?= e(MAP_DEFAULT_LNG) ?>"></div>
                </div>
                <label class="checkbox"><input type="checkbox" name="is_active" value="1"> <span>Point actif (visible sur la carte)</span></label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-ghost" data-modal-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>
