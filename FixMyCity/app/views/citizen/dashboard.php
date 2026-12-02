<?php $firstName = explode(' ', $currentUser['full_name'])[0]; ?>
<section class="welcome-banner reveal">
    <div>
        <h1>Bonjour <?= e($firstName) ?> 👋</h1>
        <p>Bienvenue dans votre espace citoyen. Merci de contribuer à améliorer notre ville.</p>
    </div>
    <a href="<?= url('/citoyen/signaler') ?>" class="btn btn-primary btn-lg"><?= icon('plus') ?> Signaler un problème</a>
</section>

<div class="stats-grid">
    <?php partial('stat-card', ['value' => $stats['total'] ?? 0, 'label' => 'Réclamations', 'iconName' => 'flag', 'tone' => 'navy', 'link' => '/citoyen/reclamations']); ?>
    <?php partial('stat-card', ['value' => $stats['pending'] ?? 0, 'label' => 'En attente', 'iconName' => 'clock', 'tone' => 'amber', 'link' => '/citoyen/reclamations?status=pending', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => $stats['in_progress'] ?? 0, 'label' => 'En cours', 'iconName' => 'tool', 'tone' => 'blue', 'link' => '/citoyen/reclamations', 'delay' => 160]); ?>
    <?php partial('stat-card', ['value' => $stats['resolved'] ?? 0, 'label' => 'Résolues', 'iconName' => 'check-circle', 'tone' => 'green', 'link' => '/citoyen/reclamations?status=resolved', 'delay' => 240]); ?>
</div>

<div class="dash-grid">
    <div class="stack">
        <div class="card reveal">
            <div class="card-header">
                <h2><?= icon('activity') ?> Dernières activités</h2>
                <a href="<?= url('/citoyen/reclamations') ?>" class="btn btn-ghost btn-sm">Tout voir <?= icon('arrow-right') ?></a>
            </div>
            <div class="card-body">
                <?php if (!$recentComplaints): ?>
                    <?php partial('empty-state', ['message' => "Vous n'avez encore fait aucun signalement", 'hint' => 'Un nid-de-poule, un lampadaire en panne ? Signalez-le en quelques secondes.', 'action' => ['label' => 'Signaler un problème', 'url' => '/citoyen/signaler'], 'iconName' => 'flag']); ?>
                <?php else: ?>
                    <div class="complaint-list">
                        <?php foreach ($recentComplaints as $c): ?>
                            <?php partial('complaint-item', ['c' => $c, 'link' => '/citoyen/reclamations/' . $c['id']]); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header">
                <h2><?= icon('calendar') ?> Événements à venir</h2>
                <a href="<?= url('/evenements') ?>" class="btn btn-ghost btn-sm">Agenda <?= icon('arrow-right') ?></a>
            </div>
            <?php if (!$upcomingEvents): ?>
                <?php partial('empty-state', ['message' => 'Aucun événement programmé', 'iconName' => 'calendar']); ?>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($upcomingEvents as $event): ?>
                        <li>
                            <a href="<?= url('/evenements/' . $event['id']) ?>" class="list-item">
                                <span class="mini-date"><strong><?= date('d', strtotime($event['event_date'])) ?></strong><small><?= e(month_short($event['event_date'])) ?></small></span>
                                <span class="list-item-body">
                                    <span class="list-item-title"><?= e($event['title']) ?></span>
                                    <span class="list-item-meta"><?= e(format_time($event['event_time'])) ?> · <?= e($event['location']) ?></span>
                                </span>
                                <span class="badge <?= (int) $event['available_seats'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $event['available_seats'] > 0 ? format_number($event['available_seats']) . ' places' : 'Complet' ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="card reveal">
            <div class="card-header">
                <h2><?= icon('bell') ?> Notifications</h2>
                <a href="<?= url('/notifications') ?>" class="btn btn-ghost btn-sm">Tout voir</a>
            </div>
            <?php if (!$notifications): ?>
                <p class="notif-empty"><?= icon('inbox') ?> Aucune notification.</p>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="activity-item">
                        <span class="activity-dot" <?= (int) $n['is_read'] ? 'style="background:var(--gray-300);box-shadow:none"' : '' ?>></span>
                        <div>
                            <p><strong><?= e($n['title']) ?></strong></p>
                            <p class="text-muted"><?= e(excerpt($n['message'], 90)) ?></p>
                            <small><?= e(time_ago($n['created_at'])) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card reveal">
            <div class="card-header">
                <h2><?= icon('recycle') ?> Campagnes de recyclage</h2>
                <a href="<?= url('/recyclage/campagnes') ?>" class="btn btn-ghost btn-sm">Voir</a>
            </div>
            <?php if (!$recyclingCampaigns): ?>
                <p class="notif-empty"><?= icon('recycle') ?> Aucune campagne programmée.</p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($recyclingCampaigns as $rc): ?>
                        <li class="list-item">
                            <span class="mini-date"><strong><?= date('d', strtotime($rc['campaign_date'])) ?></strong><small><?= e(month_short($rc['campaign_date'])) ?></small></span>
                            <span class="list-item-body">
                                <span class="list-item-title"><?= e($rc['title']) ?></span>
                                <span class="list-item-meta"><?= e($rc['location']) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="card reveal">
            <div class="card-body">
                <ul class="kv">
                    <li><span><?= icon('ticket') ?> Réservations à venir</span><a href="<?= url('/reservations') ?>"><strong><?= (int) $reservationsCount ?></strong></a></li>
                    <li><span><?= icon('tree') ?> Signalements parcs</span><a href="<?= url('/parcs') ?>"><strong><?= (int) $parkReports ?></strong></a></li>
                </ul>
            </div>
        </div>
    </div>
</div>
