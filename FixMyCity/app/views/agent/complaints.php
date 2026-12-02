<div class="page-header">
    <div>
        <h1>Réclamations</h1>
        <p>Dossiers de votre service, dossiers qui vous sont affectés et dossiers en attente d'orientation.</p>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url('/agent/reclamations') ?>" class="filter-tab <?= !$filters['mine'] && !$filters['status'] ? 'active' : '' ?>">Toutes</a>
    <a href="<?= url('/agent/reclamations?mine=1') ?>" class="filter-tab <?= $filters['mine'] ? 'active' : '' ?>"><?= icon('user') ?> Mes dossiers</a>
    <?php foreach (status_options('complaint') as $value => $label): ?>
        <a href="<?= url('/agent/reclamations') . e(query_with(['status' => $value, 'page' => null])) ?>" class="filter-tab <?= $filters['status'] === $value ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <input type="hidden" name="mine" value="<?= e($filters['mine']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Référence, titre ou lieu…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="category" class="form-control" aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $filters['category']) ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="priority" class="form-control" aria-label="Priorité">
        <option value="">Toutes priorités</option>
        <?php foreach (status_options('priority') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['priority']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune réclamation trouvée', 'hint' => 'Modifiez les filtres pour élargir la recherche.', 'iconName' => 'inbox']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead>
            <tr><th>Photo</th><th>Réclamation</th><th>Catégorie</th><th>Citoyen</th><th>Priorité</th><th>Agent</th><th>Statut</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($pagination['items'] as $c): ?>
                <tr>
                    <td data-label="Photo">
                        <span class="photo-thumb"><?php if ($c['photo']): ?><img src="<?= e(upload_url($c['photo'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon('image') ?><?php endif; ?></span>
                    </td>
                    <td class="td-main">
                        <a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="cell-main"><?= e($c['title']) ?></a>
                        <span class="cell-sub"><span class="ref"><?= e($c['reference']) ?></span> · <?= icon('map-pin') ?> <?= e(excerpt($c['location'], 40)) ?></span>
                    </td>
                    <td data-label="Catégorie"><?= e($c['category_name']) ?><span class="cell-sub"><?= e($c['department_name'] ?? 'Non orientée') ?></span></td>
                    <td data-label="Citoyen"><?= e($c['citizen_name']) ?><span class="cell-sub"><?= e(format_date($c['created_at'])) ?></span></td>
                    <td data-label="Priorité"><span class="priority-<?= e($c['priority']) ?>"><?= e(status_label('priority', $c['priority'])) ?></span></td>
                    <td data-label="Agent"><?= e($c['agent_name'] ?? '—') ?></td>
                    <td data-label="Statut"><?= status_badge('complaint', $c['status']) ?></td>
                    <td><a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?> Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
