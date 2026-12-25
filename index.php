<div class="module-page module-page--waste">
<section class="module-hero reveal">
    <div>
        <h1>Déchets et recyclage</h1>
        <p>Signalez les dépôts sauvages, apprenez les bons gestes de tri, trouvez un point de collecte et participez aux campagnes de la ville.</p>
        <div class="module-hero-actions">
            <?php if (has_role('agent', 'admin')): ?>
                <a href="<?= url(has_role('admin') ? '/administrateur/dechets' : '/agent/dechets') ?>" class="btn btn-white"><?= icon('settings') ?> Gérer les signalements</a>
            <?php else: ?>
                <a href="<?= url('/recyclage/signaler') ?>" class="btn btn-white"><?= icon('alert') ?> Signaler des déchets</a>
            <?php endif; ?>
            <a href="<?= url('/recyclage/points-de-collecte') ?>" class="btn btn-outline-light"><?= icon('map-pin') ?> <?= (int) $pointsCount ?> points de collecte</a>
            <a href="<?= url('/recyclage/campagnes') ?>" class="btn btn-outline-light"><?= icon('users') ?> Campagnes</a>
        </div>
    </div>
    <div class="module-hero-art"><?= icon('recycle') ?></div>
</section>

<div class="section-title"><h2><?= icon('leaf') ?> Guide du tri sélectif</h2></div>
<div class="grid-cards">
    <?php foreach ($categories as $i => $cat): ?>
        <article class="sort-card reveal" style="--c: <?= e($cat['color']) ?>" data-delay="<?= ($i % 3) * 80 ?>">
            <?php if (!(int) $cat['is_recyclable']): ?><span class="badge badge-neutral not-recyclable">Non recyclable</span><?php endif; ?>
            <div class="sort-card-head">
                <span class="sort-illustration"><?= icon($cat['icon']) ?></span>
                <div>
                    <h3><?= e($cat['name']) ?></h3>
                    <span class="bin-label"><?= icon('trash') ?> <?= e($cat['bin_label']) ?></span>
                </div>
            </div>
            <div class="sort-card-body">
                <p><?= e($cat['description']) ?></p>
                <h4>Déchets concernés</h4>
                <div class="tag-list">
                    <?php foreach (array_filter(array_map('trim', explode(',', $cat['items']))) as $item): ?>
                        <span class="tag"><?= e($item) ?></span>
                    <?php endforeach; ?>
                </div>
                <h4>Consignes de tri</h4>
                <ul class="rule-list">
                    <?php foreach (array_filter(array_map('trim', preg_split('/\R/', $cat['instructions']))) as $rule): ?>
                        <li><?= icon('check-circle') ?> <?= e($rule) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<div class="section-title">
    <h2><?= icon('calendar') ?> Prochaines campagnes de recyclage</h2>
    <a href="<?= url('/recyclage/campagnes') ?>" class="btn btn-ghost btn-sm">Toutes les campagnes <?= icon('arrow-right') ?></a>
</div>
<?php if (!$campaigns): ?>
    <?php partial('empty-state', ['message' => 'Aucune campagne programmée', 'iconName' => 'recycle']); ?>
<?php else: ?>
    <div class="card">
        <ul class="list">
            <?php foreach ($campaigns as $rc): ?>
                <li>
                    <a href="<?= url('/recyclage/campagnes#campagne-' . $rc['id']) ?>" class="list-item">
                        <span class="mini-date"><strong><?= date('d', strtotime($rc['campaign_date'])) ?></strong><small><?= e(month_short($rc['campaign_date'])) ?></small></span>
                        <span class="list-item-body">
                            <span class="list-item-title"><?= e($rc['title']) ?></span>
                            <span class="list-item-meta"><?= e(format_time($rc['start_time'])) ?> · <?= e($rc['location']) ?> · <?= (int) $rc['participants_count'] ?> participant(s)</span>
                        </span>
                        <?= status_badge('recycling', $rc['status']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

</div>
