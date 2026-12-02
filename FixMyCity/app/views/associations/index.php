<section class="module-hero rose reveal">
    <div>
        <h1>Associations locales</h1>
        <p>Découvrez les associations qui font vivre la ville, suivez leurs activités et soutenez leurs campagnes solidaires.</p>
        <div class="module-hero-actions">
            <a href="<?= url('/donations') ?>" class="btn btn-white"><?= icon('gift') ?> Campagnes de dons</a>
            <?php if (has_role('citizen')): ?>
                <?php if ($myAssociation): ?>
                    <a href="<?= url('/associations/mon-espace') ?>" class="btn btn-outline-light"><?= icon('settings') ?> Mon association</a>
                <?php else: ?>
                    <a href="<?= url('/associations/inscription') ?>" class="btn btn-outline-light"><?= icon('plus') ?> Inscrire mon association</a>
                <?php endif; ?>
            <?php elseif (!is_logged_in()): ?>
                <a href="<?= url('/inscription') ?>" class="btn btn-outline-light">Inscrire mon association</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="module-hero-art"><?= icon('heart') ?></div>
</section>

<form class="filters" method="get" data-auto-submit>
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Rechercher une association…" value="<?= e($q) ?>" aria-label="Rechercher">
    </div>
    <select name="domain" class="form-control" aria-label="Domaine">
        <option value="">Tous les domaines</option>
        <?php foreach ($domains as $d): ?>
            <option value="<?= e($d) ?>"<?= selected($d, $domain) ?>><?= e($d) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucune association trouvée', 'iconName' => 'heart']); ?>
<?php else: ?>
    <div class="grid-cards">
        <?php foreach ($pagination['items'] as $i => $a): ?>
            <article class="assoc-card reveal" data-delay="<?= ($i % 3) * 80 ?>">
                <div class="assoc-head">
                    <?php partial('assoc-logo', ['a' => $a]); ?>
                    <div>
                        <h3><a href="<?= url('/associations/' . $a['id']) ?>"><?= e($a['name']) ?></a></h3>
                        <span class="badge badge-neutral"><?= e($a['domain']) ?></span>
                    </div>
                </div>
                <p><?= e(excerpt($a['description'], 150)) ?></p>
                <div class="assoc-footer">
                    <span><?= icon('gift') ?> <?= (int) $a['active_campaigns'] ?> campagne(s) en cours</span>
                    <a href="<?= url('/associations/' . $a['id']) ?>" class="btn btn-outline btn-sm">Découvrir</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
