<div class="module-page module-page--waste-report">
<?php $typeIcons = ['illegal_dump' => 'package', 'overflowing_bin' => 'trash', 'uncollected' => 'truck', 'street_pollution' => 'road', 'green_space' => 'tree']; ?>
<nav class="breadcrumb"><a href="<?= url('/recyclage') ?>">Déchets et recyclage</a> <?= icon('chevron-right') ?> <span>Signaler</span></nav>
<div class="page-header">
    <div>
        <h1>Signaler des déchets</h1>
        <p>Dépôt sauvage, poubelle débordante, déchets non collectés : le service propreté sera averti.</p>
    </div>
</div>

<form action="<?= url('/recyclage/signaler') ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="card reveal">
        <div class="card-body">
            <p class="form-section-title"><?= icon('layers') ?> Type de signalement</p>
            <div class="choice-grid choice-grid-3<?= has_error('report_type') ?>">
                <?php $first = true; foreach (type_options('waste_report') as $key => $label): ?>
                    <div class="choice">
                        <input type="radio" name="report_type" id="rt-<?= e($key) ?>" value="<?= e($key) ?>" <?= checked(old('report_type') === $key) ?> <?= $first ? 'required' : '' ?>>
                        <label for="rt-<?= e($key) ?>" style="--c: var(--amber)"><?= icon($typeIcons[$key]) ?><?= e($label) ?></label>
                    </div>
                <?php $first = false; endforeach; ?>
            </div>
            <?= field_error('report_type') ?>

            <p class="form-section-title"><?= icon('file') ?> Détails</p>
            <div class="form-group">
                <label class="form-label" for="waste_category_id">Type de déchets (facultatif)</label>
                <select id="waste_category_id" name="waste_category_id" class="form-control<?= has_error('waste_category_id') ?>">
                    <option value="">Je ne sais pas / mélangés</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], old('waste_category_id')) ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Description <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-control<?= has_error('description') ?>" rows="4" required minlength="10" maxlength="3000" data-counter
                          placeholder="Nature et quantité des déchets, depuis quand…"><?= e(old('description')) ?></textarea>
                <?= field_error('description') ?>
            </div>
            <?php partial('location-fields', ['location' => old('location'), 'lat' => old('latitude'), 'lng' => old('longitude')]); ?>
        </div>
    </div>
    <aside class="stack">
        <div class="card reveal" data-delay="100">
            <div class="card-body">
                <?php partial('photo-upload', ['name' => 'photo', 'label' => 'Photo (recommandée)']); ?>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label">Envoyer le signalement</span> <?= icon('send') ?></button>
            </div>
        </div>
    </aside>
</form>

<div class="section-title" id="mes-signalements"><h2><?= icon('list') ?> Mes signalements de déchets</h2></div>
<?php if (!$myReports): ?>
    <?php partial('empty-state', ['message' => 'Aucun signalement de déchets', 'hint' => 'Le suivi de vos signalements apparaîtra ici.', 'iconName' => 'trash']); ?>
<?php else: ?>
    <div class="complaint-list">
        <?php foreach ($myReports as $w): ?>
            <div class="complaint-item">
                <span class="cat-icon" style="--c: var(--amber)"><?= icon($typeIcons[$w['report_type']] ?? 'trash') ?></span>
                <div class="complaint-item-body">
                    <span class="ref"><?= e($w['reference']) ?></span>
                    <h3><?= e(type_label('waste_report', $w['report_type'])) ?> — <?= e(excerpt($w['location'], 50)) ?></h3>
                    <div class="complaint-item-meta">
                        <span><?= icon('clock') ?> <?= e(format_date($w['created_at'])) ?></span>
                        <?php if ($w['agent_note']): ?><span><?= icon('message') ?> <?= e($w['agent_note']) ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="complaint-item-side"><?= status_badge('waste', $w['status']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

</div>
