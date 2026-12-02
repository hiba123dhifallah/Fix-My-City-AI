<div class="page-header">
    <div>
        <h1>Associations</h1>
        <p>Validez les demandes d'inscription et gérez la visibilité des associations.</p>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url('/administrateur/associations') ?>" class="filter-tab <?= $filters['status'] === '' ? 'active' : '' ?>">Toutes <span class="count"><?= array_sum($counts) ?></span></a>
    <?php foreach (status_options('association') as $value => $label): ?>
        <a href="<?= url('/administrateur/associations?status=' . $value) ?>" class="filter-tab <?= $filters['status'] === $value ? 'active' : '' ?>"><?= e($label) ?> <span class="count"><?= (int) $counts[$value] ?></span></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Nom, e-mail ou responsable…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune association', 'iconName' => 'heart']); ?>
<?php else: ?>
    <div class="complaint-list">
        <?php foreach ($pagination['items'] as $a): ?>
            <div class="card">
                <div class="card-body">
                    <div class="detail-title">
                        <div class="assoc-head" style="margin:0">
                            <?php partial('assoc-logo', ['a' => $a]); ?>
                            <div>
                                <h3><a href="<?= url('/associations/' . $a['id']) ?>"><?= e($a['name']) ?></a></h3>
                                <span class="text-muted" style="font-size:.85rem"><?= e($a['domain']) ?> · Responsable : <?= e($a['manager_name']) ?> (<?= e($a['manager_email']) ?>) · Demande du <?= e(format_date($a['created_at'])) ?></span>
                            </div>
                        </div>
                        <?= status_badge('association', $a['status']) ?>
                    </div>
                    <p class="text-muted mt-2 mb-0"><?= e(excerpt($a['description'], 260)) ?></p>
                    <p class="form-hint"><?= icon('map-pin') ?> <?= e($a['address']) ?> · <?= icon('phone') ?> <?= e($a['phone']) ?> · <?= icon('mail') ?> <?= e($a['email']) ?></p>
                    <?php if ($a['status'] === 'rejected' && $a['rejection_reason']): ?><p class="form-hint text-danger">Motif du refus : <?= e($a['rejection_reason']) ?></p><?php endif; ?>
                    <div class="table-actions" style="justify-content:flex-start;margin-top:1rem;flex-wrap:wrap">
                        <?php if ($a['status'] !== 'approved'): ?>
                            <form action="<?= url('/administrateur/associations/' . $a['id'] . '/statut') ?>" method="post" data-confirm="Valider l'association « <?= e($a['name']) ?> » ? Elle sera visible publiquement." data-confirm-label="Valider" data-confirm-style="primary">
                                <?= csrf_field() ?><input type="hidden" name="status" value="approved">
                                <button type="submit" class="btn btn-primary btn-sm"><?= icon('check') ?> Valider</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($a['status'] === 'approved'): ?>
                            <form action="<?= url('/administrateur/associations/' . $a['id'] . '/statut') ?>" method="post" data-confirm="Suspendre l'association « <?= e($a['name']) ?> » ? Elle ne sera plus visible." data-confirm-label="Suspendre">
                                <?= csrf_field() ?><input type="hidden" name="status" value="suspended">
                                <button type="submit" class="btn btn-outline btn-sm"><?= icon('lock') ?> Suspendre</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($a['status'] !== 'rejected'): ?>
                            <form action="<?= url('/administrateur/associations/' . $a['id'] . '/statut') ?>" method="post" class="inline-form">
                                <?= csrf_field() ?><input type="hidden" name="status" value="rejected">
                                <input type="text" name="reason" class="form-control" placeholder="Motif du refus" maxlength="255" required>
                                <button type="submit" class="btn btn-soft-danger btn-sm"><?= icon('x') ?> Refuser</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
