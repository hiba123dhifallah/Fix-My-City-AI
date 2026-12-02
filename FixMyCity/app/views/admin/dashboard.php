<?php
$statusColors = ['pending' => '#F59E0B', 'analysis' => '#0EA5E9', 'accepted' => '#2F80ED', 'in_progress' => '#7C5CDB', 'resolved' => '#20A875', 'rejected' => '#E5484D'];
$donutRows = [];
foreach (status_options('complaint') as $key => $label) {
    $donutRows[] = ['label' => $label, 'value' => $complaintStats[$key] ?? 0, 'color' => $statusColors[$key]];
}
$categoryRows = array_map(static fn ($r) => ['label' => $r['name'], 'value' => $r['total'], 'color' => $r['color']], $byCategory);
$totalComplaints = array_sum($complaintStats);
?>
<div class="page-header">
    <div>
        <h1>Vue générale</h1>
        <p>Pilotage de la plateforme FixMyCity en temps réel.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/administrateur/rapports') ?>" class="btn btn-outline"><?= icon('bar-chart') ?> Rapports</a>
        <a href="<?= url('/administrateur/utilisateurs/creer') ?>" class="btn btn-primary"><?= icon('user-plus') ?> Ajouter un utilisateur</a>
    </div>
</div>

<div class="stats-grid">
    <?php partial('stat-card', ['value' => $totalComplaints, 'label' => 'Réclamations', 'iconName' => 'flag', 'tone' => 'navy', 'link' => '/administrateur/reclamations']); ?>
    <?php partial('stat-card', ['value' => $complaintStats['pending'] ?? 0, 'label' => 'En attente de traitement', 'iconName' => 'clock', 'tone' => 'amber', 'link' => '/administrateur/reclamations?status=pending', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => $usersByRole['citizen'], 'label' => 'Citoyens inscrits', 'iconName' => 'users', 'tone' => 'green', 'link' => '/administrateur/utilisateurs?role=citizen', 'delay' => 160]); ?>
    <?php partial('stat-card', ['value' => $usersByRole['agent'], 'label' => 'Agents municipaux', 'iconName' => 'shield', 'tone' => 'blue', 'link' => '/administrateur/utilisateurs?role=agent', 'delay' => 240]); ?>
</div>
<div class="stats-grid">
    <?php partial('stat-card', ['value' => ($parkStats['scheduled'] ?? 0) + ($parkStats['in_progress'] ?? 0), 'label' => 'Interventions en cours', 'iconName' => 'tool', 'tone' => 'teal', 'link' => '/administrateur/parcs']); ?>
    <?php partial('stat-card', ['value' => $eventsCount, 'label' => 'Événements organisés', 'iconName' => 'calendar', 'tone' => 'blue', 'link' => '/administrateur/evenements', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => $associations['pending'] ?? 0, 'label' => 'Associations à valider', 'iconName' => 'heart', 'tone' => 'rose', 'link' => '/administrateur/associations?status=pending', 'delay' => 160]); ?>
    <?php partial('stat-card', ['value' => $wasteStats['pending'] ?? 0, 'label' => 'Signalements déchets en attente', 'iconName' => 'trash', 'tone' => 'amber', 'link' => '/administrateur/dechets?status=pending', 'delay' => 240]); ?>
</div>

<div class="dash-grid">
    <div class="card reveal">
        <div class="card-header"><h2><?= icon('trending-up') ?> Réclamations — 6 derniers mois</h2>
            <?php if ($avgResolution !== null): ?><span class="badge badge-success">Résolution moyenne : <?= e(number_format($avgResolution, 1, ',', ' ')) ?> j</span><?php endif; ?>
        </div>
        <div class="card-body"><?php partial('charts', ['type' => 'bars', 'rows' => $monthly]); ?></div>
    </div>
    <div class="card reveal">
        <div class="card-header"><h2><?= icon('activity') ?> Statuts</h2></div>
        <div class="card-body"><?php partial('charts', ['type' => 'donut', 'rows' => $donutRows, 'label' => 'Réclamations par statut']); ?></div>
    </div>
</div>

<div class="dash-grid mt-3">
    <div class="card reveal">
        <div class="card-header"><h2><?= icon('flag') ?> Dernières réclamations</h2><a href="<?= url('/administrateur/reclamations') ?>" class="btn btn-ghost btn-sm">Toutes <?= icon('arrow-right') ?></a></div>
        <div class="table-wrap">
            <table class="table table-responsive">
                <thead><tr><th>Réclamation</th><th>Service</th><th>Agent</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($latest as $c): ?>
                    <tr>
                        <td class="td-main"><a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="cell-main"><?= e($c['title']) ?></a><span class="cell-sub"><?= e($c['reference']) ?> · <?= e($c['citizen_name']) ?> · <?= e(time_ago($c['created_at'])) ?></span></td>
                        <td data-label="Service"><?= e($c['department_name'] ?? '—') ?></td>
                        <td data-label="Agent"><?= e($c['agent_name'] ?? '—') ?></td>
                        <td data-label="Statut"><?= status_badge('complaint', $c['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="stack">
        <div class="card reveal">
            <div class="card-header"><h2><?= icon('layers') ?> Par catégorie</h2></div>
            <div class="card-body"><?php partial('charts', ['type' => 'hbars', 'rows' => $categoryRows]); ?></div>
        </div>
        <div class="card reveal">
            <div class="card-header"><h2><?= icon('gift') ?> Donations</h2><a href="<?= url('/administrateur/donations') ?>" class="btn btn-ghost btn-sm">Voir</a></div>
            <div class="card-body">
                <span class="big-amount"><?= e(format_money($donations['collected'])) ?></span>
                <p class="text-muted">promis sur <?= (int) $donations['campaigns'] ?> campagne(s) (<?= (int) $donations['active'] ?> en cours)</p>
                <div class="progress"><div class="progress-bar" data-width="<?= percent($donations['collected'], $donations['goal']) ?>%"></div></div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3 reveal">
    <div class="card-header"><h2><?= icon('activity') ?> Activité récente de la plateforme</h2><a href="<?= url('/administrateur/rapports#journal') ?>" class="btn btn-ghost btn-sm">Journal complet</a></div>
    <?php foreach ($activity as $log): ?>
        <div class="activity-item">
            <span class="activity-dot"></span>
            <div><p><strong><?= e($log['action']) ?></strong><?= $log['details'] ? ' — ' . e($log['details']) : '' ?></p><small><?= e($log['full_name'] ?? 'Système') ?> · <?= e(time_ago($log['created_at'])) ?></small></div>
        </div>
    <?php endforeach; ?>
</div>
