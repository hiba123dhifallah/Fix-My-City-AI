<?php $base = has_role('admin') ? '/administrateur/dechets' : '/agent/dechets'; ?>
<div class="page-header">
    <div>
        <h1>Gestion des déchets</h1>
        <p>Signalements de dépôts sauvages, poubelles débordantes et déchets non collectés.</p>
    </div>
</div>

<div class="stats-grid">
    <?php $tones = ['pending' => 'amber', 'in_progress' => 'blue', 'resolved' => 'green', 'rejected' => 'rose']; $icons = ['pending' => 'clock', 'in_progress' => 'truck', 'resolved' => 'check-circle', 'rejected' => 'x-circle']; ?>
    <?php $i = 0; foreach (status_options('waste') as $key => $label): ?>
        <?php partial('stat-card', ['value' => $stats[$key] ?? 0, 'label' => $label, 'iconName' => $icons[$key], 'tone' => $tones[$key], 'link' => $base . '?status=' . $key, 'delay' => $i++ * 80]); ?>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Référence, lieu, description…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="type" class="form-control" aria-label="Type">
        <option value="">Tous les types</option>
        <?php foreach (type_options('waste_report') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['type']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" class="form-control" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (status_options('waste') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['status']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucun signalement de déchets', 'iconName' => 'trash']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Photo</th><th>Signalement</th><th>Citoyen</th><th>Agent</th><th>Statut</th><th>Traitement</th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $w): ?>
                                <tr>
                    <td data-label="Photo">
                        <?php if ($w['photo']): ?>
                            <a href="<?= e(upload_url($w['photo'])) ?>" class="photo-thumb" data-lightbox><img src="<?= e(upload_url($w['photo'])) ?>" alt="" loading="lazy"></a>
                        <?php else: ?><span class="photo-thumb"><?= icon('image') ?></span><?php endif; ?>
                    </td>
                    <td class="td-main">
                        <strong class="cell-main"><?= e(type_label('waste_report', $w['report_type'])) ?></strong>
                        <span class="cell-sub"><span class="ref"><?= e($w['reference']) ?></span> · <?= icon('map-pin') ?> <?= e($w['location']) ?></span>
                        <span class="cell-sub"><?= e(excerpt($w['description'], 110)) ?></span>
                        <?php if ($w['agent_note']): ?><span class="cell-sub"><?= icon('message') ?> <?= e($w['agent_note']) ?></span><?php endif; ?>
                    </td>
                    <td data-label="Citoyen"><?= e($w['citizen_name']) ?><span class="cell-sub"><?= e(format_date($w['created_at'])) ?></span></td>
                    <td data-label="Agent"><?= e($w['agent_name'] ?? '—') ?></td>
                    <td data-label="Statut"><?= status_badge('waste', $w['status']) ?></td>
                    <td data-label="Traitement">
                        <?php if ($w['can_manage']): ?>
                            <button type="button" class="btn btn-outline btn-sm" data-modal-open="waste-modal" data-title="Traiter <?= e($w['reference']) ?>"
                                    data-fill='<?= e(json_encode(['status' => $w['status'], 'agent_note' => $w['agent_note'] ?? ''])) ?>'
                                    data-form-action="<?= e(url('/agent/dechets/' . $w['id'])) ?>"><?= icon('edit') ?> Traiter</button>
                        <?php else: ?>
                            <span class="text-muted"><?= icon('lock') ?> Géré par un autre agent</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>

<div class="modal" id="waste-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="post" id="waste-form" action="">
            <?= csrf_field() ?>
            <div class="modal-header"><h3>Traiter le signalement</h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="w-status">Statut</label>
                    <select id="w-status" name="status" class="form-control">
                        <?php foreach (status_options('waste') as $value => $label): ?>
                            <option value="<?= e($value) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="w-note">Commentaire visible par le citoyen</label>
                    <textarea id="w-note" name="agent_note" class="form-control" rows="4" maxlength="2000" placeholder="Obligatoire pour clôturer (traité / refusé)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
                <button type="submit" class="btn btn-primary"><span class="btn-label">Enregistrer</span></button>
            </div>
        </form>
    </div>
</div>
