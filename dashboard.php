<?php
$a = $association;
$approved = $a['status'] === 'approved';
$totalCollected = array_sum(array_map(static fn ($c) => (float) $c['collected_amount'], $campaigns));
?>
<div class="page-header">
    <div>
        <h1><?= e($a['name']) ?></h1>
        <p>Espace de gestion de votre association · <?= status_badge('association', $a['status']) ?></p>
    </div>
    <div class="page-header-actions">
        <?php if ($approved): ?>
            <a href="<?= url('/associations/' . $a['id']) ?>" class="btn btn-outline"><?= icon('eye') ?> Fiche publique</a>
            <a href="<?= url('/donations/creer') ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvelle campagne</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($a['status'] === 'pending'): ?>
    <div class="alert alert-warning"><?= icon('clock') ?><div><strong>Demande en cours d'examen</strong><p>L'administration vérifie votre dossier. Vous serez notifié dès sa validation.</p></div></div>
<?php elseif ($a['status'] === 'rejected'): ?>
    <div class="alert alert-danger"><?= icon('x-circle') ?><div><strong>Demande refusée</strong><p>Motif : <?= e($a['rejection_reason'] ?? 'non précisé') ?>. Corrigez votre profil ci-dessous pour soumettre à nouveau.</p></div></div>
<?php elseif ($a['status'] === 'suspended'): ?>
    <div class="alert alert-danger"><?= icon('lock') ?><p>Votre association est suspendue. Contactez l'administration.</p></div>
<?php endif; ?>

<div class="stats-grid stats-grid-3">
    <?php partial('stat-card', ['value' => count($campaigns), 'label' => 'Campagnes', 'iconName' => 'gift', 'tone' => 'rose']); ?>
    <?php partial('stat-card', ['value' => $totalCollected, 'label' => 'Montant collecté (' . CURRENCY . ')', 'iconName' => 'coins', 'tone' => 'green', 'delay' => 80]); ?>
    <?php partial('stat-card', ['value' => count($activities), 'label' => 'Activités publiées', 'iconName' => 'activity', 'tone' => 'blue', 'delay' => 160]); ?>
</div>

<div class="tabs" data-tabs>
    <button type="button" class="tab active" data-tab="campagnes"><?= icon('gift') ?> Campagnes</button>
    <button type="button" class="tab" data-tab="contributions"><?= icon('coins') ?> Contributions</button>
    <button type="button" class="tab" data-tab="activites"><?= icon('activity') ?> Activités</button>
    <button type="button" class="tab" data-tab="profil"><?= icon('edit') ?> Profil</button>
</div>

