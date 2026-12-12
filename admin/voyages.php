<?php
require __DIR__ . '/../config.php';
require_staff();

$lignes = q('SELECT * FROM ligne ORDER BY villeArrivee')->fetchAll();
$cars = q('SELECT * FROM car ORDER BY marque')->fetchAll();
$chauffeurs = q('SELECT * FROM chauffeur ORDER BY nomChauffeur')->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $edit = q('SELECT * FROM voyage WHERE numVoyage = ?', [$_GET['edit']])->fetch() ?: null;
    if ($edit) {
        foreach (q('SELECT * FROM conduire WHERE numVoyage = ?', [$edit['numVoyage']]) as $c) $edit[$c['role']] = $c['matricule'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'supprimer') {
            $id = $_POST['numVoyage'] ?? '';
            if (q('SELECT COUNT(*) FROM reservation WHERE numVoyage = ?', [$id])->fetchColumn() > 0) {
                throw new InvalidArgumentException('Ce voyage a des réservations : annulez-les avant de le supprimer.');
            }
            db()->beginTransaction();
            q('DELETE FROM conduire WHERE numVoyage = ?', [$id]);
            q('DELETE FROM voyage WHERE numVoyage = ?', [$id]);
            db()->commit();
            flash('ok', "Voyage $id supprimé.");
            redirect('admin/voyages.php');
        }

        $d = [
            'dateDepart' => $_POST['dateDepart'] ?? '',
            'heureDepart' => $_POST['heureDepart'] ?? '',
            'prixBase' => (int)($_POST['prixBase'] ?? 0),
            'codeLigne' => $_POST['codeLigne'] ?? '',
            'immatriculation' => $_POST['immatriculation'] ?? '',
        ];
        $titulaire = $_POST['titulaire'] ?? '';
        $relais = $_POST['relais'] ?? '';
        $ancien = $_POST['ancien'] ?? '';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['dateDepart']) || !preg_match('/^\d{2}:\d{2}/', $d['heureDepart'])) throw new InvalidArgumentException('Indiquez la date et l\'heure de départ.');
        if ($d['prixBase'] < 1) throw new InvalidArgumentException('Le prix doit être supérieur à 0.');
        if ($titulaire === '') throw new InvalidArgumentException('Choisissez le chauffeur titulaire.');
        if ($relais !== '' && $relais === $titulaire) throw new InvalidArgumentException('Le relais doit être un autre chauffeur que le titulaire.');

        // Conflits le même jour : car ou chauffeur déjà affecté à un autre voyage
        $conflitCar = q('SELECT numVoyage FROM voyage WHERE immatriculation = ? AND dateDepart = ? AND numVoyage <> ?', [$d['immatriculation'], $d['dateDepart'], $ancien])->fetchColumn();
        if ($conflitCar) throw new InvalidArgumentException("Ce car fait déjà le voyage $conflitCar ce jour-là.");
        foreach (array_filter([$titulaire, $relais]) as $m) {
            $c = q('SELECT co.numVoyage FROM conduire co JOIN voyage v ON v.numVoyage = co.numVoyage WHERE co.matricule = ? AND v.dateDepart = ? AND co.numVoyage <> ?', [$m, $d['dateDepart'], $ancien])->fetchColumn();
            if ($c) throw new InvalidArgumentException("Le chauffeur $m conduit déjà le voyage $c ce jour-là.");
        }

        db()->beginTransaction();
        if ($action === 'modifier') {
            $nbRes = (int)q("SELECT MAX(numSiege) FROM reservation WHERE numVoyage = ? AND statut <> 'annulee'", [$ancien])->fetchColumn();
            $places = (int)q('SELECT nbPlaces FROM car WHERE immatriculation = ?', [$d['immatriculation']])->fetchColumn();
            if ($nbRes > $places) throw new InvalidArgumentException("Le siège $nbRes est réservé : choisissez un car d'au moins $nbRes places.");
            q('UPDATE voyage SET dateDepart=?, heureDepart=?, prixBase=?, codeLigne=?, immatriculation=? WHERE numVoyage=?', [...array_values($d), $ancien]);
            $id = $ancien;
        } else {
            // Numéro au format V-DKR-SL-003
            $n = (int)q("SELECT COUNT(*) FROM voyage WHERE codeLigne = ?", [$d['codeLigne']])->fetchColumn() + 1;
            do { $id = sprintf('V-%s-%03d', $d['codeLigne'], $n++); } while (q('SELECT 1 FROM voyage WHERE numVoyage = ?', [$id])->fetch());
            q('INSERT INTO voyage (numVoyage, dateDepart, heureDepart, prixBase, codeLigne, immatriculation) VALUES (?,?,?,?,?,?)', [$id, ...array_values($d)]);
        }
        q('DELETE FROM conduire WHERE numVoyage = ?', [$id]);
        q("INSERT INTO conduire (numVoyage, matricule, role) VALUES (?, ?, 'titulaire')", [$id, $titulaire]);
        if ($relais !== '') q("INSERT INTO conduire (numVoyage, matricule, role) VALUES (?, ?, 'relais')", [$id, $relais]);
        db()->commit();
        flash('ok', $action === 'modifier' ? "Voyage $id modifié." : "Voyage $id programmé.");
        redirect('admin/voyages.php');
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash('erreur', $ex instanceof InvalidArgumentException ? $ex->getMessage() : 'Enregistrement impossible : ' . $ex->getMessage());
        redirect('admin/voyages.php' . (($_POST['ancien'] ?? '') ? '?edit=' . urlencode($_POST['ancien']) : ''));
    }
}

