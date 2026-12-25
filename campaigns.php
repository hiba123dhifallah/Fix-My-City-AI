<div class="module-page module-page--recycling-campaigns">
<nav class="breadcrumb"><a href="<?= url('/recyclage') ?>">Déchets et recyclage</a> <?= icon('chevron-right') ?> <span>Campagnes</span></nav>
<div class="page-header">
    <div>
        <h1>Campagnes de recyclage</h1>
        <p>Collectes, nettoyages et ateliers organisés par la ville : participez !</p>
    </div>
    <?php if (has_role('agent', 'admin')): ?>
        <div class="page-header-actions"><a href="<?= url('/agent/campagnes') ?>" class="btn btn-secondary"><?= icon('settings') ?> Gérer les campagnes</a></div>
    <?php endif; ?>
</div>

<?php if (!$campaigns): ?>
    <?php partial('empty-state', ['message' => 'Aucune campagne pour le moment', 'iconName' => 'recycle']); ?>
<?php else: ?>
    <div class="grid-cards grid-cards-2">
        <?php foreach ($campaigns as $i => $rc): ?>
            <?php
            $joined = in_array((int) $rc['id'], $joinedIds, true);
            $open = in_array($rc['status'], ['upcoming', 'ongoing'], true) && $rc['campaign_date'] >= date('Y-m-d');
            $full = $rc['max_participants'] !== null && (int) $rc['participants_count'] >= (int) $rc['max_participants'];
            ?>
            <article class="card card-hover reveal" id="campagne-<?= (int) $rc['id'] ?>" data-delay="<?= ($i % 2) * 80 ?>">
                <div class="card-body">
                    <div class="detail-title">
                        <div style="display:flex;gap:1rem;align-items:center">
                            <span class="mini-date"><strong><?= date('d', strtotime($rc['campaign_date'])) ?></strong><small><?= e(month_short($rc['campaign_date'])) ?></small></span>
                            <h3 class="mb-0"><?= e($rc['title']) ?></h3>
                        </div>
                        <?= status_badge('recycling', $rc['status']) ?>
                    </div>
                    <p class="text-muted mt-2"><?= e($rc['description']) ?></p>
                    <ul class="meta-list">
                        <li><?= icon('clock') ?> <?= e(format_date_long($rc['campaign_date'])) ?>, <?= e(format_time($rc['start_time'])) ?><?= $rc['end_time'] ? ' – ' . e(format_time($rc['end_time'])) : '' ?></li>
                        <li><?= icon('map-pin') ?> <?= e($rc['location']) ?></li>
                        <li><?= icon('users') ?> <?= (int) $rc['participants_count'] ?> participant(s)<?= $rc['max_participants'] ? ' sur ' . (int) $rc['max_participants'] . ' places' : '' ?></li>
                    </ul>
                    <div class="event-footer">
                        <?php if ($joined): ?>
                            <span class="seats"><?= icon('check-circle') ?> Vous participez</span>
                            <?php if ($open): ?>
                                <form action="<?= url('/recyclage/campagnes/' . (int) $rc['id'] . '/annuler') ?>" method="post" data-confirm="Annuler votre participation ?" data-confirm-label="Annuler ma participation">
                                    <?= csrf_field() ?><button type="submit" class="btn btn-soft-danger btn-sm">Annuler</button>
                                </form>
                            <?php endif; ?>
                        <?php elseif (!$open): ?>
                            <span class="text-muted"><?= icon('lock') ?> Inscriptions closes</span>
                        <?php elseif ($full): ?>
                            <span class="seats seats-full"><?= icon('x-circle') ?> Complet</span>
                        <?php elseif (has_role('citizen')): ?>
                            <span class="text-muted">Gratuit et ouvert à tous</span>
                            <form action="<?= url('/recyclage/campagnes/' . (int) $rc['id'] . '/participer') ?>" method="post">
                                <?= csrf_field() ?><button type="submit" class="btn btn-primary btn-sm"><span class="btn-label">Participer</span> <?= icon('arrow-right') ?></button>
                            </form>
                        <?php elseif (!is_logged_in()): ?>
                            <a href="<?= url('/connexion') ?>" class="btn btn-outline btn-sm">Se connecter pour participer</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

</div>
