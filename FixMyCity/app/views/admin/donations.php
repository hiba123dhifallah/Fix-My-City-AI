<div class="page-header">
    <div>
        <h1>Campagnes de dons</h1>
        <p>Supervision des campagnes des associations (promesses de dons, aucun paiement en ligne).</p>
    </div>
</div>

<div class="stats-grid stats-grid-3">
    <?php partial('stat-card', ['value' => $totals['campaigns'], 'label' => 'Campagnes', 'iconName' => 'gift', 'tone' => 'rose']); ?>
    <?php partial('stat-card', ['value' => $totals['active'], 'label' => 'En cours', 'iconName' => 'activity', 'tone' => 'green', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => $totals['collected'], 'label' => 'Montant promis (' . CURRENCY . ')', 'iconName' => 'coins', 'tone' => 'amber', 'delay' => 160]); ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Campagne ou association…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="status" class="form-control" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (status_options('campaign') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['status']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune campagne', 'iconName' => 'gift']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Campagne</th><th>Collecte</th><th>Période</th><th>Statut</th><th>Changer le statut</th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $c): ?>
                <?php $rate = percent($c['collected_amount'], $c['goal_amount']); ?>
                <tr>
                    <td class="td-main"><a href="<?= url('/donations/' . $c['id']) ?>" class="cell-main"><?= e($c['title']) ?></a><span class="cell-sub"><?= e($c['association_name']) ?> · <?= (int) $c['donors_count'] ?> contributeur(s)</span></td>
                    <td data-label="Collecte" style="min-width:170px">
                        <div class="progress-info"><span><?= e(format_money($c['collected_amount'])) ?> / <?= e(format_money($c['goal_amount'])) ?></span><strong><?= $rate ?> %</strong></div>
                        <div class="progress" style="margin:.3rem 0 0"><div class="progress-bar" data-width="<?= $rate ?>%"></div></div>
                    </td>
                    <td data-label="Période"><?= e(format_date($c['start_date'])) ?><span class="cell-sub">→ <?= e(format_date($c['end_date'])) ?></span></td>
                    <td data-label="Statut"><?= status_badge('campaign', $c['status']) ?></td>
                    <td data-label="Action">
                        <form action="<?= url('/administrateur/donations/' . $c['id'] . '/statut') ?>" method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <select name="status" class="form-control" aria-label="Nouveau statut">
                                <?php foreach (status_options('campaign') as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= selected($value, $c['status']) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-ghost btn-sm" title="Appliquer"><?= icon('check') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
