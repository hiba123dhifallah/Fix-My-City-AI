<?php $c = $complaint; ?>
<nav class="breadcrumb">
    <a href="<?= url('/citoyen/reclamations') ?>">Mes réclamations</a> <?= icon('chevron-right') ?> <span><?= e($c['reference']) ?></span>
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
                            <span><?= icon('map-pin') ?> <?= e($c['location']) ?></span>
                            <span><?= icon('clock') ?> <?= e(format_date($c['created_at'], true)) ?></span>
                        </div>
                    </div>
                    <?= status_badge('complaint', $c['status']) ?>
                </div>
                <div class="mt-3"><?php partial('status-track', ['status' => $c['status']]); ?></div>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h2><?= icon('file') ?> Description</h2></div>
            <div class="card-body">
                <p class="detail-description"><?= e($c['description']) ?></p>
                <?php partial('photo', ['src' => $c['photo'], 'alt' => 'Photo de la réclamation', 'iconName' => 'camera']); ?>
            </div>
        </div>

        <div class="card reveal" id="reponses">
            <div class="card-header"><h2><?= icon('message') ?> Réponses des services municipaux</h2><span class="badge badge-neutral"><?= count($responses) ?></span></div>
            <div class="card-body">
                <?php if (!$responses): ?>
                    <?php partial('empty-state', ['message' => 'Pas encore de réponse', 'hint' => 'Vous serez notifié dès qu’un agent répondra à votre réclamation.', 'iconName' => 'message']); ?>
                <?php else: ?>
                    <div class="thread">
                        <?php foreach ($responses as $r): ?>
                            <div class="message agent">
                                <span class="avatar"><?= e(initials($r['full_name'] ?? 'Agent')) ?></span>
                                <div class="message-bubble">
                                    <div class="message-head"><strong><?= e($r['full_name'] ?? 'Agent municipal') ?> · <?= e(status_label('role', $r['role'] ?? 'agent')) ?></strong><small><?= e(format_date($r['created_at'], true)) ?></small></div>
                                    <p><?= e($r['message']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="stack">
        <div class="card reveal">
            <div class="card-header"><h3><?= icon('info') ?> Informations</h3></div>
            <div class="card-body">
                <ul class="kv">
                    <li><span>Statut</span><?= status_badge('complaint', $c['status']) ?></li>
                    <li><span>Service</span><strong><?= e($c['department_name'] ?? 'En cours d’orientation') ?></strong></li>
                    <li><span>Agent responsable</span><strong><?= e($c['agent_name'] ?? 'Non attribué') ?></strong></li>
                    <li><span>Dernière mise à jour</span><strong><?= e(time_ago($c['updated_at'])) ?></strong></li>
                    <?php if ($c['resolved_at']): ?><li><span>Résolue le</span><strong><?= e(format_date($c['resolved_at'])) ?></strong></li><?php endif; ?>
                </ul>
                <?php if ($c['status'] === 'pending'): ?>
                    <div class="mt-2" style="display:flex;gap:.5rem;flex-wrap:wrap">
                        <a href="<?= url('/citoyen/reclamations/' . $c['id'] . '/modifier') ?>" class="btn btn-outline btn-sm"><?= icon('edit') ?> Modifier</a>
                        <form action="<?= url('/citoyen/reclamations/' . $c['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer définitivement cette réclamation ?" data-confirm-label="Supprimer">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-soft-danger btn-sm"><?= icon('trash') ?> Supprimer</button>
                        </form>
                    </div>
                    <p class="form-hint">Modification possible tant que la réclamation est en attente.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($c['latitude'] !== null): ?>
            <div class="card reveal">
                <div class="card-header"><h3><?= icon('map-pin') ?> Localisation</h3></div>
                <div class="card-body">
                    <div class="map map-sm" data-map-view data-lat="<?= e($c['latitude']) ?>" data-lng="<?= e($c['longitude']) ?>" data-label="<?= e($c['location']) ?>">
                        <p class="map-fallback"><?= icon('globe') ?> Carte indisponible hors connexion.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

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
                                <small><?= e(format_date($h['created_at'], true)) ?></small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </aside>
</div>
