<?php
// Gestion des tables simples : lignes, cars, chauffeurs
require __DIR__ . '/../config.php';
require_staff();

$tables = [
    'ligne' => [
        'titre' => 'Lignes', 'un' => 'une ligne', 'cle' => 'codeLigne', 'ordre' => 'villeArrivee',
        'champs' => [
            'codeLigne' => ['Code', 'text', 'DKR-SL', 'pattern="[A-Z]{2,4}-[A-Z]{2,4}" maxlength="10"'],
            'villeDepart' => ['Ville de départ', 'text', 'Dakar', 'maxlength="40"'],
            'villeArrivee' => ['Ville d\'arrivée', 'text', 'Saint-Louis', 'maxlength="40"'],
            'distanceKm' => ['Distance (km)', 'number', '265', 'min="1"'],
        ],
        'utilise' => 'SELECT COUNT(*) FROM voyage WHERE codeLigne = ?',
        'compte' => 'SELECT codeLigne k, COUNT(*) n FROM voyage GROUP BY codeLigne', 'compteLabel' => 'Voyages',
    ],
    'car' => [
        'titre' => 'Cars', 'un' => 'un car', 'cle' => 'immatriculation', 'ordre' => 'marque',
        'champs' => [
            'immatriculation' => ['Immatriculation', 'text', 'DK-1234-AB', 'maxlength="15"'],
            'marque' => ['Modèle', 'text', 'Mercedes Tourismo', 'maxlength="30"'],
            'nbPlaces' => ['Nombre de places', 'number', '50', 'min="10" max="80"'],
        ],
        'utilise' => 'SELECT COUNT(*) FROM voyage WHERE immatriculation = ?',
        'compte' => 'SELECT immatriculation k, COUNT(*) n FROM voyage GROUP BY immatriculation', 'compteLabel' => 'Voyages',
    ],
    'chauffeur' => [
        'titre' => 'Chauffeurs', 'un' => 'un chauffeur', 'cle' => 'matricule', 'ordre' => 'nomChauffeur',
        'champs' => [
            'matricule' => ['Matricule', 'text', 'CH005', 'maxlength="10"'],
            'prenomChauffeur' => ['Prénom', 'text', '', 'maxlength="50"'],
            'nomChauffeur' => ['Nom', 'text', '', 'maxlength="50"'],
            'numPermis' => ['N° de permis', 'text', 'P-100000', 'maxlength="20"'],
        ],
        'utilise' => 'SELECT COUNT(*) FROM conduire WHERE matricule = ?',
        'compte' => 'SELECT matricule k, COUNT(*) n FROM conduire GROUP BY matricule', 'compteLabel' => 'Voyages conduits',
    ],
];

$t = $_GET['t'] ?? '';
if (!isset($tables[$t])) redirect('admin/index.php');
$cfg = $tables[$t];
$cle = $cfg['cle'];
$cols = array_keys($cfg['champs']);
$self = 'admin/gerer.php?t=' . $t;

