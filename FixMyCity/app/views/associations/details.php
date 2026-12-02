<?php $a = $association; ?>
<nav class="breadcrumb"><a href="<?= url('/associations') ?>">Associations</a> <?= icon('chevron-right') ?> <span><?= e($a['name']) ?></span></nav>

<?php if ($a['status'] !== 'approved'): ?>
    <div class="alert alert-warning"><?= icon('info') ?><p>Cette association n'est pas visible publiquement : <?= e(status_label('association', $a['status'])) ?>.</p></div>
<?php endif; ?>

<div class="detail-grid">
    <div class="stack">
        <div class="card reveal">
            <div class="card-body">
                <div class="assoc-head">
                    <?php partial('assoc-logo', ['a' => $a, 'large' => true]); ?>
                    <div>
                        <span class="badge badge-neutral"><?= e($a['domain']) ?></span>
                        <h1 style="font-size:1.6rem;margin:.4rem 0 .2rem"><?= e($a['name']) ?></h1>
                        <?php if ($isManager): ?><a href="<?= url('/associations/mon-espace') ?>" class="btn btn-outline btn-sm"><?= icon('settings') ?> Gérer</a><?php endif; ?>
                    </div>
                </div>
                <p class="detail-description"><?= e($a['description']) ?></p>
            </div>
        </div>

        <div class="section-title"><h2><?= icon('gift') ?> Campagnes de dons</h2></div>
        <?php if (!$campaigns): ?>
            <?php partial('empty-state', ['message' => 'Aucune campagne pour le moment', 'iconName' => 'gift']); ?>
        <?php else: ?>
            <div class="grid-cards grid-cards-2">
                <?php foreach ($campaigns as $i => $c): ?>
                    <?php partial('campaign-card', ['c' => $c, 'delay' => $i * 80]); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="section-title"><h2><?= icon('activity') ?> Activités</h2></div>
        <div class="card">
            <?php if (!$activities): ?>
                <?php partial('empty-state', ['message' => 'Aucune activité publiée', 'iconName' => 'activity']); ?>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($activities as $act): ?>
                        <li class="list-item" style="align-items:flex-start">
                            <?php if ($act['activity_date']): ?>
                                <span class="mini-date"><strong><?= date('d', strtotime($act['activity_date'])) ?></strong><small><?= e(month_short($act['activity_date'])) ?></small></span>
                            <?php else: ?><span class="list-icon tone-rose"><?= icon('heart') ?></span><?php endif; ?>
                            <span class="list-item-body">
                                <strong class="list-item-title" style="white-space:normal"><?= e($act['title']) ?></strong>
                                <span class="list-item-meta"><?= $act['location'] ? icon('map-pin') . ' ' . e($act['location']) . ' · ' : '' ?><?= e(format_date($act['activity_date'] ?? $act['created_at'])) ?></span>
                                <p class="mb-0 mt-1"><?= e($act['description']) ?></p>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <aside class="stack">
        <div class="card reveal">
            <div class="card-header"><h3><?= icon('info') ?> Coordonnées</h3></div>
            <div class="card-body">
                <ul class="info-list">
                    <li><?= icon('map-pin') ?><div><span>Adresse</span><?= e($a['address']) ?></div></li>
                    <li><?= icon('phone') ?><div><span>Téléphone</span><a href="tel:<?= e(preg_replace('/\s+/', '', $a['phone'])) ?>"><?= e($a['phone']) ?></a></div></li>
                    <li><?= icon('mail') ?><div><span>E-mail</span><a href="mailto:<?= e($a['email']) ?>"><?= e($a['email']) ?></a></div></li>
                    <li><?= icon('user') ?><div><span>Responsable</span><?= e($a['manager_name']) ?></div></li>
                    <?php if ($a['founded_date']): ?><li><?= icon('calendar') ?><div><span>Date de création</span><?= e(format_date($a['founded_date'])) ?></div></li><?php endif; ?>
                </ul>
            </div>
        </div>
    </aside>
</div>
