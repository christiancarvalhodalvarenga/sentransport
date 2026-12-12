<?php
/** En-tête de l'espace client. Variables attendues : $onglet ('billets' | 'profil') */
$moiU = user();
$ini = mb_strtoupper(mb_substr($moiU['prenomClient'], 0, 1) . mb_substr($moiU['nomClient'], 0, 1));
?>
<div class="espace-tete">
    <span class="avatar avatar-grand" aria-hidden="true"><?= e($ini) ?></span>
    <div>
        <h1>Bonjour <?= e($moiU['prenomClient']) ?></h1>
        <p class="muet"><?= e($moiU['prenomClient'] . ' ' . $moiU['nomClient']) ?>, <?= e($moiU['telephone']) ?><?= $moiU['email'] ? ', ' . e($moiU['email']) : '' ?></p>
    </div>
    <a class="btn espace-cta" href="<?= url('voyages.php') ?>">Réserver un voyage</a>
</div>
<nav class="espace-nav" aria-label="Mon compte">
    <a href="<?= url('compte.php') ?>" <?= $onglet === 'billets' ? 'aria-current="page"' : '' ?>>Mes billets</a>
    <a href="<?= url('profil.php') ?>" <?= $onglet === 'profil' ? 'aria-current="page"' : '' ?>>Mon profil</a>
</nav>
