<?php
$p = $intervention;
$isStaff = has_role('agent', 'admin');
$back = $isStaff ? (has_role('admin') ? '/administrateur/parcs' : '/agent/parcs') : '/parcs';
?>
<nav class="breadcrumb"><a href="<?= url($back) ?>">Parcs et jardins</a> <?= icon('chevron-right') ?> <span><?= e($p['reference']) ?></span></nav>

<div class="detail-grid">
    <div class="stack">
        <div class="card reveal">
            <div class="card-body">
                <div class="detail-title">
                    <div>
                        <span class="ref"><?= e($p['reference']) ?></span>
                        <h1><?= e($p['title']) ?></h1>
                        <div class="detail-meta">
                            <span><?= icon('tree') ?> <?= e($p['park_name']) ?></span>
                            <span><?= icon('layers') ?> <?= e(type_label('park_issue', $p['issue_type'])) ?></span>
                            <span><?= icon('clock') ?> <?= e(format_date($p['created_at'], true)) ?></span>
                        </div>
                    </div>
                    <?= status_badge('park', $p['status']) ?>
                </div>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h2><?= icon('file') ?> Description</h2></div>
            <div class="card-body">
                <p class="detail-description"><?= e($p['description']) ?></p>
                <p><?= icon('map-pin') ?> <strong><?= e($p['location']) ?></strong></p>
                <?php if ($p['after_photo']): ?>
                    <div class="photos-compare">
                        <figure><?php partial('photo', ['src' => $p['photo'], 'alt' => 'Avant intervention']); ?><figcaption>Avant</figcaption></figure>
                        <figure><?php partial('photo', ['src' => $p['after_photo'], 'alt' => 'Après intervention']); ?><figcaption>Après intervention</figcaption></figure>
                    </div>
                <?php else: ?>
                    <?php partial('photo', ['src' => $p['photo'], 'alt' => 'Photo du signalement', 'iconName' => 'camera']); ?>
                <?php endif; ?>
                <?php if ($p['latitude'] !== null): ?>
                    <div class="map map-sm mt-2" data-map-view data-lat="<?= e($p['latitude']) ?>" data-lng="<?= e($p['longitude']) ?>" data-label="<?= e($p['park_name']) ?>">
                        <p class="map-fallback"><?= icon('globe') ?> Carte indisponible hors connexion.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($p['report']): ?>
            <div class="card reveal">
                <div class="card-header"><h2><?= icon('check-circle') ?> Compte rendu d'intervention</h2></div>
                <div class="card-body"><p class="detail-description mb-0"><?= e($p['report']) ?></p></div>
            </div>
        <?php endif; ?>

        <?php if ($canManage): ?>
            <div class="card reveal" id="gestion">
                <div class="card-header"><h2><?= icon('tool') ?> Organiser l'intervention</h2></div>
                <div class="card-body">
                    <form action="<?= url('/agent/parcs/' . $p['id']) ?>" method="post" enctype="multipart/form-data" novalidate data-loading>
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="status">Statut</label>
                                <select id="status" name="status" class="form-control<?= has_error('status') ?>" data-status-select>
                                    <?php foreach (status_options('park') as $value => $label): ?>
                                        <option value="<?= e($value) ?>"<?= selected($value, old('status', $p['status'])) ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="team_id">Équipe de jardinage</label>
                                <select id="team_id" name="team_id" class="form-control<?= has_error('team_id') ?>">
                                    <option value="">— Aucune —</option>
                                    <?php foreach ($teams as $t): ?>
                                        <option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], old('team_id', $p['team_id'])) ?>><?= e($t['name']) ?> — <?= e($t['specialty']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= field_error('team_id') ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="scheduled_date">Date d'intervention</label>
                            <input type="date" id="scheduled_date" name="scheduled_date" class="form-control<?= has_error('scheduled_date') ?>" value="<?= e(old('scheduled_date', $p['scheduled_date'] ?? '')) ?>">
                            <?= field_error('scheduled_date') ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="report">Compte rendu <small class="text-muted">(obligatoire pour « Terminée »)</small></label>
                            <textarea id="report" name="report" class="form-control<?= has_error('report') ?>" rows="4" maxlength="3000" data-counter><?= e(old('report', $p['report'] ?? '')) ?></textarea>
                            <?= field_error('report') ?>
                        </div>
                        <div data-show-for="in_progress,completed">
                            <?php partial('photo-upload', ['name' => 'after_photo', 'label' => 'Photo après intervention', 'current' => $p['after_photo']]); ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="note">Note de suivi (visible dans l'historique)</label>
                            <input type="text" id="note" name="note" class="form-control" maxlength="1000" value="<?= e(old('note')) ?>" placeholder="Ex. : passage prévu en matinée">
                        </div>
                        <div class="form-actions"><button type="submit" class="btn btn-primary"><span class="btn-label">Enregistrer</span> <?= icon('check') ?></button></div>
                    </form>
                </div>
            </div>
        <?php elseif ($isStaff): ?>
            <div class="info-banner"><?= icon('lock') ?><p>Cette intervention est gérée par un autre agent : consultation seule.</p></div>
        <?php endif; ?>
    </div>

    <aside class="stack">
        <div class="card reveal">
            <div class="card-header"><h3><?= icon('info') ?> Suivi</h3></div>
            <div class="card-body">
                <ul class="kv">
                    <li><span>Statut</span><?= status_badge('park', $p['status']) ?></li>
                    <li><span>Équipe</span><strong><?= e($p['team_name'] ?? 'Non affectée') ?></strong></li>
                    <li><span>Date prévue</span><strong><?= e(format_date($p['scheduled_date'])) ?></strong></li>
                    <li><span>Agent</span><strong><?= e($p['agent_name'] ?? 'Non attribué') ?></strong></li>
                    <?php if ($p['completed_at']): ?><li><span>Terminée le</span><strong><?= e(format_date($p['completed_at'])) ?></strong></li><?php endif; ?>
                    <?php if ($isStaff): ?><li><span>Signalé par</span><strong><?= e($p['citizen_name']) ?></strong></li><?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="card reveal">
            <div class="card-header"><h3><?= icon('clock') ?> Historique</h3></div>
            <div class="card-body">
                <ol class="timeline">
                    <?php foreach ($updates as $u): ?>
                        <li class="timeline-item">
                            <span class="timeline-dot"></span>
                            <div class="timeline-body">
                                <strong><?= e(status_label('park', $u['status'])) ?></strong>
                                <?php if ($u['note']): ?><p><?= e($u['note']) ?></p><?php endif; ?>
                                <small><?= e($u['full_name'] ?? 'Système') ?> · <?= e(format_date($u['created_at'], true)) ?></small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </aside>
</div>
