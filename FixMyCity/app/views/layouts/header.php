<?php
/** En-tête HTML commun. Variables : $title, $layoutName, $useMap */
$pageTitle = !empty($title) ? $title . ' — ' . APP_NAME : APP_NAME . ' — ' . APP_SLOGAN;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="FixMyCity : signalez les problèmes de votre ville, suivez leur traitement et participez à la vie locale.">
    <meta name="theme-color" content="#142D4E">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Polices chargées sans bloquer l'affichage (repli sur les polices système hors connexion) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <?php if ($layoutName === 'auth'): ?>
        <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
    <?php endif; ?>
    <?php if ($layoutName !== 'auth'): ?>
        <!-- Composants partagés (tableaux, filtres, pagination) : aussi utilisés par les pages publiques. -->
        <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= asset('css/complaints.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="layout-<?= e($layoutName) ?>">
<div class="page-loader" aria-hidden="true"><span class="spinner"></span></div>
