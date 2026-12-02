<div class="page-header">
    <div>
        <h1>Parcs et jardins — signalements</h1>
        <p>Validez les signalements, affectez une équipe et programmez les interventions.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/agent/interventions') ?>" class="btn btn-outline"><?= icon('calendar') ?> Agenda</a>
        <?php if (has_role('admin')): ?><a href="<?= url('/administrateur/equipes') ?>" class="btn btn-secondary"><?= icon('users') ?> Équipes</a><?php endif; ?>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url(current_path()) ?>" class="filter-tab <?= $filters['status'] === '' ? 'active' : '' ?>">Tous <span class="count"><?= array_sum($stats) ?></span></a>
    <?php foreach (status_options('park') as $value => $label): ?>
        <a href="<?= url(current_path()) . e(query_with(['status' => $value, 'page' => null])) ?>" class="filter-tab <?= $filters['status'] === $value ? 'active' : '' ?>"><?= e($label) ?> <span class="count"><?= (int) ($stats[$value] ?? 0) ?></span></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Référence, titre ou parc…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="issue_type" class="form-control" aria-label="Type">
        <option value="">Tous les types</option>
        <?php foreach (type_options('park_issue') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['issue_type']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="team" class="form-control" aria-label="Équipe">
        <option value="">Toutes les équipes</option>
        <?php foreach ($teams as $t): ?>
            <option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $filters['team']) ?>><?= e($t['name']) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucun signalement trouvé', 'iconName' => 'tree']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Photo</th><th>Signalement</th><th>Type</th><th>Équipe</th><th>Date prévue</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $p): ?>
                <tr>
                    <td data-label="Photo"><span class="photo-thumb"><?php if ($p['photo']): ?><img src="<?= e(upload_url($p['photo'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon('image') ?><?php endif; ?></span></td>
                    <td class="td-main">
                        <a href="<?= url('/parcs/signalements/' . $p['id']) ?>" class="cell-main"><?= e($p['title']) ?></a>
                        <span class="cell-sub"><span class="ref"><?= e($p['reference']) ?></span> · <?= e($p['park_name']) ?> · <?= e($p['citizen_name']) ?></span>
                    </td>
                    <td data-label="Type"><?= e(type_label('park_issue', $p['issue_type'])) ?></td>
                    <td data-label="Équipe"><?= e($p['team_name'] ?? '—') ?><span class="cell-sub"><?= e($p['agent_name'] ?? '') ?></span></td>
                    <td data-label="Date prévue"><?= e(format_date($p['scheduled_date'])) ?></td>
                    <td data-label="Statut"><?= status_badge('park', $p['status']) ?></td>
                    <td><a href="<?= url('/parcs/signalements/' . $p['id']) ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?> Gérer</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
