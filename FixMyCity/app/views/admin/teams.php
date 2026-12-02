<div class="page-header">
    <div>
        <h1>Équipes d'intervention</h1>
        <p>Équipes de jardinage, d'arrosage et d'élagage affectées aux interventions dans les parcs.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/administrateur/parcs') ?>" class="btn btn-outline"><?= icon('tree') ?> Interventions</a>
        <button type="button" class="btn btn-primary" data-modal-open="team-modal" data-fill='{"members_count":1,"is_active":1}' data-title="Nouvelle équipe"><?= icon('plus') ?> Ajouter une équipe</button>
    </div>
</div>

<?php if (!$teams): ?>
    <?php partial('empty-state', ['message' => 'Aucune équipe', 'iconName' => 'users']); ?>
<?php else: ?>
    <div class="grid-cards">
        <?php foreach ($teams as $i => $t): ?>
            <article class="card card-hover reveal" data-delay="<?= ($i % 3) * 80 ?>">
                <div class="card-body">
                    <div class="detail-title">
                        <div style="display:flex;gap:.8rem;align-items:center">
                            <span class="stat-icon tone-teal"><?= icon('users') ?></span>
                            <div><h3 class="mb-0" style="font-size:1.05rem"><?= e($t['name']) ?></h3><span class="text-muted" style="font-size:.85rem"><?= e($t['specialty']) ?></span></div>
                        </div>
                        <?= status_badge('active', (string) (int) $t['is_active']) ?>
                    </div>
                    <ul class="kv mt-2">
                        <li><span><?= icon('user') ?> Responsable</span><strong><?= e($t['leader_name'] ?? 'Non défini') ?></strong></li>
                        <li><span><?= icon('users') ?> Membres</span><strong><?= (int) $t['members_count'] ?></strong></li>
                        <li><span><?= icon('phone') ?> Téléphone</span><strong><?= e($t['phone'] ?? '—') ?></strong></li>
                        <li><span><?= icon('tool') ?> Interventions</span><strong><?= (int) $t['interventions_count'] ?> (<?= (int) $t['active_count'] ?> en cours)</strong></li>
                    </ul>
                    <?php if ($t['recent']): ?>
                        <p class="form-section-title">Dernières interventions</p>
                        <?php foreach ($t['recent'] as $r): ?>
                            <a href="<?= url('/parcs/signalements/' . $r['id']) ?>" class="list-item" style="padding:.5rem 0">
                                <span class="list-item-body"><span class="list-item-title" style="font-size:.86rem"><?= e($r['title']) ?></span><span class="list-item-meta"><?= e($r['park_name']) ?></span></span>
                                <?= status_badge('park', $r['status']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="table-actions mt-2" style="justify-content:flex-start">
                        <button type="button" class="btn btn-outline btn-sm" data-modal-open="team-modal" data-title="Modifier l'équipe"
                                data-fill='<?= e(json_encode(array_intersect_key($t, array_flip(['id', 'name', 'specialty', 'leader_id', 'members_count', 'phone', 'description', 'is_active'])), JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?> Modifier</button>
                        <form action="<?= url('/administrateur/equipes/' . $t['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer l'équipe « <?= e($t['name']) ?> » ? Les interventions associées seront conservées sans équipe." data-confirm-label="Supprimer">
                            <?= csrf_field() ?><button type="submit" class="btn btn-soft-danger btn-sm"><?= icon('trash') ?></button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal" id="team-modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="post" action="<?= url('/administrateur/equipes') ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal-header"><h3>Équipe</h3><button type="button" class="modal-close" data-modal-close aria-label="Fermer"><?= icon('x') ?></button></div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Nom de l'équipe <span class="req">*</span></label><input type="text" name="name" class="form-control" required minlength="3" maxlength="120"></div>
                    <div class="form-group"><label class="form-label">Spécialité <span class="req">*</span></label><input type="text" name="specialty" class="form-control" required maxlength="120" placeholder="Ex. : Élagage"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Responsable (agent)</label>
                        <select name="leader_id" class="form-control"><option value="">— Aucun —</option><?php foreach ($agents as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['full_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Nombre de membres <span class="req">*</span></label><input type="number" name="members_count" class="form-control" min="1" max="200" required></div>
                </div>
                <div class="form-group"><label class="form-label">Téléphone</label><input type="tel" name="phone" class="form-control"></div>
                <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3" maxlength="1000"></textarea></div>
                <label class="checkbox"><input type="checkbox" name="is_active" value="1"> <span>Équipe active</span></label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-ghost" data-modal-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>
