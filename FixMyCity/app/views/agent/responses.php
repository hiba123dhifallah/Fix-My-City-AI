<div class="page-header">
    <div>
        <h1>Mes réponses</h1>
        <p>Historique des réponses envoyées aux citoyens.</p>
    </div>
</div>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Rechercher dans les réponses…" value="<?= e($q) ?>" aria-label="Rechercher">
    </div>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune réponse envoyée', 'hint' => 'Vos réponses aux réclamations apparaîtront ici.', 'iconName' => 'message']); ?>
<?php else: ?>
    <div class="thread">
        <?php foreach ($pagination['items'] as $r): ?>
            <div class="card card-hover">
                <div class="card-body">
                    <div class="message-head">
                        <a href="<?= url('/agent/reclamations/' . $r['complaint_id'] . '#reponses') ?>" class="cell-main"><span class="ref"><?= e($r['reference']) ?></span> <?= e($r['complaint_title']) ?></a>
                        <span><?= status_badge('complaint', $r['complaint_status']) ?> <small class="text-muted"><?= e(format_date($r['created_at'], true)) ?></small></span>
                    </div>
                    <p class="detail-description mb-0"><?= e($r['message']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
