<?php
/** Carte événement. Variables : $event, $delay */
$full = (int) $event['available_seats'] === 0;
?>
<article class="event-card reveal" data-delay="<?= (int) ($delay ?? 0) ?>">
    <a href="<?= url('/evenements/' . (int) $event['id']) ?>" class="event-media cat-<?= e($event['category']) ?>">
        <?php if ($event['image']): ?>
            <img src="<?= e(upload_url($event['image'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="event-media-icon"><?= icon('calendar') ?></span>
        <?php endif; ?>
        <span class="date-badge">
            <strong><?= date('d', strtotime($event['event_date'])) ?></strong>
            <small><?= e(month_short($event['event_date'])) ?></small>
        </span>
    </a>
    <div class="event-body">
        <span class="event-category"><?= e(type_label('event_category', $event['category'])) ?></span>
        <h3><a href="<?= url('/evenements/' . (int) $event['id']) ?>"><?= e($event['title']) ?></a></h3>
        <ul class="meta-list">
            <li><?= icon('clock') ?> <?= e(format_date($event['event_date'])) ?> à <?= e(format_time($event['event_time'])) ?></li>
            <li><?= icon('map-pin') ?> <?= e($event['location']) ?></li>
        </ul>
        <div class="event-footer">
            <span class="seats <?= $full ? 'seats-full' : '' ?>">
                <?= icon('users') ?>
                <?= $full ? 'Complet' : format_number($event['available_seats']) . ' place' . ($event['available_seats'] > 1 ? 's' : '') . ' disponible' . ($event['available_seats'] > 1 ? 's' : '') ?>
            </span>
            <a href="<?= url('/evenements/' . (int) $event['id']) ?>" class="btn btn-sm btn-outline">Détails</a>
        </div>
    </div>
</article>
