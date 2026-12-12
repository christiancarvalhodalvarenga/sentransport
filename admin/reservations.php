<?php
require __DIR__ . '/../config.php';
require_staff();

$voyageFiltre = $_GET['voyage'] ?? '';
$statutFiltre = $_GET['statut'] ?? '';
$retour = 'admin/reservations.php?' . http_build_query(array_filter(['voyage' => $voyageFiltre, 'statut' => $statutFiltre]));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $numRes = (int)($_POST['numRes'] ?? 0);
    try {
        if ($action === 'encaisser') {
            $x = q('SELECT x.*, r.statut FROM v_reste_a_payer x JOIN reservation r ON r.numRes = x.numRes WHERE x.numRes = ?', [$numRes])->fetch();
            $montant = (int)($_POST['montant'] ?? 0);
            $mode = $_POST['mode'] ?? '';
            if (!$x || $x['statut'] === 'annulee') throw new InvalidArgumentException('Réservation introuvable ou annulée.');
            if (!in_array($mode, ['Wave', 'Orange Money', 'Especes'], true)) throw new InvalidArgumentException('Mode de paiement inconnu.');
            if ($montant < 1 || $montant > (int)$x['resteAPayer']) throw new InvalidArgumentException('Le montant doit être entre 1 et ' . fcfa($x['resteAPayer']) . '.');
            db()->beginTransaction();
            q('INSERT INTO paiement (datePaiement, montant, modePaiement, numRes) VALUES (?, ?, ?, ?)', [date('Y-m-d H:i:s'), $montant, $mode, $numRes]);
            if ($montant === (int)$x['resteAPayer']) q("UPDATE reservation SET statut = 'confirmee' WHERE numRes = ?", [$numRes]);
            db()->commit();
            flash('ok', fcfa($montant) . ' encaissés (' . mode_label($mode) . ') pour le billet n° ' . $numRes . '.');
        } elseif ($action === 'annuler') {
            q("UPDATE reservation SET statut = 'annulee' WHERE numRes = ?", [$numRes]);
            flash('ok', 'Billet n° ' . $numRes . ' annulé. Pensez à rembourser le client si nécessaire.');
        } elseif ($action === 'confirmer') {
            q("UPDATE reservation SET statut = 'confirmee' WHERE numRes = ? AND statut = 'en attente'", [$numRes]);
            flash('ok', 'Billet n° ' . $numRes . ' confirmé.');
        } elseif ($action === 'vendre') {
            $numVoyage = $_POST['numVoyage'] ?? '';
            $siege = (int)($_POST['numSiege'] ?? 0);
            $tel = normaliser_tel($_POST['telephone'] ?? '');
            $v = q(sql_voyages() . ' WHERE v.numVoyage = ?', [$numVoyage])->fetch();
            if (!$v) throw new InvalidArgumentException('Choisissez un voyage.');
            if ($siege < 1 || $siege > (int)$v['nbPlaces']) throw new InvalidArgumentException('Le siège doit être entre 1 et ' . $v['nbPlaces'] . '.');
            if (in_array($siege, sieges_pris($numVoyage), true)) throw new InvalidArgumentException("Le siège $siege est déjà pris sur ce voyage.");
            if (!preg_match('/^\+221[37]\d{8}$/', $tel)) throw new InvalidArgumentException('Numéro de téléphone du client invalide.');

            db()->beginTransaction();
            $numClient = q('SELECT numClient FROM client WHERE telephone = ?', [$tel])->fetchColumn();
            if (!$numClient) {
                $nom = trim($_POST['nomClient'] ?? '');
                $prenom = trim($_POST['prenomClient'] ?? '');
                if ($nom === '' || $prenom === '') throw new InvalidArgumentException('Nouveau client : indiquez son prénom et son nom.');
                q("INSERT INTO client (nomClient, prenomClient, telephone, motDePasse, role) VALUES (?, ?, ?, ?, 'client')",
                    [$nom, $prenom, $tel, password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)]);
                $numClient = db()->lastInsertId();
            }
            q("DELETE r FROM reservation r WHERE r.numVoyage = ? AND r.numSiege = ? AND r.statut = 'annulee'
               AND NOT EXISTS (SELECT 1 FROM paiement p WHERE p.numRes = r.numRes)", [$numVoyage, $siege]);
            q("INSERT INTO reservation (dateRes, numSiege, statut, numClient, numVoyage) VALUES (?, ?, 'en attente', ?, ?)",
                [date('Y-m-d H:i:s'), $siege, $numClient, $numVoyage]);
            $numRes = (int)db()->lastInsertId();
            $mode = $_POST['mode'] ?? '';
            if (in_array($mode, ['Wave', 'Orange Money', 'Especes'], true)) {
                q('INSERT INTO paiement (datePaiement, montant, modePaiement, numRes) VALUES (?, ?, ?, ?)', [date('Y-m-d H:i:s'), $v['prixBase'], $mode, $numRes]);
                q("UPDATE reservation SET statut = 'confirmee' WHERE numRes = ?", [$numRes]);
            }
            db()->commit();
            flash('ok', "Billet n° $numRes vendu : siège $siege, " . $v['villeArrivee'] . '.');
            $retour = 'admin/reservations.php?voyage=' . urlencode($numVoyage);
        }
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash('erreur', $ex instanceof InvalidArgumentException ? $ex->getMessage() : 'Opération impossible : ' . $ex->getMessage());
    }
    redirect($retour);
}

