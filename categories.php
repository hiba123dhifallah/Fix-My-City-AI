<?php
$iconChoices = ['road', 'lightbulb', 'sparkles', 'building', 'droplet', 'leaf', 'trash', 'tree', 'tool', 'alert', 'flag', 'more', 'package', 'file', 'recycle', 'truck'];
?>
<div class="page-header">
    <div>
        <h1>Catégories et services</h1>
        <p>Catégories de réclamations, services municipaux et catégories pédagogiques de tri.</p>
    </div>
</div>

<div class="tabs" data-tabs>
    <button type="button" class="tab active" data-tab="reclamations"><?= icon('flag') ?> Catégories de réclamations</button>
    <button type="button" class="tab" data-tab="services"><?= icon('building') ?> Services municipaux</button>
    <button type="button" class="tab" data-tab="tri"><?= icon('recycle') ?> Catégories de tri</button>
</div>

<!-- ========== Catégories de réclamations ========== -->
<section class="tab-panel active" id="reclamations">
    <div class="section-title" style="margin-top:0">
        <p class="text-muted mb-0">Chaque catégorie oriente automatiquement les réclamations vers un service.</p>
        <button type="button" class="btn btn-primary btn-sm" data-modal-open="category-modal" data-fill='{"color":"#20A875","icon":"flag"}' data-title="Nouvelle catégorie"><?= icon('plus') ?> Ajouter</button>
    </div>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Catégorie</th><th>Service associé</th><th>Réclamations</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td class="td-main">
                        <div style="display:flex;gap:.7rem;align-items:center">
                            <span class="cat-icon" style="--c: <?= e($cat['color']) ?>;width:38px;height:38px"><?= icon($cat['icon']) ?></span>
                            <div><strong class="cell-main"><?= e($cat['name']) ?></strong><span class="cell-sub"><?= e($cat['description'] ?? '') ?></span></div>
                        </div>
                    </td>
                    <td data-label="Service"><?= e($cat['department_name'] ?? '—') ?></td>
                    <td data-label="Réclamations"><strong><?= (int) $cat['complaints_count'] ?></strong></td>
                    <td>
                        <div class="table-actions">
                            <button type="button" class="btn btn-ghost btn-sm" title="Modifier" data-modal-open="category-modal" data-title="Modifier la catégorie"
                                    data-fill='<?= e(json_encode(['id' => $cat['id'], 'name' => $cat['name'], 'description' => $cat['description'], 'icon' => $cat['icon'], 'color' => $cat['color'], 'department_id' => $cat['department_id']], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
                            <form action="<?= url('/administrateur/categories/' . $cat['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer la catégorie « <?= e($cat['name']) ?> » ? (impossible si des réclamations l'utilisent)" data-confirm-label="Supprimer">
                                <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ========== Services municipaux ========== -->
<section class="tab-panel" id="services">
    <div class="section-title" style="margin-top:0">
        <p class="text-muted mb-0">Les agents sont rattachés à un service et traitent ses réclamations.</p>
        <button type="button" class="btn btn-primary btn-sm" data-modal-open="department-modal" data-fill="{}" data-title="Nouveau service"><?= icon('plus') ?> Ajouter</button>
    </div>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Service</th><th>Contact</th><th>Agents</th><th>Réclamations</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($departments as $d): ?>
                <tr>
                    <td class="td-main"><strong class="cell-main"><?= e($d['name']) ?></strong><span class="cell-sub"><?= e($d['description'] ?? '') ?></span></td>
                    <td data-label="Contact"><?= e($d['email'] ?? '—') ?><span class="cell-sub"><?= e($d['phone'] ?? '') ?></span></td>
                    <td data-label="Agents"><?= (int) $d['agents_count'] ?></td>
                    <td data-label="Réclamations"><?= (int) $d['complaints_count'] ?></td>
                    <td>
                        <div class="table-actions">
                            <button type="button" class="btn btn-ghost btn-sm" title="Modifier" data-modal-open="department-modal" data-title="Modifier le service"
                                    data-fill='<?= e(json_encode(['id' => $d['id'], 'name' => $d['name'], 'description' => $d['description'], 'email' => $d['email'], 'phone' => $d['phone']], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
                            <form action="<?= url('/administrateur/services/' . $d['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer le service « <?= e($d['name']) ?> » ? Les agents et réclamations associés seront détachés." data-confirm-label="Supprimer">
                                <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ========== Catégories de tri ========== -->
