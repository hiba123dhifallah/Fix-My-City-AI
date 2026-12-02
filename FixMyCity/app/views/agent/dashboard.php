<?php $firstName = explode(' ', $currentUser['full_name'])[0]; ?>
<section class="welcome-banner reveal">
    <div>
        <h1>Bonjour <?= e($firstName) ?></h1>
        <p><?= $department ? 'Service : ' . e($department['name']) . '.' : 'Aucun service attribué : vous voyez les dossiers non orientés.' ?>
            Vous avez <strong><?= (int) ($stats['to_process'] ?? 0) ?></strong> réclamation(s) à traiter.</p>
    </div>
    <a href="<?= url('/agent/reclamations?status=pending') ?>" class="btn btn-primary btn-lg"><?= icon('flag') ?> Traiter les demandes</a>
</section>

<div class="stats-grid">
    <?php partial('stat-card', ['value' => $stats['received'] ?? 0, 'label' => 'Réclamations reçues', 'iconName' => 'inbox', 'tone' => 'navy', 'link' => '/agent/reclamations']); ?>
    <?php partial('stat-card', ['value' => $stats['to_process'] ?? 0, 'label' => 'Réclamations à traiter', 'iconName' => 'alert', 'tone' => 'amber', 'link' => '/agent/reclamations?status=pending', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => ($parkStats['scheduled'] ?? 0) + ($parkStats['in_progress'] ?? 0), 'label' => 'Interventions programmées', 'iconName' => 'calendar', 'tone' => 'blue', 'link' => '/agent/interventions', 'delay' => 160]); ?>
    <?php partial('stat-card', ['value' => $parkStats['completed'] ?? 0, 'label' => 'Interventions terminées', 'iconName' => 'check-circle', 'tone' => 'green', 'link' => '/agent/parcs?status=completed', 'delay' => 240]); ?>
</div>

<div class="dash-grid">
    <div class="card reveal">
        <div class="card-header">
            <h2><?= icon('flag') ?> Dernières réclamations</h2>
            <a href="<?= url('/agent/reclamations') ?>" class="btn btn-ghost btn-sm">Toutes <?= icon('arrow-right') ?></a>
        </div>
        <?php if (!$latestComplaints): ?>
            <?php partial('empty-state', ['message' => 'Aucune réclamation pour votre service', 'iconName' => 'inbox']); ?>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-responsive">
                    <thead><tr><th>Réclamation</th><th>Catégorie</th><th>Priorité</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($latestComplaints as $c): ?>
                        <tr>
                            <td class="td-main"><a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="cell-main"><?= e($c['title']) ?></a><span class="cell-sub"><?= e($c['reference']) ?> · <?= e(time_ago($c['created_at'])) ?></span></td>
                            <td data-label="Catégorie"><?= e($c['category_name']) ?></td>
                            <td data-label="Priorité"><span class="priority-<?= e($c['priority']) ?>"><?= e(status_label('priority', $c['priority'])) ?></span></td>
                            <td data-label="Statut"><?= status_badge('complaint', $c['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="card reveal">
            <div class="card-header"><h2><?= icon('calendar') ?> Mon agenda</h2><a href="<?= url('/agent/interventions') ?>" class="btn btn-ghost btn-sm">Voir</a></div>
            <?php if (!$agenda): ?>
                <p class="notif-empty"><?= icon('calendar') ?> Aucune intervention planifiée.</p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($agenda as $item): ?>
                        <li>
                            <a href="<?= url('/parcs/signalements/' . $item['id']) ?>" class="list-item">
                                <?php if ($item['scheduled_date']): ?>
                                    <span class="mini-date"><strong><?= date('d', strtotime($item['scheduled_date'])) ?></strong><small><?= e(month_short($item['scheduled_date'])) ?></small></span>
                                <?php else: ?>
                                    <span class="list-icon tone-amber"><?= icon('clock') ?></span>
                                <?php endif; ?>
                                <span class="list-item-body">
                                    <span class="list-item-title"><?= e($item['title']) ?></span>
                                    <span class="list-item-meta"><?= e($item['park_name']) ?> · <?= e($item['team_name'] ?? 'Équipe à affecter') ?></span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="card reveal">
            <div class="card-header"><h2><?= icon('trash') ?> Déchets</h2><a href="<?= url('/agent/dechets') ?>" class="btn btn-ghost btn-sm">Gérer</a></div>
            <div class="card-body">
                <ul class="kv">
                    <?php foreach (status_options('waste') as $key => $label): ?>
                        <li><span><?= e($label) ?></span><strong><?= (int) ($wasteStats[$key] ?? 0) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
