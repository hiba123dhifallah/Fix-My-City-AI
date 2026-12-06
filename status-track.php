<?php
/** Frise de progression du statut d'une réclamation. Variable : $status */
$steps = [
    'pending'     => ['En attente', 'clock'],
    'analysis'    => ['Analyse', 'search'],
    'accepted'    => ['Acceptée', 'check'],
    'in_progress' => ['Traitement', 'tool'],
    'resolved'    => ['Résolue', 'check-circle'],
];
$keys = array_keys($steps);
$rejected = $status === 'rejected';
$currentIndex = $rejected ? 0 : (int) array_search($status, $keys, true);
$progress = $rejected ? 0 : ($currentIndex / (count($keys) - 1)) * 88;
?>
<ol class="status-track" aria-label="Progression du traitement">
    <span class="progress-line" data-width="<?= round($progress, 1) ?>%"></span>
    <?php foreach ($steps as $key => [$label, $ic]): ?>
        <?php
        $index = array_search($key, $keys, true);
        $class = '';
        if ($rejected && $index === 1) {
            $class = 'rejected current';
            $label = 'Refusée';
            $ic = 'x';
        } elseif (!$rejected && $index <= $currentIndex) {
            $class = 'done' . ($index === $currentIndex ? ' current' : '');
        } elseif ($rejected && $index === 0) {
            $class = 'done';
        }
        ?>
        <li class="status-step <?= $class ?>">
            <span class="dot"><?= icon($ic) ?></span>
            <span><?= e($label) ?></span>
        </li>
    <?php endforeach; ?>
</ol>