$edit = isset($_GET['edit']) ? (q("SELECT * FROM `$t` WHERE `$cle` = ?", [$_GET['edit']])->fetch() ?: null) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $ancien = $_POST['ancien'] ?? '';
    try {
        if ($action === 'supprimer') {
            if (q($cfg['utilise'], [$ancien])->fetchColumn() > 0) {
                throw new InvalidArgumentException('Impossible de supprimer : cet élément est utilisé par des voyages.');
            }
            q("DELETE FROM `$t` WHERE `$cle` = ?", [$ancien]);
            flash('ok', "$ancien supprimé.");
        } else {
            $vals = [];
            foreach ($cfg['champs'] as $c => [$label]) {
                $v = trim($_POST[$c] ?? '');
                if ($v === '') throw new InvalidArgumentException("Le champ « $label » est obligatoire.");
                $vals[$c] = $cfg['champs'][$c][1] === 'number' ? (int)$v : $v;
            }
            if ($t === 'car' && ($vals['nbPlaces'] < 10 || $vals['nbPlaces'] > 80)) throw new InvalidArgumentException('Un car doit avoir entre 10 et 80 places.');
            if ($t === 'car') $vals['immatriculation'] = strtoupper($vals['immatriculation']);
            if ($t === 'ligne') $vals['codeLigne'] = strtoupper($vals['codeLigne']);

            if ($action === 'modifier') {
                // La clé primaire ne change pas pour ne pas casser les voyages liés
                unset($vals[$cle]);
                $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($vals)));
                q("UPDATE `$t` SET $set WHERE `$cle` = ?", [...array_values($vals), $ancien]);
                flash('ok', "$ancien modifié.");
            } else {
                $place = implode(',', array_fill(0, count($vals), '?'));
                q("INSERT INTO `$t` (`" . implode('`,`', array_keys($vals)) . "`) VALUES ($place)", array_values($vals));
                flash('ok', $vals[$cle] . ' ajouté.');
            }
        }
    } catch (PDOException $ex) {
        flash('erreur', $ex->getCode() === '23000' ? 'Cette valeur existe déjà (code, immatriculation, matricule ou permis en double).' : ($ex->getCode() === '22003' || str_contains($ex->getMessage(), 'CONSTRAINT') ? 'Valeur refusée par la base : vérifiez les nombres saisis.' : 'Erreur : ' . $ex->getMessage()));
        if ($ancien && $action === 'modifier') redirect($self . '&edit=' . urlencode($ancien));
    } catch (InvalidArgumentException $ex) {
        flash('erreur', $ex->getMessage());
        if ($ancien && $action === 'modifier') redirect($self . '&edit=' . urlencode($ancien));
    }
    redirect($self);
}

$lignes = q("SELECT * FROM `$t` ORDER BY `{$cfg['ordre']}`")->fetchAll();
$comptes = q($cfg['compte'])->fetchAll(PDO::FETCH_KEY_PAIR);

$titre = $cfg['titre'];
require __DIR__ . '/layout.php';
?>
<div class="a-tete"><h1><?= e($cfg['titre']) ?></h1><span class="muet"><?= count($lignes) ?> au total</span></div>

<section class="bloc">
    <h2><?= $edit ? 'Modifier ' . e($edit[$cle]) : 'Ajouter ' . e($cfg['un']) ?></h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'modifier' : 'ajouter' ?>">
        <input type="hidden" name="ancien" value="<?= e($edit[$cle] ?? '') ?>">
        <div class="form-ligne">
            <?php foreach ($cfg['champs'] as $c => [$label, $type, $ex, $attr]): ?>
                <div class="champ">
                    <label for="<?= $c ?>"><?= e($label) ?></label>
                    <input id="<?= $c ?>" name="<?= $c ?>" type="<?= $type ?>" <?= $attr ?> placeholder="<?= e($ex) ?>"
                           value="<?= e((string)($edit[$c] ?? '')) ?>" <?= $edit && $c === $cle ? 'readonly' : '' ?> required>
                </div>
            <?php endforeach; ?>
            <button class="btn"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
        </div>
        <?php if ($edit): ?><p><a href="<?= url($self) ?>">Annuler la modification</a></p><?php endif; ?>
    </form>
</section>

<section class="bloc">
    <table class="tbl">
        <thead><tr>
            <?php foreach ($cfg['champs'] as [$label]): ?><th><?= e($label) ?></th><?php endforeach; ?>
            <th class="d"><?= e($cfg['compteLabel']) ?></th><th class="d">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): $n = (int)($comptes[$l[$cle]] ?? 0); ?>
            <tr>
                <?php foreach ($cols as $c): ?><td <?= $cfg['champs'][$c][1] === 'number' ? 'class="d"' : '' ?>><?= e((string)$l[$c]) ?></td><?php endforeach; ?>
                <td class="d"><?= $n ?></td>
                <td><div class="actions">
                    <a class="btn btn-ligne btn-petit" href="<?= url($self . '&edit=' . urlencode($l[$cle])) ?>">Modifier</a>
                    <?php if ($n === 0): ?>
                        <form method="post" class="inline" data-confirmer="Supprimer <?= e($l[$cle]) ?> ?" data-confirmer-bouton="Supprimer">
                            <?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="ancien" value="<?= e($l[$cle]) ?>">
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
