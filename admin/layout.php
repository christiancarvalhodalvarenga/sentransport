<?php
// En-tête de l'espace de gestion. Variables attendues : $titre
$u = require_staff();
$courant = basename($_SERVER['SCRIPT_NAME']) . (isset($_GET['t']) ? '?t=' . $_GET['t'] : '');
$menu = [
    'index.php' => 'Tableau de bord',
    'reservations.php' => 'Réservations',
    'voyages.php' => 'Voyages',
    'gerer.php?t=ligne' => 'Lignes',
    'gerer.php?t=car' => 'Cars',
    'gerer.php?t=chauffeur' => 'Chauffeurs',
    'clients.php' => 'Clients',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> – Gestion SenTransport</title>
    <link rel="icon" href="<?= url('assets/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>?v=4">
    <link rel="stylesheet" href="<?= url('assets/admin.css') ?>?v=1">
</head>
<body class="admin">
<aside class="a-side">
    <a class="logo" href="<?= url('index.php') ?>" title="Voir le site public">
        <svg viewBox="0 0 40 28" aria-hidden="true"><rect x="1" y="3" width="38" height="19" rx="5" fill="currentColor"/><rect x="5" y="7" width="7" height="6" rx="1.5" fill="var(--nuit)"/><rect x="14" y="7" width="7" height="6" rx="1.5" fill="var(--nuit)"/><rect x="23" y="7" width="7" height="6" rx="1.5" fill="var(--nuit)"/><circle cx="10" cy="23" r="3.4" fill="currentColor"/><circle cx="30" cy="23" r="3.4" fill="currentColor"/></svg>
        <span>SenTransport</span>
    </a>
    <nav class="a-nav">
        <?php foreach ($menu as $href => $label): ?>
            <a href="<?= url('admin/' . $href) ?>" <?= $courant === $href ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="a-moi">
        <p><strong><?= e($u['prenomClient'] . ' ' . $u['nomClient']) ?></strong><br><span><?= $u['role'] === 'admin' ? 'Administrateur' : 'Agent de guichet' ?></span></p>
        <form method="post" action="<?= url('deconnexion.php') ?>"><?= csrf_field() ?><button class="lien">Se déconnecter</button></form>
    </div>
</aside>
<main class="a-main" id="contenu">
    <div class="toasts" aria-live="polite">
    <?php foreach (flashes() as $flash): ?>
        <div class="toast toast-<?= e($flash['type']) ?>" role="status" data-toast>
            <span class="toast-ico" aria-hidden="true"><?= $flash['type'] === 'ok' ? '✓' : ($flash['type'] === 'erreur' ? '!' : 'i') ?></span>
            <p><?= e($flash['msg']) ?></p>
            <button type="button" class="toast-x" aria-label="Fermer">×</button>
        </div>
    <?php endforeach; ?>
    </div>
