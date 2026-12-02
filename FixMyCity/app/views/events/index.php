<section class="module-hero navy reveal">
    <div>
        <h1>Événements et réservations</h1>
        <p>Festivals, activités sportives, ateliers culturels, journées environnementales : découvrez l'agenda de la ville et réservez votre place.</p>
        <div class="module-hero-actions">
            <?php if (has_role('citizen')): ?>
                <a href="<?= url('/reservations') ?>" class="btn btn-white"><?= icon('ticket') ?> Mes réservations</a>
            <?php elseif (has_role('admin')): ?>
                <a href="<?= url('/administrateur/evenements') ?>" class="btn btn-white"><?= icon('settings') ?> Gérer les événements</a>
            <?php elseif (!is_logged_in()): ?>
                <a href="<?= url('/inscription') ?>" class="btn btn-white">Créer un compte pour réserver</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="module-hero-art"><?= icon('calendar') ?></div>
</section>

<div class="filter-tabs">
    <a href="<?= url('/evenements') . e(query_with(['when' => null, 'page' => null])) ?>" class="filter-tab <?= $filters['when'] !== 'past' ? 'active' : '' ?>"><?= icon('calendar') ?> À venir</a>
    <a href="<?= url('/evenements') . e(query_with(['when' => 'past', 'page' => null])) ?>" class="filter-tab <?= $filters['when'] === 'past' ? 'active' : '' ?>"><?= icon('clock') ?> Passés</a>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="when" value="<?= e($filters['when']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Rechercher un événement, un lieu, un organisateur…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="category" class="form-control" aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        <?php foreach (type_options('event_category') as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, $filters['category']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucun événement trouvé', 'hint' => 'Essayez une autre catégorie ou revenez bientôt : l’agenda est mis à jour régulièrement.', 'iconName' => 'calendar']); ?>
<?php else: ?>
    <div class="cards-grid">
        <?php foreach ($pagination['items'] as $i => $event): ?>
            <?php partial('event-card', ['event' => $event, 'delay' => ($i % 3) * 80]); ?>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