<section class="tab-panel" id="tri">
    <div class="section-title" style="margin-top:0">
        <p class="text-muted mb-0">Contenu pédagogique affiché sur la page « Déchets et recyclage ».</p>
        <button type="button" class="btn btn-primary btn-sm" data-modal-open="waste-category-modal" data-fill='{"color":"#20A875","icon":"recycle","is_recyclable":1}' data-title="Nouvelle catégorie de tri"><?= icon('plus') ?> Ajouter</button>
    </div>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Catégorie</th><th>Bac</th><th>Recyclable</th><th>Ordre</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($wasteCategories as $wc): ?>
                <tr>
                    <td class="td-main">
                        <div style="display:flex;gap:.7rem;align-items:center">
                            <span class="cat-icon" style="--c: <?= e($wc['color']) ?>;width:38px;height:38px"><?= icon($wc['icon']) ?></span>
                            <div><strong class="cell-main"><?= e($wc['name']) ?></strong><span class="cell-sub"><?= e(excerpt($wc['items'], 70)) ?></span></div>
                        </div>
                    </td>
                    <td data-label="Bac"><?= e($wc['bin_label']) ?></td>
                    <td data-label="Recyclable"><?= (int) $wc['is_recyclable'] ? '<span class="badge badge-success">Oui</span>' : '<span class="badge badge-neutral">Non</span>' ?></td>
                    <td data-label="Ordre"><?= (int) $wc['sort_order'] ?></td>
                    <td>
                        <div class="table-actions">
                            <button type="button" class="btn btn-ghost btn-sm" title="Modifier" data-modal-open="waste-category-modal" data-title="Modifier la catégorie de tri"
                                    data-fill='<?= e(json_encode(array_intersect_key($wc, array_flip(['id', 'name', 'description', 'items', 'instructions', 'bin_label', 'color', 'icon', 'is_recyclable', 'sort_order'])), JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
                            <form action="<?= url('/administrateur/categories-dechets/' . $wc['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer la catégorie de tri « <?= e($wc['name']) ?> » ?" data-confirm-label="Supprimer">
                                <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modale catégorie -->
<div class="modal" id="category-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="post" action="<?= url('/administrateur/categories') ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal-header"><h3>Catégorie</h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Nom <span class="req">*</span></label><input type="text" name="name" class="form-control" required minlength="3" maxlength="100"></div>
                <div class="form-group"><label class="form-label">Description</label><input type="text" name="description" class="form-control" maxlength="255"></div>
                <div class="form-row-3">
                    <div class="form-group"><label class="form-label">Icône</label>
                        <select name="icon" class="form-control"><?php foreach ($iconChoices as $ic): ?><option value="<?= e($ic) ?>"><?= e($ic) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Couleur</label><input type="color" name="color" class="form-control" style="height:46px;padding:.3rem"></div>
                    <div class="form-group"><label class="form-label">Service</label>
                        <select name="department_id" class="form-control"><option value="">—</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-ghost" data-modal-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>

<!-- Modale service -->
<div class="modal" id="department-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="post" action="<?= url('/administrateur/services') ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal-header"><h3>Service</h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Nom du service <span class="req">*</span></label><input type="text" name="name" class="form-control" required minlength="3" maxlength="120"></div>
                <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3" maxlength="1000"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" maxlength="150"></div>
                    <div class="form-group"><label class="form-label">Téléphone</label><input type="tel" name="phone" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-ghost" data-modal-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>

<!-- Modale catégorie de tri -->
<div class="modal" id="waste-category-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= url('/administrateur/categories-dechets') ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal-header"><h3>Catégorie de tri</h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Nom <span class="req">*</span></label><input type="text" name="name" class="form-control" required minlength="3" maxlength="100"></div>
                    <div class="form-group"><label class="form-label">Bac / conteneur <span class="req">*</span></label><input type="text" name="bin_label" class="form-control" required maxlength="80" placeholder="Ex. : Bac jaune"></div>
                </div>
                <div class="form-group"><label class="form-label">Description <span class="req">*</span></label><textarea name="description" class="form-control" rows="2" required maxlength="2000"></textarea></div>
                <div class="form-group"><label class="form-label">Déchets concernés (séparés par des virgules) <span class="req">*</span></label><textarea name="items" class="form-control" rows="2" required maxlength="2000"></textarea></div>
                <div class="form-group"><label class="form-label">Consignes de tri (une par ligne) <span class="req">*</span></label><textarea name="instructions" class="form-control" rows="4" required maxlength="2000"></textarea></div>
                <div class="form-row-3">
                    <div class="form-group"><label class="form-label">Icône</label><select name="icon" class="form-control"><?php foreach ($iconChoices as $ic): ?><option value="<?= e($ic) ?>"><?= e($ic) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Couleur</label><input type="color" name="color" class="form-control" style="height:46px;padding:.3rem"></div>
                    <div class="form-group"><label class="form-label">Ordre d'affichage</label><input type="number" name="sort_order" class="form-control" value="0"></div>
                </div>
                <label class="checkbox"><input type="checkbox" name="is_recyclable" value="1"> <span>Déchets recyclables</span></label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-ghost" data-modal-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>