<section class="tab-panel active" id="campagnes">
    <?php if (!$campaigns): ?>
        <?php partial('empty-state', ['message' => 'Aucune campagne de dons', 'hint' => $approved ? 'Lancez votre première collecte solidaire.' : 'Disponible après validation de votre association.', 'action' => $approved ? ['label' => 'Créer une campagne', 'url' => '/donations/creer'] : null, 'iconName' => 'gift']); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-responsive">
                <thead><tr><th>Campagne</th><th>Collecte</th><th>Période</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($campaigns as $c): ?>
                    <?php $rate = percent($c['collected_amount'], $c['goal_amount']); ?>
                    <tr>
                        <td class="td-main"><a href="<?= url('/donations/' . $c['id']) ?>" class="cell-main"><?= e($c['title']) ?></a><span class="cell-sub"><?= (int) $c['donors_count'] ?> contributeur(s)</span></td>
                        <td data-label="Collecte" style="min-width:170px">
                            <div class="progress-info"><span><?= e(format_money($c['collected_amount'])) ?></span><strong><?= $rate ?> %</strong></div>
                            <div class="progress" style="margin:.3rem 0 0"><div class="progress-bar" data-width="<?= $rate ?>%"></div></div>
                        </td>
                        <td data-label="Période"><?= e(format_date($c['start_date'])) ?> → <?= e(format_date($c['end_date'])) ?></td>
                        <td data-label="Statut"><?= status_badge('campaign', $c['status']) ?></td>
                        <td><div class="table-actions"><a href="<?= url('/donations/' . $c['id'] . '/modifier') ?>" class="btn btn-ghost btn-sm" title="Modifier"><?= icon('edit') ?></a></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="tab-panel" id="contributions">
    <div class="info-banner"><?= icon('info') ?><p>Les contributions sont des <strong>promesses de dons</strong> : aucun paiement n'est encaissé en ligne. Marquez une promesse comme « Reçu » lorsque vous avez effectivement reçu le don.</p></div>
    <?php if (!$contributions): ?>
        <?php partial('empty-state', ['message' => 'Aucune contribution pour le moment', 'iconName' => 'coins']); ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-responsive">
                <thead><tr><th>Donateur</th><th>Campagne</th><th>Montant</th><th>Date</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($contributions as $d): ?>
                    <tr>
                        <td class="td-main"><strong><?= (int) $d['is_anonymous'] ? 'Donateur anonyme' : e($d['full_name'] ?? 'Compte supprimé') ?></strong>
                            <?php if (!(int) $d['is_anonymous'] && $d['email']): ?><span class="cell-sub"><?= e($d['email']) ?></span><?php endif; ?>
                            <?php if ($d['message']): ?><span class="cell-sub">« <?= e($d['message']) ?> »</span><?php endif; ?></td>
                        <td data-label="Campagne"><?= e($d['campaign_title']) ?></td>
                        <td data-label="Montant"><strong><?= e(format_money($d['amount'])) ?></strong></td>
                        <td data-label="Date"><?= e(format_date($d['created_at'])) ?></td>
                        <td data-label="Statut"><?= status_badge('donation', $d['status']) ?></td>
                        <td>
                            <form action="<?= url('/contributions/' . (int) $d['id'] . '/statut') ?>" method="post" class="inline-form">
                                <?= csrf_field() ?>
                                <select name="status" class="form-control" aria-label="Statut de la contribution">
                                    <?php foreach (status_options('donation') as $value => $label): ?>
                                        <option value="<?= e($value) ?>"<?= selected($value, $d['status']) ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-ghost btn-sm"><?= icon('check') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="tab-panel" id="activites">
    <div class="dash-grid">
        <div class="card">
            <div class="card-header"><h2><?= icon('activity') ?> Activités publiées</h2></div>
            <?php if (!$activities): ?>
                <?php partial('empty-state', ['message' => 'Aucune activité publiée', 'iconName' => 'activity']); ?>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($activities as $act): ?>
                        <li class="list-item">
                            <span class="list-item-body">
                                <span class="list-item-title"><?= e($act['title']) ?></span>
                                <span class="list-item-meta"><?= e(format_date($act['activity_date'] ?? $act['created_at'])) ?><?= $act['location'] ? ' · ' . e($act['location']) : '' ?></span>
                            </span>
                            <form action="<?= url('/associations/activites/' . (int) $act['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer l'activité « <?= e($act['title']) ?> » ?" data-confirm-label="Supprimer">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="card">
            <div class="card-header"><h2><?= icon('plus') ?> Publier une activité</h2></div>
            <div class="card-body">
                <?php if (!$approved): ?>
                    <p class="text-muted"><?= icon('lock') ?> Disponible après validation de votre association.</p>
                <?php else: ?>
                    <form action="<?= url('/associations/mon-espace/activites') ?>" method="post" novalidate data-validate data-loading>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="act-title">Titre <span class="req">*</span></label>
                            <input type="text" id="act-title" name="title" class="form-control<?= has_error('title') ?>" required minlength="5" maxlength="150" value="<?= e(old('title')) ?>">
                            <?= field_error('title') ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="act-desc">Description <span class="req">*</span></label>
                            <textarea id="act-desc" name="description" class="form-control<?= has_error('description') ?>" rows="4" required minlength="10" maxlength="3000"><?= e(old('description')) ?></textarea>
                            <?= field_error('description') ?>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label" for="act-date">Date</label><input type="date" id="act-date" name="activity_date" class="form-control" value="<?= e(old('activity_date')) ?>"></div>
                            <div class="form-group"><label class="form-label" for="act-loc">Lieu</label><input type="text" id="act-loc" name="location" class="form-control" maxlength="255" value="<?= e(old('location')) ?>"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><span class="btn-label">Publier</span></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="tab-panel" id="profil">
    <form action="<?= url('/associations/mon-espace/profil') ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
        <?= csrf_field() ?>
        <div class="card"><div class="card-body"><?php partial('association-form', ['association' => $a]); ?></div></div>
        <aside class="card"><div class="card-body">
            <?php partial('photo-upload', ['name' => 'logo', 'label' => 'Logo', 'current' => $a['logo']]); ?>
            <button type="submit" class="btn btn-primary btn-block"><span class="btn-label">Enregistrer le profil</span></button>
        </div></aside>
    </form>
</section>
