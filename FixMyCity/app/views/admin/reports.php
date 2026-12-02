<?php
$statusColors = ['pending' => '#F59E0B', 'analysis' => '#0EA5E9', 'accepted' => '#2F80ED', 'in_progress' => '#7C5CDB', 'resolved' => '#20A875', 'rejected' => '#E5484D'];
$complaintRows = [];
foreach (status_options('complaint') as $key => $label) {
    $complaintRows[] = ['label' => $label, 'value' => $complaintStats[$key] ?? 0, 'color' => $statusColors[$key]];
}
$parkColors = ['pending' => '#F59E0B', 'validated' => '#0EA5E9', 'scheduled' => '#2F80ED', 'in_progress' => '#7C5CDB', 'completed' => '#20A875', 'rejected' => '#E5484D'];
$parkRows = [];
foreach (status_options('park') as $key => $label) {
    $parkRows[] = ['label' => $label, 'value' => $parkStats[$key] ?? 0, 'color' => $parkColors[$key]];
}
$wasteColors = ['pending' => '#F59E0B', 'in_progress' => '#7C5CDB', 'resolved' => '#20A875', 'rejected' => '#E5484D'];
$wasteRows = [];
foreach (status_options('waste') as $key => $label) {
    $wasteRows[] = ['label' => $label, 'value' => $wasteStats[$key] ?? 0, 'color' => $wasteColors[$key]];
}
$categoryRows = array_map(static fn ($r) => ['label' => $r['name'], 'value' => $r['total'], 'color' => $r['color']], $byCategory);
$total = array_sum($complaintStats);
$resolutionRate = percent($complaintStats['resolved'] ?? 0, $total);
?>
<div class="page-header">
    <div>
        <h1>Rapports et statistiques</h1>
        <p>Indicateurs calculés en temps réel à partir des données de la plateforme.</p>
    </div>
    <div class="page-header-actions">
        <button type="button" class="btn btn-outline" data-print><?= icon('printer') ?> Imprimer</button>
        <a href="<?= url('/administrateur/rapports/export') ?>" class="btn btn-primary"><?= icon('download') ?> Exporter les réclamations (CSV)</a>
    </div>
</div>

<div class="stats-grid">
    <?php partial('stat-card', ['value' => $total, 'label' => 'Réclamations au total', 'iconName' => 'flag', 'tone' => 'navy']); ?>
    <?php partial('stat-card', ['value' => $resolutionRate, 'label' => 'Taux de résolution (%)', 'iconName' => 'check-circle', 'tone' => 'green', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => $avgResolution ?? 0, 'label' => 'Délai moyen de résolution (jours)', 'iconName' => 'clock', 'tone' => 'amber', 'delay' => 160]); ?>
    <?php partial('stat-card', ['value' => array_sum($usersByRole), 'label' => 'Comptes utilisateurs', 'iconName' => 'users', 'tone' => 'blue', 'delay' => 240]); ?>
</div>

<div class="card reveal">
    <div class="card-header"><h2><?= icon('trending-up') ?> Évolution sur 12 mois</h2></div>
    <div class="card-body"><?php partial('charts', ['type' => 'bars', 'rows' => $monthly]); ?></div>
</div>

<div class="dash-grid dash-grid-equal mt-3">
    <div class="card reveal"><div class="card-header"><h2><?= icon('flag') ?> Réclamations par statut</h2></div><div class="card-body"><?php partial('charts', ['type' => 'donut', 'rows' => $complaintRows]); ?></div></div>
    <div class="card reveal"><div class="card-header"><h2><?= icon('layers') ?> Réclamations par catégorie</h2></div><div class="card-body"><?php partial('charts', ['type' => 'hbars', 'rows' => $categoryRows]); ?></div></div>
    <div class="card reveal"><div class="card-header"><h2><?= icon('tree') ?> Interventions parcs</h2></div><div class="card-body"><?php partial('charts', ['type' => 'donut', 'rows' => $parkRows]); ?></div></div>
    <div class="card reveal"><div class="card-header"><h2><?= icon('trash') ?> Signalements de déchets</h2></div><div class="card-body"><?php partial('charts', ['type' => 'donut', 'rows' => $wasteRows]); ?></div></div>
</div>

<div class="card mt-3 reveal">
    <div class="card-header"><h2><?= icon('grid') ?> Synthèse des services</h2></div>
    <div class="card-body">
        <ul class="kv">
            <li><span><?= icon('users') ?> Citoyens / agents / administrateurs</span><strong><?= (int) $usersByRole['citizen'] ?> / <?= (int) $usersByRole['agent'] ?> / <?= (int) $usersByRole['admin'] ?></strong></li>
            <li><span><?= icon('calendar') ?> Événements organisés</span><strong><?= (int) $eventsCount ?></strong></li>
            <li><span><?= icon('heart') ?> Associations validées / en attente</span><strong><?= (int) $associations['approved'] ?> / <?= (int) $associations['pending'] ?></strong></li>
            <li><span><?= icon('gift') ?> Montant promis aux campagnes de dons</span><strong><?= e(format_money($donations['collected'])) ?> (objectif cumulé : <?= e(format_money($donations['goal'])) ?>)</strong></li>
        </ul>
    </div>
</div>

<div class="card mt-3" id="journal">
    <div class="card-header">
        <h2><?= icon('activity') ?> Journal d'activité</h2>
        <form method="get" data-auto-submit style="max-width:280px;width:100%">
            <div class="input-icon"><?= icon('search') ?><input type="search" name="q" class="form-control" placeholder="Filtrer le journal…" value="<?= e($q) ?>" aria-label="Filtrer le journal"></div>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th><th>Adresse IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs['items'] as $log): ?>
                <tr>
                    <td data-label="Date" class="nowrap"><?= e(format_date($log['created_at'], true)) ?></td>
                    <td data-label="Utilisateur"><?= e($log['full_name'] ?? 'Système') ?><?php if ($log['role']): ?><span class="cell-sub"><?= e(status_label('role', $log['role'])) ?></span><?php endif; ?></td>
                    <td class="td-main"><strong><?= e($log['action']) ?></strong></td>
                    <td data-label="Détails"><?= e($log['details'] ?? '') ?></td>
                    <td data-label="IP"><span class="ref"><?= e($log['ip_address'] ?? '—') ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php partial('pagination', ['p' => $logs]); ?>
