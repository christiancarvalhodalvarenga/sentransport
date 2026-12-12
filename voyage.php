<?php
require __DIR__ . '/config.php';

$id = $_GET['id'] ?? '';
$v = q(sql_voyages() . ' WHERE v.numVoyage = ?', [$id])->fetch();
if (!$v) {
    http_response_code(404);
    $titre = 'Départ introuvable';
    require __DIR__ . '/inc/header.php';
    echo '<div class="wrap section"><div class="vide"><h2>Ce départ n\'existe pas ou a été retiré</h2><a class="btn" href="' . url('voyages.php') . '">Voir les départs</a></div></div>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

$passe = strtotime($v['dateDepart'] . ' ' . $v['heureDepart']) < time();

// ---------- Réservation ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = require_login();
    $siege = (int)($_POST['numSiege'] ?? 0);

    if ($passe) {
        flash('erreur', 'Ce car est déjà parti. Choisissez un autre départ.');
    } elseif ($siege < 1 || $siege > (int)$v['nbPlaces']) {
        flash('erreur', 'Choisissez un siège sur le plan du car.');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Verrouille la ligne du siège pour éviter deux réservations simultanées
            $exist = q("SELECT r.numRes, r.statut, (SELECT COUNT(*) FROM paiement p WHERE p.numRes = r.numRes) AS nbPaie
                        FROM reservation r WHERE r.numVoyage = ? AND r.numSiege = ? FOR UPDATE", [$id, $siege])->fetch();
            if ($exist && ($exist['statut'] !== 'annulee' || $exist['nbPaie'] > 0)) {
                throw new RuntimeException('pris');
            }
            if ($exist) {
                q('DELETE FROM reservation WHERE numRes = ?', [$exist['numRes']]); // ancienne réservation annulée, sans paiement
            }
            q("INSERT INTO reservation (dateRes, numSiege, statut, numClient, numVoyage) VALUES (NOW(), ?, 'en attente', ?, ?)",
                [$siege, $u['numClient'], $id]);
            $numRes = (int)$pdo->lastInsertId();
            $pdo->commit();
            flash('ok', "Siège $siege réservé. Payez maintenant pour confirmer votre billet.");
            redirect('compte.php#res-' . $numRes);
        } catch (Throwable $ex) {
            $pdo->rollBack();
            flash('erreur', $ex->getMessage() === 'pris' || ($ex instanceof PDOException && $ex->getCode() === '23000')
                ? "Le siège $siege vient d'être pris. Choisissez-en un autre."
                : 'La réservation a échoué. Réessayez dans un instant.');
        }
    }
    redirect('voyage.php?id=' . urlencode($id));
}

