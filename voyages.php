<?php
require __DIR__ . '/config.php';

$depart = trim($_GET['depart'] ?? '');
$arrivee = trim($_GET['arrivee'] ?? '');
$date = $_GET['date'] ?? '';
if ($date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = '';

$where = ["TIMESTAMP(v.dateDepart, v.heureDepart) >= ?"];
$params = [date('Y-m-d H:i:s')];
if ($depart !== '') { $where[] = 'l.villeDepart = ?'; $params[] = $depart; }
if ($arrivee !== '') { $where[] = 'l.villeArrivee = ?'; $params[] = $arrivee; }
if ($date !== '') { $where[] = 'v.dateDepart >= ?'; $params[] = $date; }

$voyages = q(sql_voyages() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY v.dateDepart, v.heureDepart', $params)->fetchAll();
$parJour = [];
foreach ($voyages as $v) $parJour[$v['dateDepart']][] = $v;

$villes = q("SELECT villeDepart v FROM ligne UNION SELECT villeArrivee FROM ligne ORDER BY v")->fetchAll(PDO::FETCH_COLUMN);

$titre = 'Départs';
require __DIR__ . '/inc/header.php';
?>
<div class="wrap">
    <div class="page-tete">
        <h1>Départs</h1>
        <p class="muet"><?= count($voyages) ?> départ<?= count($voyages) > 1 ? 's' : '' ?> à venir<?= $arrivee ? ' vers ' . e($arrivee) : '' ?>.</p>
    </div>

    <form class="filtres" method="get">
        <div class="champ">
            <label for="depart">Départ</label>
            <select id="depart" name="depart">
                <option value="">Toutes</option>
                <?php foreach ($villes as $v): ?><option <?= $v === $depart ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="champ">
            <label for="arrivee">Arrivée</label>
            <select id="arrivee" name="arrivee">
                <option value="">Toutes</option>
                <?php foreach ($villes as $v): ?><option <?= $v === $arrivee ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="champ">
            <label for="date">À partir du</label>
            <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>">
        </div>
        <button class="btn btn-bleu">Filtrer</button>
    </form>

    <?php if (!$voyages): ?>
        <div class="vide">
            <h3>Aucun départ pour cette recherche</h3>
            <p class="muet">Essayez une autre date ou retirez un filtre.</p>
            <a class="btn btn-ligne" href="<?= url('voyages.php') ?>">Voir tous les départs</a>
        </div>
    <?php endif; ?>

    <?php foreach ($parJour as $jour => $liste): ?>
        <h2 class="jour-titre"><?= e(jour_relatif($jour)) ?></h2>
        <div class="departs">
            <?php foreach ($liste as $v):
                $libres = (int)$v['placesLibres']; ?>
                <a class="depart-ligne" href="<?= url('voyage.php?id=' . urlencode($v['numVoyage'])) ?>">
                    <span class="d-heure"><?= heure($v['heureDepart']) ?></span>
                    <span class="d-trajet"><strong><?= e($v['villeDepart']) ?> – <?= e($v['villeArrivee']) ?></strong>
                        <span><?= (int)$v['distanceKm'] ?> km, <?= e($v['marque']) ?></span></span>
                    <span class="d-places"><?php if ($libres === 0): ?><span class="statut s-annulee">Complet</span><?php elseif ($libres <= 5): ?><span class="statut s-attente">Plus que <?= $libres ?> places</span><?php else: ?><span class="statut s-confirmee"><?= $libres ?> places libres</span><?php endif; ?></span>
                    <span class="d-prix num"><?= fcfa($v['prixBase']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <div style="height:64px"></div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
