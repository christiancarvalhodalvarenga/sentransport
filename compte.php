<?php
require __DIR__ . '/config.php';
$u = require_login();

/** Charge une réservation du client connecté, avec ce qui reste à payer */
function ma_reservation(int $numRes, int $numClient): ?array
{
    $r = q("SELECT r.*, v.prixBase, v.dateDepart, v.heureDepart,
                   COALESCE((SELECT SUM(montant) FROM paiement p WHERE p.numRes = r.numRes), 0) AS dejaPaye
            FROM reservation r JOIN voyage v ON v.numVoyage = r.numVoyage
            WHERE r.numRes = ? AND r.numClient = ?", [$numRes, $numClient])->fetch();
    return $r ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = ma_reservation((int)($_POST['numRes'] ?? 0), (int)$u['numClient']);
    $action = $_POST['action'] ?? '';
    $parti = $r && strtotime($r['dateDepart'] . ' ' . $r['heureDepart']) < time();
    $vue = '';

    if (!$r) {
        flash('erreur', 'Réservation introuvable.');
    } elseif ($action === 'payer') {
        $mode = $_POST['mode'] ?? '';
        $reste = (int)$r['prixBase'] - (int)$r['dejaPaye'];
        if ($r['statut'] === 'annulee' || $parti) {
            flash('erreur', 'Cette réservation ne peut plus être payée.');
        } elseif (!in_array($mode, ['Wave', 'Orange Money'], true)) {
            flash('erreur', 'Choisissez Wave ou Orange Money.');
        } elseif ($reste <= 0) {
            flash('info', 'Ce billet est déjà payé.');
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            q('INSERT INTO paiement (datePaiement, montant, modePaiement, numRes) VALUES (NOW(), ?, ?, ?)', [$reste, $mode, $r['numRes']]);
            q("UPDATE reservation SET statut = 'confirmee' WHERE numRes = ?", [$r['numRes']]);
            $pdo->commit();
            flash('ok', 'Paiement de ' . fcfa($reste) . ' par ' . $mode . ' reçu. Votre billet est confirmé.');
        }
    } elseif ($action === 'annuler') {
        if ($r['statut'] === 'annulee') {
            flash('info', 'Cette réservation est déjà annulée.');
        } elseif ((int)$r['dejaPaye'] > 0) {
            flash('erreur', 'Ce billet est déjà payé : présentez-vous au guichet pour l\'annuler et être remboursé.');
        } elseif ($parti) {
            flash('erreur', 'Le car est déjà parti.');
        } else {
            q("UPDATE reservation SET statut = 'annulee' WHERE numRes = ?", [$r['numRes']]);
            flash('ok', 'Réservation annulée. Le siège ' . $r['numSiege'] . ' est de nouveau libre.');
            $vue = '?vue=annules';
        }
    }
    redirect('compte.php' . $vue . ($r ? '#res-' . $r['numRes'] : ''));
}

$res = q("SELECT r.*, v.dateDepart, v.heureDepart, v.prixBase, v.immatriculation, l.villeDepart, l.villeArrivee, l.distanceKm, c.marque,
                 COALESCE((SELECT SUM(montant) FROM paiement p WHERE p.numRes = r.numRes), 0) AS dejaPaye,
                 TIMESTAMP(v.dateDepart, v.heureDepart) < ? AS parti
          FROM reservation r
          JOIN voyage v ON v.numVoyage = r.numVoyage
          JOIN ligne l ON l.codeLigne = v.codeLigne
          JOIN car c ON c.immatriculation = v.immatriculation
          WHERE r.numClient = ?
          ORDER BY v.dateDepart, v.heureDepart", [date('Y-m-d H:i:s'), $u['numClient']])->fetchAll();

// Classement : à venir / passés / annulés
$groupes = ['avenir' => [], 'passes' => [], 'annules' => []];
$totalPaye = 0;
foreach ($res as $r) {
    $totalPaye += (int)$r['dejaPaye'];
    $g = $r['statut'] === 'annulee' ? 'annules' : ($r['parti'] ? 'passes' : 'avenir');
    $groupes[$g][] = $r;
}
$groupes['passes'] = array_reverse($groupes['passes']);   // le plus récent d'abord
$prochain = $groupes['avenir'][0] ?? null;
$vue = $_GET['vue'] ?? '';
if (!isset($groupes[$vue])) $vue = $groupes['avenir'] || !$res ? 'avenir' : 'passes';
$noms = ['avenir' => 'À venir', 'passes' => 'Passés', 'annules' => 'Annulés'];

/** Message de partage d'un voyage */
function texte_partage(array $r): string
{
    return 'Je pars pour ' . $r['villeArrivee'] . ' ' . date_fr($r['dateDepart'], true) . ' à ' . heure($r['heureDepart'])
        . ' avec SenTransport (siège ' . (int)$r['numSiege'] . ').';
}

$titre = 'Mes billets';
require __DIR__ . '/inc/header.php';
?>
<div class="wrap espace">
    <?php $onglet = 'billets'; require __DIR__ . '/inc/compte-tete.php'; ?>

    <dl class="bilan">
        <div><dt>Voyages à venir</dt><dd class="num"><?= count($groupes['avenir']) ?></dd></div>
        <div><dt>Voyages effectués</dt><dd class="num"><?= count($groupes['passes']) ?></dd></div>
        <div><dt>Total payé</dt><dd class="num"><?= fcfa($totalPaye) ?></dd></div>
    </dl>

    <?php if ($prochain):
        $resteP = (int)$prochain['prixBase'] - (int)$prochain['dejaPaye']; ?>
        <section class="prochain" aria-labelledby="prochain-titre">
            <div class="prochain-info">
                <p class="prochain-sur" id="prochain-titre">Votre prochain voyage</p>
                <p class="prochain-trajet"><?= e($prochain['villeDepart']) ?> <span aria-hidden="true">→</span> <?= e($prochain['villeArrivee']) ?></p>
                <p class="prochain-quand"><?= e(ucfirst(date_fr($prochain['dateDepart'], true))) ?>, départ <?= heure($prochain['heureDepart']) ?>, siège <?= (int)$prochain['numSiege'] ?></p>
                <div class="actions">
                    <?php if ($prochain['statut'] === 'confirmee'): ?>
                        <a class="btn btn-petit" href="<?= url('billet.php?id=' . $prochain['numRes']) ?>">Afficher le billet</a>
                    <?php else: ?>
                        <a class="btn btn-petit" href="#res-<?= $prochain['numRes'] ?>">Payer <?= fcfa($resteP) ?></a>
                    <?php endif; ?>
                    <a class="btn btn-petit btn-clair" href="<?= url('calendrier.php?id=' . $prochain['numRes']) ?>">Ajouter au calendrier</a>
                </div>
            </div>
            <div class="prochain-compte" data-depart="<?= e(date('c', strtotime($prochain['dateDepart'] . ' ' . $prochain['heureDepart']))) ?>">
                <p class="prochain-sur">Départ dans</p>
                <p class="compte-a-rebours num" data-rebours><?= e(jour_relatif($prochain['dateDepart'])) ?></p>
                <p class="petit"><?= $prochain['statut'] === 'confirmee' ? 'Billet confirmé' : 'Paiement en attente' ?></p>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!$res): ?>
        <div class="vide" style="margin-bottom:64px">
            <h3>Vous n'avez encore aucun billet</h3>
            <p class="muet">Choisissez un départ pour réserver votre première place.</p>
            <a class="btn" href="<?= url('voyages.php') ?>">Voir les départs</a>
        </div>
    <?php else: ?>
        <nav class="filtre-billets" aria-label="Filtrer mes billets">
            <?php foreach ($noms as $k => $nom): ?>
                <a href="<?= url('compte.php?vue=' . $k) ?>" <?= $vue === $k ? 'aria-current="page"' : '' ?>><?= $nom ?> <span><?= count($groupes[$k]) ?></span></a>
            <?php endforeach; ?>
        </nav>

        <?php if (!$groupes[$vue]): ?>
            <div class="vide" style="margin-bottom:64px">
                <h3><?= ['avenir' => 'Aucun voyage prévu', 'passes' => 'Aucun voyage effectué pour le moment', 'annules' => 'Aucune réservation annulée'][$vue] ?></h3>
                <?php if ($vue === 'avenir'): ?><p class="muet">Où partez-vous la prochaine fois ?</p><a class="btn" href="<?= url('voyages.php') ?>">Voir les départs</a><?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="billets">
            <?php foreach ($groupes[$vue] as $r):
                $reste = (int)$r['prixBase'] - (int)$r['dejaPaye'];
                $sCls = ['confirmee' => 's-confirmee', 'en attente' => 's-attente', 'annulee' => 's-annulee'][$r['statut']];
                $relancer = url('voyages.php?depart=' . urlencode($r['villeDepart']) . '&arrivee=' . urlencode($r['villeArrivee']));
                ?>
                <article class="billet <?= $r['statut'] === 'annulee' ? 'annulee' : '' ?>" id="res-<?= $r['numRes'] ?>">
                    <div class="billet-main">
                        <span class="statut <?= $sCls ?>"><?= $r['parti'] && $r['statut'] !== 'annulee' ? 'Voyage effectué' : statut_label($r['statut']) ?></span>
                        <h3 style="margin-top:10px"><?= e($r['villeDepart']) ?> – <?= e($r['villeArrivee']) ?></h3>
                        <p class="meta"><?= e(ucfirst(date_fr($r['dateDepart'], true))) ?> à <?= heure($r['heureDepart']) ?>, <?= e($r['marque']) ?>, <?= (int)$r['distanceKm'] ?> km</p>

                        <?php if ($r['statut'] === 'en attente' && !$r['parti'] && $reste > 0): ?>
                            <form method="post" class="payer">
                                <?= csrf_field() ?>
                                <input type="hidden" name="numRes" value="<?= $r['numRes'] ?>">
                                <input type="hidden" name="action" value="payer">
                                <p class="label" style="font-weight:700;margin-bottom:8px">Payer <?= fcfa($reste) ?><?= $r['dejaPaye'] > 0 ? ' restants' : '' ?> avec</p>
                                <div class="modes">
                                    <label><input type="radio" name="mode" value="Wave" checked> Wave</label>
                                    <label><input type="radio" name="mode" value="Orange Money"> Orange Money</label>
                                </div>
                                <div class="actions">
                                    <button class="btn btn-petit">Payer <?= fcfa($reste) ?></button>
                                    <span class="petit muet">Ou en espèces au guichet avant le départ.</span>
                                </div>
                                <p class="petit muet" style="margin:8px 0 0">Version de démonstration : le paiement est enregistré sans débit réel.</p>
                            </form>
                        <?php endif; ?>

                        <div class="billet-outils">
                            <?php if ($vue === 'avenir'): ?>
                                <a href="<?= url('calendrier.php?id=' . $r['numRes']) ?>">Ajouter au calendrier</a>
                                <a href="https://wa.me/?text=<?= rawurlencode(texte_partage($r)) ?>" target="_blank" rel="noopener">Partager sur WhatsApp</a>
                            <?php else: ?>
                                <a href="<?= $relancer ?>">Réserver à nouveau ce trajet</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="billet-cote">
                        <p class="muet petit" style="margin:0">Siège</p>
                        <p class="siege-gros num"><?= (int)$r['numSiege'] ?></p>
                        <p class="petit" style="margin:10px 0 4px">Billet n° <?= (int)$r['numRes'] ?></p>
                        <p class="petit num" style="margin:0 0 14px">Payé : <?= fcfa($r['dejaPaye']) ?><?php if ($reste > 0 && $r['statut'] !== 'annulee'): ?><br>Reste : <?= fcfa($reste) ?><?php endif; ?></p>
                        <div class="actions">
                            <?php if ($r['statut'] === 'confirmee'): ?>
                                <a class="btn btn-ligne btn-petit" href="<?= url('billet.php?id=' . $r['numRes']) ?>">Afficher le billet</a>
                            <?php endif; ?>
                            <?php if ($r['statut'] !== 'annulee' && !$r['parti'] && (int)$r['dejaPaye'] === 0): ?>
                                <form method="post" class="inline" data-confirmer="Annuler la réservation du siège <?= (int)$r['numSiege'] ?> ?" data-confirmer-bouton="Oui, annuler">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="numRes" value="<?= $r['numRes'] ?>">
                                    <input type="hidden" name="action" value="annuler">
                                    <button class="btn btn-danger btn-petit">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
