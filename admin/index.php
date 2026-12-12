<?php
require __DIR__ . '/../config.php';
require_staff();

$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');

$recetteJour = (int)q('SELECT COALESCE(SUM(montant),0) FROM paiement WHERE DATE(datePaiement) = ?', [$today])->fetchColumn();
$recetteTotale = (int)q('SELECT COALESCE(SUM(montant),0) FROM paiement')->fetchColumn();
$aVenir = (int)q("SELECT COUNT(*) FROM reservation r JOIN voyage v ON v.numVoyage = r.numVoyage
                  WHERE r.statut <> 'annulee' AND TIMESTAMP(v.dateDepart, v.heureDepart) >= ?", [$now])->fetchColumn();
$impaye = (int)q("SELECT COALESCE(SUM(GREATEST(x.resteAPayer, 0)),0) FROM v_reste_a_payer x
                  JOIN reservation r ON r.numRes = x.numRes WHERE r.statut = 'en attente'")->fetchColumn();

$prochains = q(sql_voyages() . " WHERE TIMESTAMP(v.dateDepart, v.heureDepart) >= ? ORDER BY v.dateDepart, v.heureDepart LIMIT 8", [$now])->fetchAll();

$parMode = q("SELECT modePaiement, SUM(montant) total, COUNT(*) n FROM paiement GROUP BY modePaiement ORDER BY total DESC")->fetchAll();

$attente = q("SELECT x.*, r.numSiege, r.numVoyage, l.villeArrivee, v.dateDepart, v.heureDepart
              FROM v_reste_a_payer x
              JOIN reservation r ON r.numRes = x.numRes
              JOIN voyage v ON v.numVoyage = r.numVoyage
              JOIN ligne l ON l.codeLigne = v.codeLigne
              WHERE r.statut = 'en attente' AND TIMESTAMP(v.dateDepart, v.heureDepart) >= ?
              ORDER BY v.dateDepart, v.heureDepart LIMIT 8", [$now])->fetchAll();

$titre = 'Tableau de bord';
require __DIR__ . '/layout.php';
?>
<div class="a-tete">
    <div>
        <h1>Tableau de bord</h1>
        <p class="muet" style="margin:4px 0 0"><?= e(ucfirst(date_fr($today, true))) ?></p>
    </div>
    <a class="btn btn-bleu" href="<?= url('admin/voyages.php#nouveau') ?>">Programmer un voyage</a>
</div>

<div class="kpis">
    <div class="kpi fort"><p>Encaissé aujourd'hui</p><strong><?= fcfa($recetteJour) ?></strong></div>
    <div class="kpi"><p>Encaissé au total</p><strong><?= fcfa($recetteTotale) ?></strong></div>
    <div class="kpi"><p>Places réservées à venir</p><strong><?= $aVenir ?></strong></div>
    <div class="kpi"><p>Reste à encaisser</p><strong><?= fcfa($impaye) ?></strong></div>
</div>

<div class="deux">
    <section class="bloc">
        <h2>Prochains départs</h2>
        <table class="tbl">
            <thead><tr><th>Départ</th><th>Ligne</th><th>Car</th><th>Remplissage</th></tr></thead>
            <tbody>
            <?php foreach ($prochains as $v):
                $occ = (int)$v['nbPlaces'] - (int)$v['placesLibres'];
                $pct = round($occ / max(1, (int)$v['nbPlaces']) * 100); ?>
                <tr>
                    <td><strong class="num"><?= heure($v['heureDepart']) ?></strong> <span class="muet petit"><?= e(jour_court($v['dateDepart'])) ?></span></td>
                    <td><a href="<?= url('admin/reservations.php?voyage=' . urlencode($v['numVoyage'])) ?>"><?= e($v['villeDepart'] . ' – ' . $v['villeArrivee']) ?></a></td>
                    <td class="petit" style="white-space:nowrap"><?= e($v['immatriculation']) ?></td>
                    <td><div class="jauge"><div class="jauge-barre"><span class="<?= $pct >= 100 ? 'plein' : '' ?>" style="width:<?= $pct ?>%"></span></div><small><?= $occ ?>/<?= (int)$v['nbPlaces'] ?></small></div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$prochains): ?><tr><td colspan="4" class="muet">Aucun départ programmé. <a href="<?= url('admin/voyages.php#nouveau') ?>">Programmer un voyage</a></td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <div>
        <section class="bloc">
            <h2>Encaissements par mode</h2>
            <table class="tbl">
                <tbody>
                <?php foreach ($parMode as $m): ?>
                    <tr><td><?= e(mode_label($m['modePaiement'])) ?></td><td class="d muet"><?= (int)$m['n'] ?> paiement<?= $m['n'] > 1 ? 's' : '' ?></td><td class="d"><strong><?= fcfa($m['total']) ?></strong></td></tr>
                <?php endforeach; ?>
                <?php if (!$parMode): ?><tr><td class="muet">Aucun paiement enregistré.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="bloc">
            <h2>En attente de paiement</h2>
            <table class="tbl">
                <tbody>
                <?php foreach ($attente as $a): ?>
                    <tr>
                        <td><?= e($a['nomClient']) ?><br><span class="muet petit"><?= e($a['villeArrivee']) ?>, <?= e(date_fr($a['dateDepart'])) ?>, siège <?= (int)$a['numSiege'] ?></span></td>
                        <td class="d"><strong><?= fcfa($a['resteAPayer']) ?></strong><br><a class="petit" href="<?= url('admin/reservations.php?voyage=' . urlencode($a['numVoyage'])) ?>">Encaisser</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$attente): ?><tr><td class="muet">Tous les billets à venir sont payés.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
