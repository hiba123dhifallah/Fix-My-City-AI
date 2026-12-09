<?php /** Logo d'association ou initiales. Variables : $a, $large */ ?>
<span class="assoc-logo <?= !empty($large) ? 'assoc-logo-lg' : '' ?>">
    <?php if (!empty($a['logo'])): ?><img src="<?= e(upload_url($a['logo'])) ?>" alt="Logo <?= e($a['name']) ?>"><?php else: ?><?= e(initials($a['name'])) ?><?php endif; ?>
</span>