$voyages = q(sql_voyages() . " ORDER BY v.dateDepart DESC, v.heureDepart")->fetchAll();
$equipes = [];
foreach (q('SELECT co.*, ch.prenomChauffeur, ch.nomChauffeur FROM conduire co JOIN chauffeur ch ON ch.matricule = co.matricule ORDER BY co.role') as $c) {
    $equipes[$c['numVoyage']][] = $c['prenomChauffeur'] . ' ' . $c['nomChauffeur'] . ($c['role'] === 'relais' ? ' (relais)' : '');
}
$f = $edit ?? ['dateDepart' => date('Y-m-d', strtotime('+1 day')), 'heureDepart' => '07:00', 'prixBase' => '', 'codeLigne' => '', 'immatriculation' => '', 'titulaire' => '', 'relais' => ''];

$titre = 'Voyages';
require __DIR__ . '/layout.php';
$opt = fn($val, $cur) => '<option value="' . e($val) . '"' . ((string)$val === (string)$cur ? ' selected' : '') . '>';
?>
<div class="a-tete"><h1>Voyages</h1></div>

<section class="bloc" id="nouveau">
    <h2><?= $edit ? 'Modifier le voyage ' . e($edit['numVoyage']) : 'Programmer un voyage' ?></h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'modifier' : 'creer' ?>">
        <input type="hidden" name="ancien" value="<?= e($edit['numVoyage'] ?? '') ?>">
        <div class="form-ligne">
            <div class="champ"><label for="codeLigne">Ligne</label><select id="codeLigne" name="codeLigne" required>
                    <?php foreach ($lignes as $l): ?><?= $opt($l['codeLigne'], $f['codeLigne']) ?><?= e($l['villeDepart'] . ' – ' . $l['villeArrivee']) ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label for="dateDepart">Date</label><input type="date" id="dateDepart" name="dateDepart" value="<?= e($f['dateDepart']) ?>" required></div>
            <div class="champ"><label for="heureDepart">Heure</label><input type="time" id="heureDepart" name="heureDepart" value="<?= e(substr($f['heureDepart'], 0, 5)) ?>" required></div>
            <div class="champ"><label for="prixBase">Prix (F CFA)</label><input type="number" id="prixBase" name="prixBase" min="1" step="100" value="<?= e((string)$f['prixBase']) ?>" required></div>
            <div class="champ"><label for="immatriculation">Car</label><select id="immatriculation" name="immatriculation" required>
                    <?php foreach ($cars as $c): ?><?= $opt($c['immatriculation'], $f['immatriculation']) ?><?= e($c['marque'] . ' (' . $c['nbPlaces'] . ' pl.), ' . $c['immatriculation']) ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label for="titulaire">Chauffeur</label><select id="titulaire" name="titulaire" required>
                    <option value="">Choisir</option>
                    <?php foreach ($chauffeurs as $c): ?><?= $opt($c['matricule'], $f['titulaire'] ?? '') ?><?= e($c['prenomChauffeur'] . ' ' . $c['nomChauffeur']) ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label for="relais">Relais <span class="muet">(facultatif)</span></label><select id="relais" name="relais">
                    <option value="">Aucun</option>
                    <?php foreach ($chauffeurs as $c): ?><?= $opt($c['matricule'], $f['relais'] ?? '') ?><?= e($c['prenomChauffeur'] . ' ' . $c['nomChauffeur']) ?></option><?php endforeach; ?></select></div>
            <button class="btn"><?= $edit ? 'Enregistrer' : 'Programmer le voyage' ?></button>
        </div>
        <?php if ($edit): ?><p><a href="<?= url('admin/voyages.php') ?>">Annuler la modification</a></p><?php endif; ?>
    </form>
</section>

<section class="bloc">
    <table class="tbl">
        <thead><tr><th>N°</th><th>Date</th><th>Ligne</th><th>Car</th><th>Équipage</th><th>Remplissage</th><th class="d">Prix</th><th class="d">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($voyages as $v):
            $occ = (int)$v['nbPlaces'] - (int)$v['placesLibres'];
            $pct = round($occ / max(1, (int)$v['nbPlaces']) * 100);
            $passe = strtotime($v['dateDepart'] . ' ' . $v['heureDepart']) < time(); ?>
            <tr <?= $passe ? 'style="opacity:.6"' : '' ?>>
                <td class="petit"><?= e($v['numVoyage']) ?></td>
                <td class="num"><?= e(date_fr($v['dateDepart'])) ?><br><strong><?= heure($v['heureDepart']) ?></strong></td>
                <td><?= e($v['villeDepart'] . ' – ' . $v['villeArrivee']) ?></td>
                <td class="petit"><?= e($v['marque']) ?><br><?= e($v['immatriculation']) ?></td>
                <td class="petit"><?= e(implode(', ', $equipes[$v['numVoyage']] ?? [])) ?: '<span style="color:var(--piment)">Aucun chauffeur</span>' ?></td>
                <td><a href="<?= url('admin/reservations.php?voyage=' . urlencode($v['numVoyage'])) ?>" class="jauge" style="text-decoration:none"><span class="jauge-barre"><span class="<?= $pct >= 100 ? 'plein' : '' ?>" style="width:<?= $pct ?>%"></span></span><small><?= $occ ?>/<?= (int)$v['nbPlaces'] ?></small></a></td>
                <td class="d"><?= fcfa($v['prixBase']) ?></td>
                <td><div class="actions">
                    <a class="btn btn-ligne btn-petit" href="<?= url('admin/voyages.php?edit=' . urlencode($v['numVoyage'])) ?>#nouveau">Modifier</a>
                    <?php if ($occ === 0): ?>
                        <form method="post" class="inline" data-confirmer="Supprimer le voyage <?= e($v['numVoyage']) ?> ?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="numVoyage" value="<?= e($v['numVoyage']) ?>">
                            <button class="btn btn-danger btn-petit">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/footer.php'; ?>
