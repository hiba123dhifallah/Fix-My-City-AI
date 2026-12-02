<?php $reopen = flash_store('_errors') !== []; ?>
<div class="page-header">
    <div>
        <h1>Campagnes de recyclage</h1>
        <p>Créez des campagnes de sensibilisation et de collecte, et consultez les participants.</p>
    </div>
    <div class="page-header-actions">
        <button type="button" class="btn btn-primary" data-modal-open="campaign-modal" data-fill="{}" data-title="Nouvelle campagne"><?= icon('plus') ?> Nouvelle campagne</button>
    </div>
</div>

<?php if ($selected): ?>
    <div class="card mb-2 reveal">
        <div class="card-header">
            <h2><?= icon('users') ?> Participants — <?= e($selected['title']) ?></h2>
            <a href="<?= url(current_path()) ?>" class="btn btn-ghost btn-sm"><?= icon('x') ?> Fermer</a>
        </div>
        <?php if (!$participants): ?>
            <p class="notif-empty"><?= icon('users') ?> Aucun participant inscrit pour le moment.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-responsive">
                    <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Inscrit le</th></tr></thead>
                    <tbody>
                    <?php foreach ($participants as $p): ?>
                        <tr>
                            <td class="td-main"><strong><?= e($p['full_name']) ?></strong></td>
                            <td data-label="E-mail"><?= e($p['email']) ?></td>
                            <td data-label="Téléphone"><?= e($p['phone'] ?? '—') ?></td>
                            <td data-label="Inscrit le"><?= e(format_date($p['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$campaigns): ?>
    <?php partial('empty-state', ['message' => 'Aucune campagne de recyclage', 'hint' => 'Créez la première campagne pour mobiliser les citoyens.', 'iconName' => 'recycle']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Campagne</th><th>Date</th><th>Lieu</th><th>Participants</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($campaigns as $rc): ?>
                <tr>
                    <td class="td-main"><strong class="cell-main"><?= e($rc['title']) ?></strong><span class="cell-sub"><?= e(excerpt($rc['description'], 80)) ?></span></td>
                    <td data-label="Date"><?= e(format_date($rc['campaign_date'])) ?><span class="cell-sub"><?= e(format_time($rc['start_time'])) ?><?= $rc['end_time'] ? ' – ' . e(format_time($rc['end_time'])) : '' ?></span></td>
                    <td data-label="Lieu"><?= e($rc['location']) ?></td>
                    <td data-label="Participants"><strong><?= (int) $rc['participants_count'] ?></strong><?= $rc['max_participants'] ? ' / ' . (int) $rc['max_participants'] : '' ?></td>
                    <td data-label="Statut"><?= status_badge('recycling', $rc['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= e(url(current_path()) . '?participants=' . (int) $rc['id']) ?>" class="btn btn-ghost btn-sm" title="Participants"><?= icon('users') ?></a>
                            <button type="button" class="btn btn-ghost btn-sm" title="Modifier" data-modal-open="campaign-modal" data-title="Modifier la campagne"
                                    data-fill='<?= e(json_encode([
                                        'id' => $rc['id'], 'title' => $rc['title'], 'description' => $rc['description'], 'campaign_date' => $rc['campaign_date'],
                                        'start_time' => substr($rc['start_time'], 0, 5), 'end_time' => $rc['end_time'] ? substr($rc['end_time'], 0, 5) : '',
                                        'location' => $rc['location'], 'max_participants' => $rc['max_participants'], 'status' => $rc['status'],
                                    ], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
                            <form action="<?= url('/agent/campagnes/' . $rc['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer la campagne « <?= e($rc['title']) ?> » et ses inscriptions ?" data-confirm-label="Supprimer">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="modal" id="campaign-modal" aria-hidden="true" role="dialog" aria-modal="true" <?= $reopen ? 'data-autoopen' : '' ?>>
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= url('/agent/campagnes') ?>" novalidate data-validate data-loading>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e(old('id')) ?>">
            <div class="modal-header"><h3><?= old('id') ? 'Modifier la campagne' : 'Nouvelle campagne' ?></h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="rc-title">Titre <span class="req">*</span></label>
                    <input type="text" id="rc-title" name="title" class="form-control<?= has_error('title') ?>" required minlength="5" maxlength="150" value="<?= e(old('title')) ?>">
                    <?= field_error('title') ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="rc-description">Description <span class="req">*</span></label>
                    <textarea id="rc-description" name="description" class="form-control<?= has_error('description') ?>" rows="4" required minlength="15" maxlength="3000"><?= e(old('description')) ?></textarea>
                    <?= field_error('description') ?>
                </div>
                <div class="form-row-3">
                    <div class="form-group">
                        <label class="form-label" for="rc-date">Date <span class="req">*</span></label>
                        <input type="date" id="rc-date" name="campaign_date" class="form-control<?= has_error('campaign_date') ?>" required value="<?= e(old('campaign_date')) ?>">
                        <?= field_error('campaign_date') ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rc-start">Début <span class="req">*</span></label>
                        <input type="time" id="rc-start" name="start_time" class="form-control<?= has_error('start_time') ?>" required value="<?= e(old('start_time')) ?>">
                        <?= field_error('start_time') ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rc-end">Fin</label>
                        <input type="time" id="rc-end" name="end_time" class="form-control<?= has_error('end_time') ?>" value="<?= e(old('end_time')) ?>">
                        <?= field_error('end_time') ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="rc-location">Lieu <span class="req">*</span></label>
                    <input type="text" id="rc-location" name="location" class="form-control<?= has_error('location') ?>" required maxlength="255" value="<?= e(old('location')) ?>">
                    <?= field_error('location') ?>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="rc-max">Participants max.</label>
                        <input type="number" id="rc-max" name="max_participants" class="form-control<?= has_error('max_participants') ?>" min="1" value="<?= e(old('max_participants')) ?>" placeholder="Illimité">
                        <?= field_error('max_participants') ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rc-status">Statut</label>
                        <select id="rc-status" name="status" class="form-control">
                            <?php foreach (status_options('recycling') as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= selected($value, old('status', 'upcoming')) ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
                <button type="submit" class="btn btn-primary"><span class="btn-label">Enregistrer</span></button>
            </div>
        </form>
    </div>
</div>
