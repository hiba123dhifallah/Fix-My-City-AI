<?php
$c = $campaign;
$rate = percent($c['collected_amount'], $c['goal_amount']);
?>
<nav class="breadcrumb"><a href="<?= url('/donations') ?>">Donations</a> <?= icon('chevron-right') ?> <span><?= e(excerpt($c['title'], 50)) ?></span></nav>

<div class="detail-grid">
    <div class="stack">
        <div class="card reveal" style="overflow:hidden">
            <div class="campaign-media" style="height:260px">
                <?php if ($c['image']): ?><img src="<?= e(upload_url($c['image'])) ?>" alt=""><?php else: ?><?= icon('gift') ?><?php endif; ?>
            </div>
            <div class="card-body">
                <a href="<?= url('/associations/' . (int) $c['association_id']) ?>" class="campaign-org"><?= e($c['association_name']) ?></a>
                <h1 style="font-size:1.6rem;margin:.4rem 0 .8rem"><?= e($c['title']) ?></h1>
                <p class="detail-description"><?= e($c['description']) ?></p>
                <ul class="kv">
                    <li><span><?= icon('calendar') ?> Période</span><strong>du <?= e(format_date($c['start_date'])) ?> au <?= e(format_date($c['end_date'])) ?></strong></li>
                    <li><span><?= icon('activity') ?> Statut</span><?= status_badge('campaign', $c['status']) ?></li>
                </ul>
            </div>
        </div>

        <div class="card reveal" id="actualites">
            <div class="card-header"><h2><?= icon('message') ?> Actualités de la campagne</h2></div>
            <div class="card-body">
                <?php if ($isManager): ?>
                    <form action="<?= url('/donations/' . (int) $c['id'] . '/actualites') ?>" method="post" class="mb-2" novalidate data-validate data-loading>
                        <?= csrf_field() ?>
                        <div class="form-group"><input type="text" name="update_title" class="form-control<?= has_error('update_title') ?>" placeholder="Titre de la mise à jour" required minlength="3" maxlength="150" value="<?= e(old('update_title')) ?>"><?= field_error('update_title') ?></div>
                        <div class="form-group"><textarea name="update_message" class="form-control<?= has_error('update_message') ?>" rows="3" placeholder="Partagez l'avancement du projet avec les donateurs…" required minlength="10" maxlength="3000"><?= e(old('update_message')) ?></textarea><?= field_error('update_message') ?></div>
                        <button type="submit" class="btn btn-secondary btn-sm"><span class="btn-label">Publier la mise à jour</span></button>
                    </form>
                <?php endif; ?>
                <?php if (!$updates): ?>
                    <p class="text-muted mb-0">Aucune actualité publiée pour le moment.</p>
                <?php else: ?>
                    <ol class="timeline">
                        <?php foreach ($updates as $u): ?>
                            <li class="timeline-item">
                                <span class="timeline-dot"></span>
                                <div class="timeline-body"><strong><?= e($u['title']) ?></strong><p style="white-space:pre-line"><?= e($u['message']) ?></p><small><?= e(format_date($u['created_at'], true)) ?></small></div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="stack">
        <div class="card reveal">
            <div class="card-body">
                <span class="big-amount"><?= e(format_money($c['collected_amount'])) ?></span>
                <p class="text-muted">promis sur un objectif de <?= e(format_money($c['goal_amount'])) ?></p>
                <div class="progress"><div class="progress-bar" data-width="<?= $rate ?>%"></div></div>
                <div class="progress-info"><span><?= (int) $c['donors_count'] ?> contributeur(s)</span><strong><?= $rate ?> %</strong></div>

                <?php if ($isManager): ?>
                    <a href="<?= url('/donations/' . (int) $c['id'] . '/modifier') ?>" class="btn btn-outline btn-block mt-2"><?= icon('edit') ?> Modifier la campagne</a>
                <?php elseif (!$isOpen): ?>
                    <div class="alert alert-warning mt-2"><?= icon('info') ?><p><?= e(msg('campaign.closed')) ?></p></div>
                <?php elseif (has_role('citizen')): ?>
                    <form action="<?= url('/donations/' . (int) $c['id'] . '/contribuer') ?>" method="post" class="mt-2" novalidate data-validate data-loading>
                        <?= csrf_field() ?>
                        <label class="form-label" for="amount">Montant de votre promesse (<?= e(CURRENCY) ?>)</label>
                        <div class="amount-choices">
                            <?php foreach ([50, 100, 200, 500] as $amount): ?>
                                <button type="button" data-amount="<?= $amount ?>"><?= $amount ?> <?= e(CURRENCY) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-group">
                            <input type="number" id="amount" name="amount" class="form-control<?= has_error('amount') ?>" min="10" max="100000" step="0.01" required value="<?= e(old('amount')) ?>" placeholder="Autre montant (10 <?= e(CURRENCY) ?> minimum)">
                            <?= field_error('amount') ?>
                        </div>
                        <div class="form-group">
                            <input type="text" name="message" class="form-control" maxlength="255" value="<?= e(old('message')) ?>" placeholder="Message d'encouragement (facultatif)">
                        </div>
                        <label class="checkbox mb-2"><input type="checkbox" name="is_anonymous" value="1"> <span>Rester anonyme auprès de l'association</span></label>
                        <label class="checkbox<?= has_error('pledge_terms') ?>"><input type="checkbox" name="pledge_terms" value="1" required> <span>Je m'engage à verser ce montant directement à l'association.</span></label>
                        <?= field_error('pledge_terms') ?>
                        <button type="submit" class="btn btn-primary btn-block btn-lg mt-2"><span class="btn-label">Je soutiens ce projet</span> <?= icon('heart') ?></button>
                        <p class="form-hint">Aucun paiement en ligne : l'association vous contactera pour la remise du don.</p>
                    </form>
                <?php elseif (!is_logged_in()): ?>
                    <a href="<?= url('/connexion') ?>" class="btn btn-primary btn-block mt-2"><?= icon('login') ?> Se connecter pour contribuer</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card reveal">
            <div class="card-header"><h3><?= icon('users') ?> Derniers soutiens</h3></div>
            <?php if (!$donations): ?>
                <p class="notif-empty"><?= icon('heart') ?> Soyez le premier à soutenir ce projet !</p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($donations as $d): ?>
                        <?php if ($d['status'] === 'cancelled') { continue; } ?>
                        <li class="list-item">
                            <span class="avatar"><?= (int) $d['is_anonymous'] ? '?' : e(initials($d['full_name'] ?? '?')) ?></span>
                            <span class="list-item-body">
                                <span class="list-item-title"><?= (int) $d['is_anonymous'] ? 'Donateur anonyme' : e($d['full_name'] ?? 'Donateur') ?></span>
                                <span class="list-item-meta"><?= e(time_ago($d['created_at'])) ?><?= $d['message'] ? ' · « ' . e(excerpt($d['message'], 40)) . ' »' : '' ?></span>
                            </span>
                            <strong><?= e(format_money($d['amount'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </aside>
</div>
