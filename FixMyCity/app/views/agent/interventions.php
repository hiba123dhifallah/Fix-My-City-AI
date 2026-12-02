<div class="page-header">
    <div>
        <h1>Interventions planifiées</h1>
        <p><?= has_role('admin') ? 'Toutes les interventions validées, programmées ou en cours.' : 'Vos interventions dans les parcs et vos réclamations en cours de traitement.' ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url(has_role('admin') ? '/administrateur/parcs' : '/agent/parcs') ?>" class="btn btn-outline"><?= icon('tree') ?> Signalements des parcs</a>
    </div>
</div>

<div class="dash-grid">
    <div class="card reveal">
        <div class="card-header"><h2><?= icon('calendar') ?> Agenda des parcs et jardins</h2><span class="badge badge-neutral"><?= count($agenda) ?></span></div>
        <?php if (!$agenda): ?>
            <?php partial('empty-state', ['message' => 'Aucune intervention planifiée', 'hint' => 'Validez et programmez des signalements depuis la liste des parcs.', 'iconName' => 'calendar']); ?>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($agenda as $item): ?>
                    <?php $late = $item['scheduled_date'] && $item['scheduled_date'] < date('Y-m-d') && $item['status'] !== 'completed'; ?>
                    <li>
                        <a href="<?= url('/parcs/signalements/' . $item['id']) ?>" class="list-item">
                            <?php if ($item['scheduled_date']): ?>
                                <span class="mini-date" <?= $late ? 'style="background:#FDECEC;color:var(--red)"' : '' ?>><strong><?= date('d', strtotime($item['scheduled_date'])) ?></strong><small><?= e(month_short($item['scheduled_date'])) ?></small></span>
                            <?php else: ?>
                                <span class="list-icon tone-amber"><?= icon('clock') ?></span>
                            <?php endif; ?>
                            <span class="list-item-body">
                                <span class="list-item-title"><?= e($item['title']) ?></span>
                                <span class="list-item-meta"><?= e($item['reference']) ?> · <?= e($item['park_name']) ?> · <?= e($item['team_name'] ?? 'Équipe à affecter') ?><?= $late ? ' · en retard' : '' ?></span>
                            </span>
                            <?= status_badge('park', $item['status']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card reveal">
        <div class="card-header"><h2><?= icon('flag') ?> Mes réclamations actives</h2></div>
        <?php if (!$complaints): ?>
            <p class="notif-empty"><?= icon('inbox') ?> Aucune réclamation acceptée ou en cours.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($complaints as $c): ?>
                    <li>
                        <a href="<?= url('/agent/reclamations/' . $c['id']) ?>" class="list-item">
                            <span class="cat-icon" style="--c: <?= e($c['category_color']) ?>;width:40px;height:40px"><?= icon($c['category_icon']) ?></span>
                            <span class="list-item-body">
                                <span class="list-item-title"><?= e($c['title']) ?></span>
                                <span class="list-item-meta"><?= e($c['reference']) ?> · <?= e(status_label('complaint', $c['status'])) ?></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
