<?php
$ev = $event;
$full = (int) $ev['available_seats'] === 0;
$open = $ev['status'] === 'published' && !$isPast;
$activeReservation = $reservation && in_array($reservation['status'], ['pending', 'confirmed'], true);
$fillRate = percent($ev['capacity'] - $ev['available_seats'], $ev['capacity']);
?>
<nav class="breadcrumb"><a href="<?= url('/evenements') ?>">Événements</a> <?= icon('chevron-right') ?> <span><?= e(excerpt($ev['title'], 50)) ?></span></nav>

<div class="event-hero event-media cat-<?= e($ev['category']) ?> reveal">
    <?php if ($ev['image']): ?><img src="<?= e(upload_url($ev['image'])) ?>" alt=""><?php else: ?><span class="event-media-icon"><?= icon('calendar') ?></span><?php endif; ?>
    <div class="event-hero-content">
        <span class="badge badge-neutral"><?= e(type_label('event_category', $ev['category'])) ?></span>
        <?php if ($ev['status'] !== 'published'): ?> <?= status_badge('event', $ev['status']) ?><?php endif; ?>
        <h1><?= e($ev['title']) ?></h1>
    </div>
</div>

<div class="detail-grid">
    <div class="stack">
        <div class="card reveal">
            <div class="card-header"><h2><?= icon('info') ?> À propos de l'événement</h2></div>
            <div class="card-body">
                <p class="detail-description"><?= e($ev['description']) ?></p>
                <ul class="kv">
                    <li><span><?= icon('calendar') ?> Date</span><strong><?= e(format_date_long($ev['event_date'])) ?></strong></li>
                    <li><span><?= icon('clock') ?> Horaires</span><strong><?= e(format_time($ev['event_time'])) ?><?= $ev['end_time'] ? ' – ' . e(format_time($ev['end_time'])) : '' ?></strong></li>
                    <li><span><?= icon('map-pin') ?> Lieu</span><strong><?= e($ev['location']) ?></strong></li>
                    <li><span><?= icon('building') ?> Organisateur</span><strong><?= e($ev['organizer']) ?></strong></li>
                    <?php if ($ev['association_name']): ?><li><span><?= icon('heart') ?> Association</span><a href="<?= url('/associations/' . (int) $ev['association_id']) ?>"><?= e($ev['association_name']) ?></a></li><?php endif; ?>
                    <li><span><?= icon('check') ?> Inscription</span><strong><?= (int) $ev['requires_approval'] ? 'Sur validation de l’organisateur' : 'Confirmation immédiate' ?></strong></li>
                </ul>
            </div>
        </div>
    </div>

    <aside class="stack">
        <div class="card reveal">
            <div class="card-body seat-meter">
                <span class="big-amount" data-count="<?= (int) $ev['available_seats'] ?>"><?= (int) $ev['available_seats'] ?></span>
                <p class="text-muted">places disponibles sur <?= format_number($ev['capacity']) ?></p>
                <div class="progress"><div class="progress-bar" data-width="<?= $fillRate ?>%"></div></div>
                <p class="form-hint"><?= $fillRate ?> % des places réservées</p>

                <?php if ($activeReservation): ?>
                    <div class="alert alert-success mt-2"><?= icon('check-circle') ?><div><strong>Vous êtes inscrit(e)</strong><p><?= (int) $reservation['seats'] ?> place(s) — <?= e(status_label('reservation', $reservation['status'])) ?></p></div></div>
                    <a href="<?= url('/reservations') ?>" class="btn btn-outline btn-block">Gérer mes réservations</a>
                <?php elseif (!$open): ?>
                    <div class="alert alert-warning mt-2"><?= icon('info') ?><p><?= $isPast ? 'Cet événement est terminé.' : 'Les réservations sont fermées pour cet événement.' ?></p></div>
                <?php elseif ($full): ?>
                    <div class="alert alert-danger mt-2"><?= icon('x-circle') ?><p>Cet événement est complet.</p></div>
                <?php elseif (has_role('citizen')): ?>
                    <form action="<?= url('/evenements/' . (int) $ev['id'] . '/reserver') ?>" method="post" class="mt-2" data-loading
                          data-confirm="Confirmer la réservation pour « <?= e($ev['title']) ?> » ?" data-confirm-label="Réserver" data-confirm-style="primary">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="seats">Nombre de places</label>
                            <select id="seats" name="seats" class="form-control<?= has_error('seats') ?>">
                                <?php for ($i = 1; $i <= min(10, (int) $ev['available_seats']); $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?> place<?= $i > 1 ? 's' : '' ?></option>
                                <?php endfor; ?>
                            </select>
                            <?= field_error('seats') ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label">Réserver ma place</span> <?= icon('ticket') ?></button>
                        <p class="form-hint">Annulation possible jusqu'à <?= (int) RESERVATION_CANCEL_HOURS ?> h avant le début.</p>
                    </form>
                <?php elseif (!is_logged_in()): ?>
                    <a href="<?= url('/connexion') ?>" class="btn btn-primary btn-block mt-2"><?= icon('login') ?> Se connecter pour réserver</a>
                <?php else: ?>
                    <p class="form-hint mt-2">Les réservations sont réservées aux comptes citoyens.</p>
                <?php endif; ?>

                <?php if (has_role('admin')): ?>
                    <div class="mt-2" style="display:grid;gap:.5rem">
                        <a href="<?= url('/administrateur/evenements/' . (int) $ev['id'] . '/participants') ?>" class="btn btn-secondary btn-block"><?= icon('users') ?> Participants</a>
                        <a href="<?= url('/administrateur/evenements/' . (int) $ev['id'] . '/modifier') ?>" class="btn btn-outline btn-block"><?= icon('edit') ?> Modifier</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </aside>
</div>
