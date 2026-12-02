<div class="page-header">
    <div>
        <h1>Réclamations</h1>
        <p>Supervision de toutes les réclamations : affectation des agents, suivi et suppression.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/administrateur/rapports/export') ?>" class="btn btn-outline"><?= icon('download') ?> Exporter (CSV)</a>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url('/administrateur/reclamations') ?>" class="filter-tab <?= $filters['status'] === '' ? 'active' : '' ?>">Toutes <span class="count"><?= array_sum($counts) ?></span></a>
    <?php foreach (status_options('complaint') as $value => $label): ?>
        <a href="<?= url('/administrateur/reclamations') . e(query_with(['status' => $value, 'page' => null])) ?>" class="filter-tab <?= $filters['status'] === $value ? 'active' : '' ?>"><?= e($label) ?> <span class="count"><?= (int) $counts[$value] ?></span></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Référence, titre ou lieu…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="category" class="form-control" aria-label="Catégorie">
        <option value="">Catégories</option>
        <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $filters['category']) ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="department" class="form-control" aria-label="Service">
        <option value="">Services</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $filters['department']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="agent" class="form-control" aria-label="Agent">
        <option value="">Agents</option>
        <option value="none"<?= selected('none', $filters['agent']) ?>>Non attribuées</option>
        <?php foreach ($agents as $a): ?><option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], $filters['agent']) ?>><?= e($a['full_name']) ?></option><?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune réclamation trouvée', 'iconName' => 'flag']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Réclamation</th><th>Citoyen</th><th>Service</th><th>Agent responsable</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $c): ?>
                <tr>
                    <td class="td-main"><a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="cell-main"><?= e($c['title']) ?></a><span class="cell-sub"><span class="ref"><?= e($c['reference']) ?></span> · <?= e($c['category_name']) ?> · <?= e(format_date($c['created_at'])) ?></span></td>
                    <td data-label="Citoyen"><?= e($c['citizen_name']) ?></td>
                    <td data-label="Service"><?= e($c['department_name'] ?? '—') ?></td>
                    <td data-label="Agent">
                        <form action="<?= url('/administrateur/reclamations/' . $c['id'] . '/agent') ?>" method="post" class="inline-form" data-auto-submit>
                            <?= csrf_field() ?>
                            <select name="agent_id" class="form-control" aria-label="Agent responsable">
                                <option value="">— Aucun —</option>
                                <?php foreach ($agents as $a): ?><option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], $c['agent_id']) ?>><?= e($a['full_name']) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td data-label="Statut"><?= status_badge('complaint', $c['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="btn btn-ghost btn-sm" title="Ouvrir"><?= icon('eye') ?></a>
                            <form action="<?= url('/administrateur/reclamations/' . $c['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer définitivement la réclamation <?= e($c['reference']) ?> ?" data-confirm-label="Supprimer">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
