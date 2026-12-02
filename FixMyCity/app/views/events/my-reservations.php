<div class="page-header">
    <div>
        <h1>Mes réservations</h1>
        <p>Retrouvez vos places réservées pour les événements de la ville.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/evenements') ?>" class="btn btn-primary"><?= icon('calendar') ?> Voir l'agenda</a>
    </div>
</div>

<?php if (!$reservations): ?>
    <?php partial('empty-state', ['message' => "Vous n'avez aucune réservation", 'hint' => 'Parcourez l’agenda et réservez votre place en un clic.', 'action' => ['label' => 'Découvrir les événements', 'url' => '/evenements', 'icon' => 'calendar'], 'iconName' => 'ticket']); ?>
<?php else: ?>
    <div class="complaint-list">
        <?php foreach ($reservations as $i => $r): ?>
            <?php $past = $r['event_date'] < date('Y-m-d'); ?>
            <article class="reservation-card reveal <?= $past ? 'past' : '' ?>" data-delay="<?= $i * 60 ?>">
                <span class="mini-date"><strong><?= date('d', strtotime($r['event_date'])) ?></strong><small><?= e(month_short($r['event_date'])) ?></small></span>
                <div class="reservation-body">
                    <h3><a href="<?= url('/evenements/' . (int) $r['event_id']) ?>"><?= e($r['event_title']) ?></a></h3>
                    <div class="complaint-item-meta">
                        <span><?= icon('clock') ?> <?= e(format_date_long($r['event_date'])) ?> à <?= e(format_time($r['event_time'])) ?></span>
                        <span><?= icon('map-pin') ?> <?= e($r['location']) ?></span>
                        <span><?= icon('users') ?> <?= (int) $r['seats'] ?> place(s)</span>
                    </div>
                    <?php if ($r['note'] && $r['status'] === 'rejected'): ?><p class="form-hint">Motif : <?= e($r['note']) ?></p><?php endif; ?>
                </div>
                <div class="reservation-actions">
                    <?= $r['event_status'] === 'cancelled' ? status_badge('event', 'cancelled') : status_badge('reservation', $r['status']) ?>
                    <?php if ($r['can_cancel'] && $r['event_status'] !== 'cancelled'): ?>
                        <form action="<?= url('/reservations/' . (int) $r['id'] . '/annuler') ?>" method="post" data-confirm="Annuler votre réservation pour « <?= e($r['event_title']) ?> » ?" data-confirm-label="Annuler la réservation">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-soft-danger btn-sm"><?= icon('x') ?> Annuler</button>
                        </form>
                    <?php elseif (in_array($r['status'], ['pending', 'confirmed'], true) && !$past): ?>
                        <small class="text-muted">Annulation close (moins de <?= (int) RESERVATION_CANCEL_HOURS ?> h)</small>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
