<?php
/**
 * Graphiques SVG/CSS sans bibliothèque.
 * $type = 'bars'  : $rows [['label','created','resolved']]
 * $type = 'donut' : $rows [['label','value','color']]
 * $type = 'hbars' : $rows [['label','value','color']]
 */
if ($type === 'bars'):
    $max = max(1, ...array_map(static fn ($r) => max($r['created'], $r['resolved']), $rows));
    ?>
    <div class="chart-legend"><span><i class="legend-dot" style="background:var(--green)"></i> Déposées</span><span><i class="legend-dot" style="background:var(--navy)"></i> Résolues</span></div>
    <div class="bar-chart" role="img" aria-label="Évolution mensuelle des réclamations">
        <?php foreach ($rows as $r): ?>
            <div class="bar-group">
                <div class="bar-stack">
                    <span class="bar" data-height="<?= round($r['created'] / $max * 100) ?>%" data-value="<?= (int) $r['created'] ?> déposée(s)"></span>
                    <span class="bar bar-alt" data-height="<?= round($r['resolved'] / $max * 100) ?>%" data-value="<?= (int) $r['resolved'] ?> résolue(s)"></span>
                </div>
                <span class="bar-label"><?= e($r['label']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif ($type === 'donut'):
    $total = array_sum(array_column($rows, 'value'));
    $radius = 15.9155; // circonférence = 100
    $offset = 25;
    ?>
    <div class="donut-wrap">
        <svg class="donut" viewBox="0 0 42 42" role="img" aria-label="<?= e($label ?? 'Répartition') ?>">
            <circle cx="21" cy="21" r="<?= $radius ?>" fill="none" stroke="#EEF2F7" stroke-width="6"></circle>
            <?php foreach ($rows as $r): ?>
                <?php if ($total <= 0 || $r['value'] <= 0) { continue; } $pct = $r['value'] / $total * 100; ?>
                <circle cx="21" cy="21" r="<?= $radius ?>" fill="none" stroke="<?= e($r['color']) ?>" stroke-width="6"
                        stroke-dasharray="<?= round($pct, 2) ?> <?= round(100 - $pct, 2) ?>" stroke-dashoffset="<?= round($offset, 2) ?>"></circle>
                <?php $offset -= $pct; ?>
            <?php endforeach; ?>
            <text x="21" y="21" text-anchor="middle" dominant-baseline="central" font-size="7" font-weight="800" fill="#142D4E"><?= (int) $total ?></text>
        </svg>
        <ul class="donut-legend">
            <?php foreach ($rows as $r): ?>
                <li><i class="legend-dot" style="background:<?= e($r['color']) ?>"></i><?= e($r['label']) ?><strong><?= (int) $r['value'] ?></strong></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php elseif ($type === 'hbars'):
    $max = max(1, ...array_map(static fn ($r) => (int) $r['value'], $rows ?: [['value' => 1]]));
    foreach ($rows as $r): ?>
        <div class="hbar">
            <div class="hbar-head"><span><?= e($r['label']) ?></span><strong><?= (int) $r['value'] ?></strong></div>
            <div class="hbar-track"><div class="hbar-fill" style="background:<?= e($r['color']) ?>" data-width="<?= round($r['value'] / $max * 100) ?>%"></div></div>
        </div>
    <?php endforeach;
endif;
