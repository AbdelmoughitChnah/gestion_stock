<?php
declare(strict_types=1);

require_once __DIR__ . '/fonctions.php';
$user = current_user();
$flashMessages = get_flash_messages();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="brand">
        <a href="<?= e(base_url('dashboard.php')) ?>"><?= e(APP_NAME) ?></a>
    </div>
    <?php if ($user): ?>
        <nav class="menu">
            <a href="<?= e(base_url('dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(base_url('produits.php')) ?>">Produits</a>
            <a href="<?= e(base_url('categories.php')) ?>">Categories</a>
            <a href="<?= e(base_url('fournisseurs.php')) ?>">Fournisseurs</a>
            <a href="<?= e(base_url('mouvements.php')) ?>">Mouvements</a>
            <a href="<?= e(base_url('stock.php')) ?>">Stock</a>
            <a href="<?= e(base_url('rapports.php')) ?>">Rapports</a>
            <a href="<?= e(base_url('utilisateurs.php')) ?>">Utilisateurs</a>
        </nav>
        <div class="user-box">
            <span class="<?= e(role_badge_class($user['role_nom'])) ?>"><?= e($user['role_nom']) ?></span>
            <span><?= e($user['nom']) ?></span>
            <a class="btn secondary" href="<?= e(base_url('logout.php')) ?>">Deconnexion</a>
        </div>
    <?php endif; ?>
</header>
<main class="container">
    <?php foreach ($flashMessages as $flash): ?>
        <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
