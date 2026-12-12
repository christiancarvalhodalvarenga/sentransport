<?php
require __DIR__ . '/config.php';
$u = require_login();

$staff = in_array($u['role'], ['agent', 'admin'], true);
$r = q("SELECT r.*, v.*, l.villeDepart, l.villeArrivee, c.marque, cl.prenomClient, cl.nomClient, cl.telephone,
               COALESCE((SELECT SUM(montant) FROM paiement p WHERE p.numRes = r.numRes), 0) AS dejaPaye
        FROM reservation r
        JOIN voyage v ON v.numVoyage = r.numVoyage
        JOIN ligne l ON l.codeLigne = v.codeLigne
        JOIN car c ON c.immatriculation = v.immatriculation
        JOIN client cl ON cl.numClient = r.numClient
        WHERE r.numRes = ?" . ($staff ? '' : ' AND r.numClient = ' . (int)$u['numClient']), [(int)($_GET['id'] ?? 0)])->fetch();

if (!$r || $r['statut'] !== 'confirmee') {
    flash('erreur', 'Ce billet n\'est pas disponible. Seuls les billets payés et confirmés peuvent être affichés.');
    redirect($staff ? 'admin/reservations.php' : 'compte.php');
}
$code = strtoupper(substr(hash('sha256', $r['numRes'] . $r['numVoyage'] . $r['numSiege']), 0, 8));

$titre = 'Billet n° ' . $r['numRes'];
require __DIR__ . '/inc/header.php';
?>
<div class="wrap" style="max-width:720px;padding:36px 0 64px">
    <p class="no-print"><a href="<?= url($staff ? 'admin/reservations.php' : 'compte.php') ?>">Retour</a></p>
    <article class="billet" style="grid-template-columns:1fr 220px">
        <div class="billet-main">
            <p class="logo" style="margin-bottom:18px">SenTransport</p>
            <div class="billet-entete" style="gap:12px">
                <span class="ville" style="font-size:1.8rem"><?= e($r['villeDepart']) ?></span>
                <span class="fleche" aria-hidden="true" style="width:40px"></span>
                <span class="ville" style="font-size:1.8rem"><?= e($r['villeArrivee']) ?></span>
            </div>
            <dl class="recap" style="margin-top:16px">
                <div><dt>Passager</dt><dd><?= e($r['prenomClient'] . ' ' . $r['nomClient']) ?></dd></div>
                <div><dt>Date</dt><dd><?= e(ucfirst(date_fr($r['dateDepart'], true))) ?></dd></div>
                <div><dt>Départ</dt><dd class="num"><?= heure($r['heureDepart']) ?></dd></div>
                <div><dt>Car</dt><dd><?= e($r['marque']) ?>, <?= e($r['immatriculation']) ?></dd></div>
                <div><dt>Payé</dt><dd class="num"><?= fcfa($r['dejaPaye']) ?></dd></div>
            </dl>
            <p class="petit muet">Présentez-vous 30 minutes avant le départ, avec une pièce d'identité.</p>
        </div>
        <div class="billet-cote" style="text-align:center">
            <p class="muet petit" style="margin:0">Siège</p>
            <p class="siege-gros num" style="font-size:3.4rem"><?= (int)$r['numSiege'] ?></p>
            <p class="petit" style="margin-top:16px">Code d'embarquement</p>
            <p style="font:800 1.4rem var(--titre);letter-spacing:.08em"><?= $code ?></p>
            <p class="petit muet">Billet n° <?= (int)$r['numRes'] ?></p>
        </div>
    </article>
    <p class="no-print" style="margin-top:20px"><button class="btn btn-bleu" onclick="window.print()">Imprimer le billet</button></p>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