$pris = sieges_pris($id);
$libres = (int)$v['nbPlaces'] - count($pris);
$equipe = q("SELECT ch.prenomChauffeur, ch.nomChauffeur, co.role FROM conduire co JOIN chauffeur ch ON ch.matricule = co.matricule
             WHERE co.numVoyage = ? ORDER BY co.role = 'relais'", [$id])->fetchAll();
// Durée estimée : 60 km/h de moyenne sur route nationale
$duree = $v['distanceKm'] ? (int)round($v['distanceKm'] / 60 * 60) : 0;
$arrivee = date('H\hi', strtotime($v['dateDepart'] . ' ' . $v['heureDepart']) + $duree * 60);

$titre = $v['villeDepart'] . ' – ' . $v['villeArrivee'];
require __DIR__ . '/inc/header.php';
?>
<div class="wrap">
    <div class="page-tete">
        <p><a href="<?= url('voyages.php') ?>">Retour aux départs</a></p>
        <div class="billet-entete">
            <span class="ville"><?= e($v['villeDepart']) ?></span>
            <span class="fleche" aria-hidden="true"></span>
            <span class="ville"><?= e($v['villeArrivee']) ?></span>
        </div>
        <p class="muet"><?= e(ucfirst(date_fr($v['dateDepart'], true))) ?>, départ <?= heure($v['heureDepart']) ?></p>
    </div>

    <dl class="faits">
        <div><dt>Départ</dt><dd class="num"><?= heure($v['heureDepart']) ?></dd></div>
        <div><dt>Arrivée estimée</dt><dd class="num"><?= $arrivee ?></dd></div>
        <div><dt>Distance</dt><dd class="num"><?= (int)$v['distanceKm'] ?> km</dd></div>
        <div><dt>Car</dt><dd><?= e($v['marque']) ?></dd></div>
    </dl>

    <div class="voyage-grille">
        <div>
            <h2>Choisissez votre siège</h2>
            <p class="muet"><?= $libres ?> place<?= $libres > 1 ? 's' : '' ?> libre<?= $libres > 1 ? 's' : '' ?> sur <?= (int)$v['nbPlaces'] ?>. Les deux colonnes extérieures sont côté fenêtre.</p>
            <div class="car">
                <div class="car-avant"><span class="volant" aria-hidden="true"></span><span>Avant du car</span></div>
                <div class="sieges" data-plan role="group" aria-label="Plan des sièges">
                    <?php for ($s = 1; $s <= (int)$v['nbPlaces']; $s++):
                        $occupe = in_array($s, $pris, true) || $passe; ?>
                        <button type="button" class="siege" data-siege="<?= $s ?>" aria-pressed="false"
                                <?= $occupe ? 'disabled aria-label="Siège ' . $s . ', occupé"' : 'aria-label="Siège ' . $s . '"' ?>><?= $s ?></button>
                        <?php if ($s % 4 === 2): ?><span class="siege allee" aria-hidden="true"></span><?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="legende">
                <span><i></i>Libre</span><span><i class="choisi"></i>Votre choix</span><span><i class="pris"></i>Occupé</span>
            </div>
        </div>

        <aside class="panneau">
            <h2>Votre billet</h2>
            <dl class="recap">
                <div><dt>Trajet</dt><dd><?= e($v['villeDepart']) ?> – <?= e($v['villeArrivee']) ?></dd></div>
                <div><dt>Date</dt><dd><?= e(date_fr($v['dateDepart'])) ?>, <?= heure($v['heureDepart']) ?></dd></div>
                <div><dt>Place</dt><dd data-siege-choisi>Aucune</dd></div>
                <div class="total"><dt>Total</dt><dd class="num"><?= fcfa($v['prixBase']) ?></dd></div>
            </dl>
            <?php if ($passe): ?>
                <p class="flash flash-info">Ce car est déjà parti.</p>
            <?php elseif ($libres === 0): ?>
                <p class="flash flash-info">Ce départ est complet. <a href="<?= url('voyages.php?arrivee=' . urlencode($v['villeArrivee'])) ?>">Voir les autres départs</a></p>
            <?php else: ?>
                <form method="post" data-resa="modal-resa">
                    <?= csrf_field() ?>
                    <input type="hidden" name="numSiege" id="numSiege">
                    <button class="btn btn-grand" data-reserver disabled>Réserver ce siège</button>
                </form>
                <?php if (!user()): ?><p class="petit muet" style="margin-top:10px">Vous devrez vous connecter ou créer un compte.</p><?php endif; ?>
            <?php endif; ?>

            <?php if ($equipe): ?>
                <h3 style="margin-top:22px">Équipage</h3>
                <ul class="equipe">
                    <?php foreach ($equipe as $c): ?>
                        <li><?= e($c['prenomChauffeur'] . ' ' . $c['nomChauffeur']) ?> <span class="muet petit">(<?= $c['role'] === 'titulaire' ? 'chauffeur' : 'relais' ?>)</span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </aside>
    </div>
</div>
<dialog class="modal modal-petit" id="modal-resa" aria-labelledby="resa-titre">
    <div class="resa-tete">
        <p class="resa-sur">Récapitulatif</p>
        <h2 id="resa-titre"><?= e($v['villeDepart']) ?> → <?= e($v['villeArrivee']) ?></h2>
    </div>
    <dl class="recap">
        <div><dt>Départ</dt><dd><?= e(ucfirst(date_fr($v['dateDepart']))) ?>, <?= heure($v['heureDepart']) ?></dd></div>
        <div><dt>Siège</dt><dd><span data-resa-siege>–</span> <span class="muet petit" data-resa-cote></span></dd></div>
        <div class="total"><dt>À payer</dt><dd class="num"><?= fcfa($v['prixBase']) ?></dd></div>
    </dl>
    <p class="petit muet"><?= user() ? 'Le siège vous est réservé tout de suite. Payez ensuite par Wave, Orange Money ou au guichet pour confirmer le billet.' : 'Connectez-vous ou créez un compte à l’étape suivante : le siège vous sera réservé ensuite.' ?></p>
    <div class="modal-actions">
        <button type="button" class="btn btn-ligne" data-fermer>Changer de siège</button>
        <button type="button" class="btn" data-resa-ok>Confirmer la réservation</button>
    </div>
</dialog>
<?php require __DIR__ . '/inc/footer.php'; ?>
