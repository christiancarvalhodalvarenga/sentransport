<?php
/** @var string $titre */
$u = user();
$page = basename($_SERVER['SCRIPT_NAME']);
$nav = function (string $file, string $label) use ($page) {
    $actif = $page === $file ? ' aria-current="page"' : '';
    return '<a href="' . url($file) . '"' . $actif . '>' . $label . '</a>';
};
$initiales = $u ? mb_strtoupper(mb_substr($u['prenomClient'], 0, 1) . mb_substr($u['nomClient'], 0, 1)) : '';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B3D6E">
    <title><?= e(($titre ?? '') ? $titre . ' – SenTransport' : 'SenTransport – Cars interurbains au Sénégal') ?></title>
    <meta name="description" content="Réservez votre place en car entre Dakar, Saint-Louis, Touba, Kaolack, Thiès et Ziguinchor. Paiement Wave, Orange Money ou espèces.">
    <link rel="icon" href="<?= url('assets/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>?v=4">
</head>
<body class="page-<?= e(basename($page, '.php')) ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="site-header" data-entete>
    <div class="wrap header-in">
        <a class="logo" href="<?= url('index.php') ?>" aria-label="SenTransport, accueil">
            <svg viewBox="0 0 40 28" aria-hidden="true"><rect x="1" y="3" width="38" height="19" rx="5" fill="currentColor"/><rect x="5" y="7" width="7" height="6" rx="1.5" fill="var(--soleil)"/><rect x="14" y="7" width="7" height="6" rx="1.5" fill="var(--soleil)"/><rect x="23" y="7" width="7" height="6" rx="1.5" fill="var(--soleil)"/><circle cx="10" cy="23" r="3.4" fill="currentColor" stroke="var(--fond)" stroke-width="2"/><circle cx="30" cy="23" r="3.4" fill="currentColor" stroke="var(--fond)" stroke-width="2"/></svg>
            <span>SenTransport</span>
        </a>
        <button class="menu-btn" aria-expanded="false" aria-controls="menu"><span class="menu-barres" aria-hidden="true"></span>Menu</button>
        <nav id="menu" class="nav">
            <?= $nav('voyages.php', 'Départs') ?>
            <a href="<?= url('index.php#lignes') ?>">Nos lignes</a>
            <a href="<?= url('index.php#faq') ?>">Aide</a>
            <?php if ($u): ?>
                <?= $nav('compte.php', 'Mes billets') ?>
                <details class="moi" data-moi>
                    <summary aria-label="Mon compte">
                        <span class="avatar" aria-hidden="true"><?= e($initiales) ?></span>
                        <span class="moi-nom"><?= e($u['prenomClient']) ?></span>
                    </summary>
                    <div class="moi-menu">
                        <p class="moi-tete"><strong><?= e($u['prenomClient'] . ' ' . $u['nomClient']) ?></strong><span><?= e($u['telephone']) ?></span></p>
                        <a href="<?= url('compte.php') ?>">Mes billets</a>
                        <a href="<?= url('profil.php') ?>">Mon profil</a>
                        <?php if (in_array($u['role'], ['agent', 'admin'], true)): ?>
                            <a href="<?= url('admin/index.php') ?>">Espace de gestion</a>
                        <?php endif; ?>
                        <form method="post" action="<?= url('deconnexion.php') ?>">
                            <?= csrf_field() ?>
                            <button class="lien">Se déconnecter</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <?= $nav('connexion.php', 'Se connecter') ?>
                <a class="btn btn-petit" href="<?= url('inscription.php') ?>">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<div class="toasts" aria-live="polite">
<?php foreach (flashes() as $flash): ?>
    <div class="toast toast-<?= e($flash['type']) ?>" role="status" data-toast>
        <span class="toast-ico" aria-hidden="true"><?= $flash['type'] === 'ok' ? '✓' : ($flash['type'] === 'erreur' ? '!' : 'i') ?></span>
        <p><?= e($flash['msg']) ?></p>
        <button type="button" class="toast-x" aria-label="Fermer">×</button>
    </div>
<?php endforeach; ?>
</div>
<main id="contenu">
