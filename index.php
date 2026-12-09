<section class="module-hero rose reveal">
    <div>
        <h1>Campagnes de dons</h1>
        <p>Soutenez les projets solidaires des associations validées de la ville. Dans cette version, les dons sont enregistrés sous forme de <strong>promesses</strong> : aucun paiement en ligne, aucune donnée bancaire.</p>
        <div class="module-hero-actions">
            <a href="<?= url('/associations') ?>" class="btn btn-white"><?= icon('heart') ?> Les associations</a>
            <?php if ($myAssociation && $myAssociation['status'] === 'approved'): ?>
                <a href="<?= url('/donations/creer') ?>" class="btn btn-outline-light"><?= icon('plus') ?> Créer une campagne</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="module-hero-art"><?= icon('gift') ?></div>
</section>

<div class="filter-tabs">
    <?php foreach (['active' => 'En cours', 'completed' => 'Terminées', 'all' => 'Toutes'] as $value => $label): ?>
        <a href="<?= url('/donations') . e(query_with(['state' => $value, 'page' => null])) ?>" class="filter-tab <?= $filters['state'] === $value ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="state" value="<?= e($filters['state']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Rechercher une campagne ou une association…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune campagne trouvée', 'iconName' => 'gift']); ?>
<?php else: ?>
    <div class="grid-cards">
        <?php foreach ($pagination['items'] as $i => $c): ?>
            <?php partial('campaign-card', ['c' => $c, 'delay' => ($i % 3) * 80]); ?>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>

<?php if ($myDonations): ?>
    <div class="section-title"><h2><?= icon('heart') ?> Mes contributions</h2></div>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Campagne</th><th>Montant</th><th>Date</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($myDonations as $d): ?>
                <tr>
                    <td class="td-main"><a href="<?= url('/donations/' . (int) $d['campaign_id']) ?>" class="cell-main"><?= e($d['campaign_title']) ?></a></td>
                    <td data-label="Montant"><strong><?= e(format_money($d['amount'])) ?></strong></td>
                    <td data-label="Date"><?= e(format_date($d['created_at'])) ?></td>
                    <td data-label="Statut"><?= status_badge('donation', $d['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