$voyagesListe = q(sql_voyages() . ' ORDER BY v.dateDepart DESC, v.heureDepart')->fetchAll();
$voyagesFuturs = array_filter($voyagesListe, fn($v) => strtotime($v['dateDepart'] . ' ' . $v['heureDepart']) >= time() && $v['placesLibres'] > 0);

$where = [];
$params = [];
if ($voyageFiltre !== '') { $where[] = 'r.numVoyage = ?'; $params[] = $voyageFiltre; }
if (in_array($statutFiltre, ['en attente', 'confirmee', 'annulee'], true)) { $where[] = 'r.statut = ?'; $params[] = $statutFiltre; }
$res = q("SELECT r.*, c.prenomClient, c.nomClient, c.telephone, v.dateDepart, v.heureDepart, v.prixBase, l.villeArrivee,
                 COALESCE((SELECT SUM(montant) FROM paiement p WHERE p.numRes = r.numRes), 0) AS dejaPaye
          FROM reservation r
          JOIN client c ON c.numClient = r.numClient
          JOIN voyage v ON v.numVoyage = r.numVoyage
          JOIN ligne l ON l.codeLigne = v.codeLigne" .
    ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
          ORDER BY v.dateDepart DESC, v.heureDepart, r.numSiege', $params)->fetchAll();

$titre = 'Réservations';
require __DIR__ . '/layout.php';
?>
<div class="a-tete"><h1>Réservations</h1></div>

<section class="bloc">
    <details class="ajout" <?= $voyageFiltre && isset($_GET['vendre']) ? 'open' : '' ?>>
        <summary>Vendre un billet au guichet</summary>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="vendre">
            <div class="form-ligne">
                <div class="champ" style="grid-column: span 2"><label for="numVoyage">Voyage</label>
                    <select id="numVoyage" name="numVoyage" required>
                        <?php foreach ($voyagesFuturs as $v): ?>
                            <option value="<?= e($v['numVoyage']) ?>" <?= $v['numVoyage'] === $voyageFiltre ? 'selected' : '' ?>><?= e(date_fr($v['dateDepart'])) ?> <?= heure($v['heureDepart']) ?>, <?= e($v['villeArrivee']) ?> (<?= (int)$v['placesLibres'] ?> libres, <?= fcfa($v['prixBase']) ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="champ"><label for="numSiege">Siège</label><input id="numSiege" name="numSiege" type="number" min="1" required></div>
                <div class="champ"><label for="telephone">Téléphone du client</label><input id="telephone" name="telephone" type="tel" placeholder="77 123 45 67" required></div>
                <div class="champ"><label for="prenomClient">Prénom <span class="muet">(nouveau client)</span></label><input id="prenomClient" name="prenomClient"></div>
                <div class="champ"><label for="nomClient">Nom <span class="muet">(nouveau client)</span></label><input id="nomClient" name="nomClient"></div>
                <div class="champ"><label for="mode">Paiement</label>
                    <select id="mode" name="mode"><option value="Especes">Espèces, payé maintenant</option><option value="Wave">Wave, payé maintenant</option><option value="Orange Money">Orange Money, payé maintenant</option><option value="">Pas encore payé</option></select></div>
                <button class="btn">Vendre le billet</button>
            </div>
        </form>
    </details>
</section>

<form class="filtres" method="get" style="grid-template-columns: 2fr 1fr auto; margin-top:0">
    <div class="champ"><label for="voyage">Voyage</label>
        <select id="voyage" name="voyage"><option value="">Tous les voyages</option>
            <?php foreach ($voyagesListe as $v): ?>
                <option value="<?= e($v['numVoyage']) ?>" <?= $v['numVoyage'] === $voyageFiltre ? 'selected' : '' ?>><?= e(date_fr($v['dateDepart'])) ?> <?= heure($v['heureDepart']) ?>, <?= e($v['villeDepart'] . ' – ' . $v['villeArrivee']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="champ"><label for="statut">Statut</label>
        <select id="statut" name="statut"><option value="">Tous</option>
            <?php foreach (['en attente', 'confirmee', 'annulee'] as $s): ?><option value="<?= $s ?>" <?= $s === $statutFiltre ? 'selected' : '' ?>><?= statut_label($s) ?></option><?php endforeach; ?>
        </select></div>
    <button class="btn btn-bleu">Filtrer</button>
</form>

<section class="bloc">
    <table class="tbl">
        <thead><tr><th>N°</th><th>Client</th><th>Voyage</th><th class="d">Siège</th><th>Statut</th><th class="d">Payé</th><th class="d">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($res as $r):
            $reste = (int)$r['prixBase'] - (int)$r['dejaPaye'];
            $sCls = ['confirmee' => 's-confirmee', 'en attente' => 's-attente', 'annulee' => 's-annulee'][$r['statut']]; ?>
            <tr>
                <td class="num"><?= (int)$r['numRes'] ?></td>
                <td><?= e($r['prenomClient'] . ' ' . $r['nomClient']) ?><br><span class="muet petit"><?= e($r['telephone']) ?></span></td>
                <td><?= e($r['villeArrivee']) ?><br><span class="muet petit"><?= e(date_fr($r['dateDepart'])) ?>, <?= heure($r['heureDepart']) ?></span></td>
                <td class="d"><strong><?= (int)$r['numSiege'] ?></strong></td>
                <td><span class="statut <?= $sCls ?>"><?= statut_label($r['statut']) ?></span></td>
                <td class="d"><?= fcfa($r['dejaPaye']) ?><br><span class="muet petit">sur <?= fcfa($r['prixBase']) ?></span></td>
                <td>
                    <div class="actions">
                        <?php if ($r['statut'] !== 'annulee' && $reste > 0): ?>
                            <form method="post" class="actions">
                                <?= csrf_field() ?><input type="hidden" name="action" value="encaisser"><input type="hidden" name="numRes" value="<?= $r['numRes'] ?>">
                                <input type="number" name="montant" value="<?= $reste ?>" min="1" max="<?= $reste ?>" style="width:96px" aria-label="Montant">
                                <select name="mode" aria-label="Mode"><option value="Especes">Espèces</option><option>Wave</option><option>Orange Money</option></select>
                                <button class="btn btn-petit">Encaisser</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($r['statut'] === 'confirmee'): ?>
                            <a class="btn btn-ligne btn-petit" href="<?= url('billet.php?id=' . $r['numRes']) ?>">Billet</a>
                        <?php endif; ?>
                        <?php if ($r['statut'] !== 'annulee'): ?>
                            <form method="post" class="inline" data-confirmer="Annuler le billet n° <?= (int)$r['numRes'] ?> ?" data-confirmer-bouton="Annuler le billet">
                                <?= csrf_field() ?><input type="hidden" name="action" value="annuler"><input type="hidden" name="numRes" value="<?= $r['numRes'] ?>">
                                <button class="btn btn-danger btn-petit">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$res): ?><tr><td colspan="7" class="muet">Aucune réservation pour ces filtres.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/footer.php'; ?>
