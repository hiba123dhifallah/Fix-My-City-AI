<div class="page-header">
    <div>
        <h1>Mes réclamations</h1>
        <p>Suivez l'état de vos signalements et les réponses des services municipaux.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/citoyen/signaler') ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvelle réclamation</a>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url('/citoyen/reclamations') ?>" class="filter-tab <?= $filters['status'] === '' ? 'active' : '' ?>">Toutes <span class="count"><?= (int) ($stats['total'] ?? 0) ?></span></a>
    <?php foreach (status_options('complaint') as $value => $label): ?>
        <a href="<?= url('/citoyen/reclamations') . e(query_with(['status' => $value, 'page' => null])) ?>" class="filter-tab <?= $filters['status'] === $value ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Rechercher par titre, référence ou lieu…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="category" class="form-control" aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $filters['category']) ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-secondary btn-sm">Filtrer</button></noscript>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', [
        'message' => ($filters['q'] || $filters['status'] || $filters['category']) ? 'Aucune réclamation ne correspond à vos critères' : "Vous n'avez encore aucune réclamation",
        'hint'    => 'Signalez un problème constaté dans votre quartier : nous le transmettrons au service compétent.',
        'action'  => ['label' => 'Signaler un problème', 'url' => '/citoyen/signaler'],
        'iconName' => 'flag',
    ]); ?>
<?php else: ?>
    <div class="complaint-list">
        <?php foreach ($pagination['items'] as $c): ?>
            <?php partial('complaint-item', ['c' => $c, 'link' => '/citoyen/reclamations/' . $c['id']]); ?>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
