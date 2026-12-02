<?php
$c = $complaint;
$backUrl = has_role('admin') ? '/administrateur/reclamations' : '/agent/reclamations';
?>
<nav class="breadcrumb">
    <a href="<?= url($backUrl) ?>">Réclamations</a> <?= icon('chevron-right') ?> <span><?= e($c['reference']) ?></span>
</nav>

<div class="detail-grid">
    <div class="stack">
        <div class="card reveal">
            <div class="card-body">
                <div class="detail-title">
                    <div>
                        <span class="ref"><?= e($c['reference']) ?></span>
                        <h1><?= e($c['title']) ?></h1>
                        <div class="detail-meta">
                            <span><?= icon('layers') ?> <?= e($c['category_name']) ?></span>
                            <span><?= icon('clock') ?> <?= e(format_date($c['created_at'], true)) ?></span>
                            <span class="priority-<?= e($c['priority']) ?>"><?= icon('alert') ?> Priorité <?= e(mb_strtolower(status_label('priority', $c['priority']))) ?></span>
                        </div>
                    </div>
                    <?= status_badge('complaint', $c['status']) ?>
                </div>
                <div class="mt-3"><?php partial('status-track', ['status' => $c['status']]); ?></div>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h2><?= icon('file') ?> Description et photo</h2></div>
            <div class="card-body">
                <p class="detail-description"><?= e($c['description']) ?></p>
                <?php partial('photo', ['src' => $c['photo'], 'alt' => 'Photo jointe par le citoyen', 'iconName' => 'camera']); ?>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h2><?= icon('map-pin') ?> Localisation</h2></div>
            <div class="card-body">
                <p><strong><?= e($c['location']) ?></strong></p>
                <?php if ($c['latitude'] !== null): ?>
                    <div class="map" data-map-view data-lat="<?= e($c['latitude']) ?>" data-lng="<?= e($c['longitude']) ?>" data-label="<?= e($c['location']) ?>">
                        <p class="map-fallback"><?= icon('globe') ?> Carte indisponible hors connexion (<?= e($c['latitude']) ?>, <?= e($c['longitude']) ?>).</p>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">Le citoyen n'a pas placé de repère sur la carte.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card reveal" id="reponses">
            <div class="card-header"><h2><?= icon('message') ?> Échanges avec le citoyen</h2><span class="badge badge-neutral"><?= count($responses) ?></span></div>
            <div class="card-body">
                <?php if ($responses): ?>
                    <div class="thread mb-2">
                        <?php foreach ($responses as $r): ?>
                            <div class="message agent">
                                <span class="avatar"><?= e(initials($r['full_name'] ?? 'A')) ?></span>
                                <div class="message-bubble">
                                    <div class="message-head"><strong><?= e($r['full_name'] ?? 'Agent') ?></strong><small><?= e(format_date($r['created_at'], true)) ?></small></div>
                                    <p><?= e($r['message']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($canManage): ?>
                    <form action="<?= url('/agent/reclamations/' . $c['id'] . '/reponses') ?>" method="post" novalidate data-validate data-loading>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="message">Répondre au citoyen</label>
                            <textarea id="message" name="message" class="form-control<?= has_error('message') ?>" rows="4" minlength="5" maxlength="3000" required data-counter
                                      placeholder="Informez le citoyen des actions prévues ou réalisées…"><?= e(old('message')) ?></textarea>
                            <?= field_error('message') ?>
                        </div>
                        <div class="form-actions"><button type="submit" class="btn btn-primary"><span class="btn-label">Envoyer la réponse</span> <?= icon('send') ?></button></div>
                    </form>
                <?php else: ?>
                    <p class="text-muted mb-0"><?= icon('lock') ?> Ce dossier est géré par un autre agent : consultation seule.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="stack">
        <?php if ($canManage): ?>
            <div class="card reveal">
                <div class="card-header"><h3><?= icon('refresh') ?> Traitement</h3></div>
                <div class="card-body">
                    <?php if ($c['agent_id'] === null && has_role('agent')): ?>
                        <form action="<?= url('/agent/reclamations/' . $c['id'] . '/prendre-en-charge') ?>" method="post" class="mb-2">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-secondary btn-block"><?= icon('user-plus') ?> Prendre en charge</button>
                        </form>
                    <?php endif; ?>
                    <form action="<?= url('/agent/reclamations/' . $c['id'] . '/statut') ?>" method="post" novalidate data-loading>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="status">Statut</label>
                            <select id="status" name="status" class="form-control<?= has_error('status') ?>">
                                <?php foreach (status_options('complaint') as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= selected($value, old('status', $c['status'])) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="priority">Priorité</label>
                            <select id="priority" name="priority" class="form-control">
                                <?php foreach (status_options('priority') as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= selected($value, $c['priority']) ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="note">Commentaire (historique)</label>
                            <input type="text" id="note" name="note" class="form-control<?= has_error('note') ?>" maxlength="255" value="<?= e(old('note')) ?>" placeholder="Obligatoire en cas de refus">
                            <?= field_error('note') ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><span class="btn-label">Mettre à jour</span></button>
                    </form>
                </div>
            </div>

            <div class="card reveal">
                <div class="card-header"><h3><?= icon('building') ?> Affecter un service</h3></div>
                <div class="card-body">
                    <form action="<?= url('/agent/reclamations/' . $c['id'] . '/service') ?>" method="post" data-confirm="Transférer cette réclamation au service sélectionné ?" data-confirm-label="Transférer" data-confirm-style="primary">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <select name="department_id" class="form-control" aria-label="Service municipal" required>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $c['department_id']) ?>><?= e($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline btn-block"><?= icon('send') ?> Affecter</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if (has_role('admin')): ?>
            <div class="card reveal">
                <div class="card-header"><h3><?= icon('user-plus') ?> Agent responsable</h3></div>
                <div class="card-body">
                    <form action="<?= url('/administrateur/reclamations/' . $c['id'] . '/agent') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <select name="agent_id" class="form-control" aria-label="Agent">
                                <option value="">— Aucun agent —</option>
                                <?php foreach ($agents as $a): ?>
                                    <option value="<?= (int) $a['id'] ?>"<?= selected($a['id'], $c['agent_id']) ?>><?= e($a['full_name']) ?> (<?= e($a['department_name'] ?? 'sans service') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline btn-block">Affecter l'agent</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card reveal">
            <div class="card-header"><h3><?= icon('user') ?> Citoyen</h3></div>
            <div class="card-body">
                <ul class="kv">
                    <li><span>Nom</span><strong><?= e($c['citizen_name']) ?></strong></li>
                    <li><span>E-mail</span><a href="mailto:<?= e($c['citizen_email']) ?>"><?= e($c['citizen_email']) ?></a></li>
                    <li><span>Téléphone</span><strong><?= e($c['citizen_phone'] ?? '—') ?></strong></li>
                    <li><span>Service</span><strong><?= e($c['department_name'] ?? 'Non orientée') ?></strong></li>
                    <li><span>Agent</span><strong><?= e($c['agent_name'] ?? 'Non attribué') ?></strong></li>
                </ul>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h3><?= icon('clock') ?> Historique</h3></div>
            <div class="card-body">
                <ol class="timeline">
                    <?php foreach ($history as $h): ?>
                        <li class="timeline-item">
                            <span class="timeline-dot"></span>
                            <div class="timeline-body">
                                <strong><?= e($h['old_status'] === $h['new_status'] ? 'Mise à jour' : status_label('complaint', $h['new_status'])) ?></strong>
                                <?php if ($h['note']): ?><p><?= e($h['note']) ?></p><?php endif; ?>
                                <small><?= e($h['full_name'] ?? 'Système') ?> · <?= e(format_date($h['created_at'], true)) ?></small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>

        <?php if (has_role('admin')): ?>
            <form action="<?= url('/administrateur/reclamations/' . $c['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer définitivement cette réclamation, son historique et ses réponses ?" data-confirm-label="Supprimer">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-soft-danger btn-block"><?= icon('trash') ?> Supprimer la réclamation</button>
            </form>
        <?php endif; ?>
    </aside>
</div>
