<?php $base = $event ? '/administrateur/evenements/' . $event['id'] . '/participants' : '/administrateur/reservations'; ?>
<?php if ($event): ?>
    <nav class="breadcrumb"><a href="<?= url('/administrateur/evenements') ?>">Événements</a> <?= icon('chevron-right') ?> <span>Participants</span></nav>
<?php endif; ?>
<div class="page-header">
    <div>
        <h1><?= $event ? e($event['title']) : 'Réservations' ?></h1>
        <p><?= $event
                ? e(format_date_long($event['event_date'])) . ' · ' . (int) $reserved . ' place(s) réservée(s) sur ' . (int) $event['capacity']
                : 'Toutes les réservations des événements. Acceptez ou refusez les demandes en attente.' ?></p>
    </div>
    <?php if ($event): ?>
        <div class="page-header-actions">
            <a href="<?= url('/evenements/' . $event['id']) ?>" class="btn btn-outline"><?= icon('eye') ?> Voir l'événement</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($event): ?>
    <div class="card mb-2"><div class="card-body">
        <div class="progress-info"><span>Taux de remplissage</span><strong><?= percent($reserved, $event['capacity']) ?> %</strong></div>
        <div class="progress"><div class="progress-bar" data-width="<?= percent($reserved, $event['capacity']) ?>%"></div></div>
    </div></div>
<?php endif; ?>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Nom, e-mail<?= $event ? '' : ' ou événement' ?>…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="status" class="form-control" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (status_options('reservation') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['status']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune réservation', 'iconName' => 'ticket']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Participant</th><?php if (!$event): ?><th>Événement</th><?php endif; ?><th>Places</th><th>Demandée le</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $r): ?>
                <tr>
                    <td class="td-main"><strong class="cell-main"><?= e($r['full_name']) ?></strong><span class="cell-sub"><?= e($r['email']) ?> · <?= e($r['phone'] ?? '') ?></span></td>
                    <?php if (!$event): ?>
                        <td data-label="Événement"><a href="<?= url('/administrateur/evenements/' . (int) $r['event_id'] . '/participants') ?>"><?= e($r['event_title']) ?></a><span class="cell-sub"><?= e(format_date($r['event_date'])) ?></span></td>
                    <?php endif; ?>
                    <td data-label="Places"><strong><?= (int) $r['seats'] ?></strong></td>
                    <td data-label="Demandée le"><?= e(format_date($r['created_at'], true)) ?></td>
                    <td data-label="Statut"><?= status_badge('reservation', $r['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <?php if ($r['status'] !== 'confirmed'): ?>
                                <form action="<?= url('/administrateur/reservations/' . (int) $r['id'] . '/statut') ?>" method="post">
                                    <?= csrf_field() ?><input type="hidden" name="status" value="confirmed">
                                    <button type="submit" class="btn btn-primary btn-sm" title="Accepter"><?= icon('check') ?> Accepter</button>
                                </form>
                            <?php endif; ?>
                            <?php if (in_array($r['status'], ['pending', 'confirmed'], true)): ?>
                                <form action="<?= url('/administrateur/reservations/' . (int) $r['id'] . '/statut') ?>" method="post" data-confirm="Refuser la réservation de <?= e($r['full_name']) ?> ? Les places seront libérées." data-confirm-label="Refuser">
                                    <?= csrf_field() ?><input type="hidden" name="status" value="rejected">
                                    <button type="submit" class="btn btn-soft-danger btn-sm" title="Refuser"><?= icon('x') ?> Refuser</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
