<?php
/** Carte de campagne de dons. Variables : $c, $delay */
$rate = percent($c['collected_amount'], $c['goal_amount']);
$daysLeft = (int) floor((strtotime($c['end_date']) - strtotime(date('Y-m-d'))) / 86400);
?>
<article class="campaign-card reveal" data-delay="<?= (int) ($delay ?? 0) ?>">
    <a href="<?= url('/donations/' . $c['id']) ?>" class="campaign-media">
        <?php if ($c['image']): ?><img src="<?= e(upload_url($c['image'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon('gift') ?><?php endif; ?>
    </a>
    <div class="campaign-body">
        <span class="campaign-org"><?= e($c['association_name']) ?></span>
        <h3><a href="<?= url('/donations/' . $c['id']) ?>"><?= e($c['title']) ?></a></h3>
        <div class="progress"><div class="progress-bar" data-width="<?= $rate ?>%"></div></div>
        <div class="progress-info">
            <span><strong><?= e(format_money($c['collected_amount'])) ?></strong> sur <?= e(format_money($c['goal_amount'])) ?></span>
            <strong><?= $rate ?> %</strong>
        </div>
        <div class="event-footer">
            <span class="text-muted" style="font-size:.84rem"><?= icon('users') ?> <?= (int) $c['donors_count'] ?> contributeur(s)</span>
            <?php if ($c['status'] === 'active' && $daysLeft >= 0): ?>
                <span class="badge badge-success"><?= $daysLeft === 0 ? 'Dernier jour' : $daysLeft . ' j restants' ?></span>
            <?php else: ?>
                <?= status_badge('campaign', $c['status'] === 'active' ? 'completed' : $c['status']) ?>
            <?php endif; ?>
        </div>
    </div>
</article>
