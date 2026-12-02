<div class="page-header">
    <div>
        <h1>Événements</h1>
        <p>Créez, modifiez et suivez les événements de la ville.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/administrateur/reservations?status=pending') ?>" class="btn btn-outline"><?= icon('ticket') ?> Demandes en attente</a>
        <a href="<?= url('/administrateur/evenements/creer') ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvel événement</a>
    </div>
</div>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Titre ou lieu…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="status" class="form-control" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (status_options('event') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['status']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucun événement', 'action' => ['label' => 'Créer un événement', 'url' => '/administrateur/evenements/creer'], 'iconName' => 'calendar']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Événement</th><th>Date</th><th>Remplissage</th><th>Demandes</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $ev): ?>
                <?php $rate = percent($ev['capacity'] - $ev['available_seats'], $ev['capacity']); ?>
                <tr>
                    <td class="td-main"><a href="<?= url('/evenements/' . $ev['id']) ?>" class="cell-main"><?= e($ev['title']) ?></a><span class="cell-sub"><?= e(type_label('event_category', $ev['category'])) ?> · <?= e($ev['location']) ?></span></td>
                    <td data-label="Date"><?= e(format_date($ev['event_date'])) ?><span class="cell-sub"><?= e(format_time($ev['event_time'])) ?></span></td>
                    <td data-label="Remplissage" style="min-width:150px">
                        <div class="progress-info"><span><?= (int) ($ev['capacity'] - $ev['available_seats']) ?> / <?= (int) $ev['capacity'] ?></span><strong><?= $rate ?> %</strong></div>
                        <div class="progress" style="margin:.3rem 0 0"><div class="progress-bar" data-width="<?= $rate ?>%"></div></div>
                    </td>
                    <td data-label="Demandes"><?= (int) $ev['pending_count'] > 0 ? '<span class="badge badge-warning">' . (int) $ev['pending_count'] . ' en attente</span>' : '—' ?></td>
                    <td data-label="Statut"><?= status_badge('event', $ev['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= url('/administrateur/evenements/' . $ev['id'] . '/participants') ?>" class="btn btn-ghost btn-sm" title="Participants"><?= icon('users') ?></a>
                            <a href="<?= url('/administrateur/evenements/' . $ev['id'] . '/modifier') ?>" class="btn btn-ghost btn-sm" title="Modifier"><?= icon('edit') ?></a>
                            <form action="<?= url('/administrateur/evenements/' . $ev['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer « <?= e($ev['title']) ?> » et toutes ses réservations ?" data-confirm-label="Supprimer">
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
