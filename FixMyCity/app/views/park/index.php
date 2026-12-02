<section class="module-hero reveal">
    <div>
        <h1>Parcs et jardins</h1>
        <p>Arbres endommagés, bancs cassés, aires de jeux dégradées ou problèmes d'arrosage : signalez-les pour que nos équipes d'espaces verts interviennent.</p>
        <div class="module-hero-actions">
            <?php if (!has_role('agent', 'admin')): ?>
                <a href="<?= url('/parcs/signaler') ?>" class="btn btn-white"><?= icon('plus') ?> Signaler un problème</a>
            <?php else: ?>
                <a href="<?= url(has_role('admin') ? '/administrateur/parcs' : '/agent/parcs') ?>" class="btn btn-outline-light">Gérer les signalements</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="module-hero-art"><?= icon('tree') ?></div>
</section>

<div class="stats-grid stats-grid-3">
    <?php partial('stat-card', ['value' => $stats['pending'] + $stats['validated'], 'label' => 'Signalements en attente', 'iconName' => 'clock', 'tone' => 'amber']); ?>
    <?php partial('stat-card', ['value' => $stats['scheduled'] + $stats['in_progress'], 'label' => 'Interventions programmées', 'iconName' => 'calendar', 'tone' => 'blue', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => $stats['completed'], 'label' => 'Interventions terminées', 'iconName' => 'check-circle', 'tone' => 'green', 'delay' => 160]); ?>
</div>

<div class="section-title"><h2><?= icon('leaf') ?> Que pouvez-vous signaler ?</h2></div>
<div class="choice-grid mb-2">
    <?php $issueIcons = ['damaged_tree' => 'tree', 'damaged_plants' => 'leaf', 'broken_bench' => 'tool', 'irrigation' => 'droplet', 'playground' => 'users', 'cleanliness' => 'sparkles', 'garden_degradation' => 'alert', 'other' => 'more']; ?>
    <?php foreach (type_options('park_issue') as $key => $label): ?>
        <div class="choice">
            <?php if (has_role('agent', 'admin')): ?>
                <label style="cursor:default"><?= icon($issueIcons[$key]) ?><?= e($label) ?></label>
            <?php else: ?>
                <a href="<?= url('/parcs/signaler?type=' . $key) ?>" style="display:block"><label style="pointer-events:none"><?= icon($issueIcons[$key]) ?><?= e($label) ?></label></a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php if (has_role('citizen')): ?>
    <div class="section-title" id="mes-signalements">
        <h2><?= icon('list') ?> Mes signalements</h2>
        <a href="<?= url('/parcs/signaler') ?>" class="btn btn-primary btn-sm"><?= icon('plus') ?> Nouveau</a>
    </div>
    <?php if (!$myReports): ?>
        <?php partial('empty-state', ['message' => 'Aucun signalement dans les parcs', 'hint' => 'Vos signalements et leur suivi apparaîtront ici.', 'action' => ['label' => 'Signaler un problème', 'url' => '/parcs/signaler'], 'iconName' => 'tree']); ?>
    <?php else: ?>
        <div class="complaint-list">
            <?php foreach ($myReports as $r): ?>
                <a href="<?= url('/parcs/signalements/' . $r['id']) ?>" class="complaint-item">
                    <span class="cat-icon" style="--c: var(--green)"><?= icon($issueIcons[$r['issue_type']] ?? 'tree') ?></span>
                    <div class="complaint-item-body">
                        <span class="ref"><?= e($r['reference']) ?></span>
                        <h3><?= e($r['title']) ?></h3>
                        <div class="complaint-item-meta">
                            <span><?= icon('tree') ?> <?= e($r['park_name']) ?></span>
                            <span><?= icon('layers') ?> <?= e(type_label('park_issue', $r['issue_type'])) ?></span>
                            <?php if ($r['scheduled_date']): ?><span><?= icon('calendar') ?> Intervention le <?= e(format_date($r['scheduled_date'])) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="complaint-item-side"><?= status_badge('park', $r['status']) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php elseif (!is_logged_in()): ?>
    <div class="info-banner"><?= icon('info') ?><p><a href="<?= url('/connexion') ?>">Connectez-vous</a> ou <a href="<?= url('/inscription') ?>">créez un compte</a> pour signaler un problème et suivre son traitement.</p></div>
<?php endif; ?>
