<div class="page-header">
    <div>
        <h1><?= e($title) ?></h1>
        <p>Gérez les comptes, les rôles et l'accès à la plateforme.</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= url('/administrateur/utilisateurs/creer') ?>" class="btn btn-primary"><?= icon('user-plus') ?> Nouvel utilisateur</a>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= url('/administrateur/utilisateurs') ?>" class="filter-tab <?= $filters['role'] === '' ? 'active' : '' ?>">Tous <span class="count"><?= array_sum($counts) ?></span></a>
    <?php foreach (status_options('role') as $value => $label): ?>
        <a href="<?= url('/administrateur/utilisateurs?role=' . $value) ?>" class="filter-tab <?= $filters['role'] === $value ? 'active' : '' ?>"><?= e($label) ?> <span class="count"><?= (int) $counts[$value] ?></span></a>
    <?php endforeach; ?>
</div>

<form class="filters" method="get" data-auto-submit>
    <input type="hidden" name="role" value="<?= e($filters['role']) ?>">
    <div class="input-icon search-input">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Nom, e-mail ou téléphone…" value="<?= e($filters['q']) ?>" aria-label="Rechercher">
    </div>
    <select name="active" class="form-control" aria-label="État du compte">
        <option value="">Tous les comptes</option>
        <option value="1"<?= selected('1', $filters['active']) ?>>Actifs</option>
        <option value="0"<?= selected('0', $filters['active']) ?>>Désactivés</option>
    </select>
</form>

<?php if (!$pagination['items']): ?>
    <?php partial('empty-state', ['message' => 'Aucun utilisateur trouvé', 'iconName' => 'users']); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Téléphone</th><th>Inscription</th><th>Compte</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pagination['items'] as $u): ?>
                <?php $isSelf = (int) $u['id'] === auth_id(); ?>
                <tr>
                    <td class="td-main">
                        <div style="display:flex;gap:.7rem;align-items:center">
                            <span class="avatar"><?= e(initials($u['full_name'])) ?></span>
                            <div><strong class="cell-main"><?= e($u['full_name']) ?><?= $isSelf ? ' (vous)' : '' ?></strong><span class="cell-sub"><?= e($u['email']) ?></span></div>
                        </div>
                    </td>
                    <td data-label="Rôle"><?= status_badge('role', $u['role']) ?><?php if ($u['department_name']): ?><span class="cell-sub"><?= e($u['department_name']) ?></span><?php endif; ?></td>
                    <td data-label="Téléphone"><?= e($u['phone'] ?? '—') ?></td>
                    <td data-label="Inscription"><?= e(format_date($u['created_at'])) ?><span class="cell-sub">Connexion : <?= e($u['last_login_at'] ? time_ago($u['last_login_at']) : 'jamais') ?></span></td>
                    <td data-label="Compte"><?= status_badge('active', (string) (int) $u['is_active']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= url('/administrateur/utilisateurs/' . $u['id'] . '/modifier') ?>" class="btn btn-ghost btn-sm" title="Modifier"><?= icon('edit') ?></a>
                            <?php if (!$isSelf): ?>
                                <form action="<?= url('/administrateur/utilisateurs/' . $u['id'] . '/statut') ?>" method="post"
                                      data-confirm="<?= (int) $u['is_active'] ? 'Désactiver le compte de ' . e($u['full_name']) . ' ? Il ne pourra plus se connecter.' : 'Réactiver le compte de ' . e($u['full_name']) . ' ?' ?>"
                                      data-confirm-label="<?= (int) $u['is_active'] ? 'Désactiver' : 'Réactiver' ?>" data-confirm-style="<?= (int) $u['is_active'] ? 'danger' : 'primary' ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-sm" title="<?= (int) $u['is_active'] ? 'Désactiver' : 'Réactiver' ?>"><?= icon((int) $u['is_active'] ? 'lock' : 'check-circle') ?></button>
                                </form>
                                <form action="<?= url('/administrateur/utilisateurs/' . $u['id'] . '/supprimer') ?>" method="post" data-confirm="Supprimer définitivement <?= e($u['full_name']) ?> ? Ses réclamations et réservations seront également supprimées." data-confirm-label="Supprimer">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Supprimer"><?= icon('trash') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['p' => $pagination]); ?>
<?php endif; ?>
