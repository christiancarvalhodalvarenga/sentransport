<?php
require __DIR__ . '/config.php';

$maintenant = date('Y-m-d H:i:s');
$prochains = q(sql_voyages() . " WHERE TIMESTAMP(v.dateDepart, v.heureDepart) >= ?
               ORDER BY v.dateDepart, v.heureDepart LIMIT 6", [$maintenant])->fetchAll();

$lignes = q("SELECT l.*, MIN(v.prixBase) AS prixMin,
                    MIN(CASE WHEN TIMESTAMP(v.dateDepart, v.heureDepart) >= ? THEN TIMESTAMP(v.dateDepart, v.heureDepart) END) AS prochain
             FROM ligne l LEFT JOIN voyage v ON v.codeLigne = l.codeLigne
             GROUP BY l.codeLigne ORDER BY l.distanceKm", [$maintenant])->fetchAll();
$maxKm = max(array_column($lignes, 'distanceKm') ?: [1]);

$villesDepart = q("SELECT DISTINCT villeDepart FROM ligne ORDER BY villeDepart")->fetchAll(PDO::FETCH_COLUMN);
$villesArrivee = q("SELECT DISTINCT villeArrivee FROM ligne ORDER BY villeArrivee")->fetchAll(PDO::FETCH_COLUMN);

$titre = '';
require __DIR__ . '/inc/header.php';
?>
<section class="hero">
    <div class="wrap hero-in">
        <div>
            <p class="hero-salut"><?= user() ? 'Bonjour ' . e(user()['prenomClient']) . ', content de vous revoir' : 'Bienvenue à bord' ?></p>
            <h1>Où allez-vous aujourd'hui ?</h1>
            <p class="hero-intro">Choisissez votre départ, votre siège, et payez par Wave ou Orange Money. Votre billet est prêt avant d'arriver à la gare.</p>

            <form class="recherche" action="<?= url('voyages.php') ?>" method="get">
                <div class="trajet">
                    <div class="champ">
                        <label for="depart">Départ</label>
                        <select id="depart" name="depart">
                            <?php foreach (array_unique(array_merge($villesDepart, $villesArrivee)) as $v): ?>
                                <option <?= $v === 'Dakar' ? 'selected' : '' ?>><?= e($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="button" class="inverser" data-inverser aria-label="Inverser départ et arrivée">⇄</button>
                    <div class="champ">
                        <label for="arrivee">Arrivée</label>
                        <select id="arrivee" name="arrivee">
                            <option value="">Toutes les villes</option>
                            <?php foreach (array_unique(array_merge($villesArrivee, $villesDepart)) as $v): ?>
                                <option><?= e($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="champ">
                    <label for="date">Date du voyage</label>
                    <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                </div>
                <button class="btn btn-grand">Voir les départs</button>
            </form>
            <ul class="atouts">
                <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v20M3.5 7l17 10M20.5 7l-17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>Cars climatisés</li>
                <li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8" r="3.2" fill="currentColor"/><circle cx="16.5" cy="8" r="3.2" fill="currentColor"/><path d="M2.5 19c.6-3.4 2.8-5.2 5.5-5.2s4.9 1.8 5.5 5.2M11 19c.5-2.8 2.6-5.2 5.5-5.2s5 2.4 5.5 5.2" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"/></svg>2 chauffeurs sur les longs trajets</li>
                <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3" stroke="currentColor" stroke-width="2" fill="none"/><path d="M10 18h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>Billet sur votre téléphone</li>
            </ul>
        </div>

        <div class="tableau" aria-labelledby="tableau-titre">
            <div class="tableau-tete">
                <h2 id="tableau-titre">Prochains départs</h2>
                <span class="horloge" data-horloge aria-label="Heure actuelle"><?= date('H\hi') ?></span>
            </div>
            <?php if ($prochains): ?>
                <table>
                    <thead><tr><th>Heure</th><th>Destination</th><th>Places</th><th class="t-prix">Prix (CFA)</th></tr></thead>
                    <tbody>
                    <?php foreach ($prochains as $v):
                        $libres = (int)$v['placesLibres'];
                        $cls = $libres === 0 ? 'p-complet' : ($libres <= 5 ? 'p-peu' : 'p-ok');
                        $txt = $libres === 0 ? 'Complet' : $libres . ' libres';
                        $lien = url('voyage.php?id=' . urlencode($v['numVoyage']));
                        ?>
                        <tr class="depart" data-href="<?= $lien ?>">
                            <td class="t-heure" data-volet><?= heure($v['heureDepart']) ?></td>
                            <td class="t-dest"><a href="<?= $lien ?>"><?= e($v['villeArrivee']) ?></a>
                                <small><?= e(jour_court($v['dateDepart'])) ?></small></td>
                            <td class="t-places"><span class="pastille <?= $cls ?>"><?= $txt ?></span></td>
                            <td class="t-prix num"><?= number_format((int)$v['prixBase'], 0, ',', ' ') ?> F</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="padding:22px">Aucun départ programmé pour le moment.</p>
            <?php endif; ?>
            <div class="tableau-pied"><a href="<?= url('voyages.php') ?>">Tous les départs de la semaine</a></div>
        </div>
    </div>
    <div class="hero-route" aria-hidden="true"><span class="hero-car"><svg viewBox="0 0 120 52"><rect x="2" y="4" width="114" height="36" rx="9" fill="#fff"/><rect x="2" y="24" width="112" height="10" fill="#0B3D6E"/><rect x="2" y="21" width="112" height="3" fill="#F2B417"/><g fill="#9ec3e6"><rect x="10" y="9" width="14" height="11" rx="2"/><rect x="28" y="9" width="14" height="11" rx="2"/><rect x="46" y="9" width="14" height="11" rx="2"/><rect x="64" y="9" width="14" height="11" rx="2"/><rect x="82" y="9" width="14" height="11" rx="2"/></g><rect x="101" y="8" width="13" height="18" rx="3" fill="#cfe2f5"/><circle cx="28" cy="42" r="8" fill="#0F1E2E"/><circle cx="28" cy="42" r="3" fill="#8a94a2"/><circle cx="94" cy="42" r="8" fill="#0F1E2E"/><circle cx="94" cy="42" r="3" fill="#8a94a2"/></svg></span></div>
</section>

<section class="section pub" id="video">
    <div class="wrap pub-grille">
        <div class="pub-texte">
            <h2>SenTransport en 30 secondes</h2>
            <p class="muet">Choisissez votre départ, votre siège, payez avec Wave ou Orange Money&nbsp;: votre billet est prêt avant d'arriver à la gare.</p>
            <a class="btn btn-bleu" href="<?= url('voyages.php') ?>">Voir les départs</a>
        </div>
        <button type="button" class="pub-lancer" data-ouvrir="modal-video" aria-label="Lire la vidéo de présentation (28 secondes)">
            <img src="<?= url('assets/video/sentransport-pub.jpg') ?>" alt="" width="1280" height="720" loading="lazy">
            <span class="pub-play" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg></span>
            <span class="pub-duree">0:28</span>
        </button>
    </div>
</section>

<section class="section section-blanche" id="lignes">
    <div class="wrap">
        <div class="section-tete">
            <h2>Nos lignes au départ de Dakar</h2>
            <p class="muet">Cinq destinations, des cars climatisés et deux chauffeurs sur les longs trajets.</p>
        </div>
        <ul class="lignes">
            <?php foreach ($lignes as $l): ?>
                <li>
                    <div class="l-ville"><?= e($l['villeArrivee']) ?><small><?= (int)$l['distanceKm'] ?> km depuis <?= e($l['villeDepart']) ?></small></div>
                    <div class="l-route" aria-hidden="true"><span style="width: <?= round($l['distanceKm'] / $maxKm * 100) ?>%"></span></div>
                    <div class="l-info">
                        <?php if ($l['prixMin']): ?>
                            <strong class="num">dès <?= fcfa($l['prixMin']) ?></strong>
                        <?php endif; ?>
                        <?php if ($l['prochain']): ?>
                            <a href="<?= url('voyages.php?depart=' . urlencode($l['villeDepart']) . '&arrivee=' . urlencode($l['villeArrivee'])) ?>">Prochain : <?= e(mb_strtolower(jour_court(substr($l['prochain'], 0, 10)))) ?> à <?= heure(substr($l['prochain'], 11)) ?></a>
                        <?php else: ?>
                            <span class="muet petit">Pas de départ programmé</span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-tete"><h2>Réserver en trois étapes</h2></div>
        <ol class="etapes">
            <li><h3>Choisissez votre départ</h3><p>Filtrez par ville et par date. Le nombre de places libres est mis à jour à chaque réservation.</p></li>
            <li><h3>Prenez votre siège</h3><p>Fenêtre ou couloir, à l'avant ou au fond : vous choisissez sur le plan du car.</p></li>
            <li><h3>Payez et voyagez</h3><p>Réglez par Wave, Orange Money ou en espèces au guichet. Présentez votre billet à l'embarquement.</p>
                <div class="paiements">
                    <span class="mode"><i style="background:#1DC8F2"></i>Wave</span>
                    <span class="mode"><i style="background:#FF7900"></i>Orange Money</span>
                    <span class="mode"><i style="background:var(--baobab)"></i>Espèces</span>
                </div>
            </li>
        </ol>
    </div>
</section>

<section class="section section-blanche" id="faq">
    <div class="wrap faq-grille">
        <div class="section-tete">
            <h2>Questions fréquentes</h2>
            <p class="muet">Une autre question ? Appelez le <a href="tel:+221338001010">33 800 10 10</a>, tous les jours de 5h à 22h.</p>
        </div>
        <div class="faq">
            <details name="faq" open>
                <summary>Comment payer ma place ?</summary>
                <p>Après la réservation, ouvrez <a href="<?= url('compte.php') ?>">Mes billets</a> et payez par Wave ou Orange Money. Vous pouvez aussi payer en espèces au guichet de la gare.</p>
            </details>
            <details name="faq">
                <summary>Comment choisir ma place ?</summary>
                <p>Sur la page du départ, touchez un siège libre sur le plan du car. Les deux colonnes extérieures sont côté fenêtre, les deux du milieu côté couloir.</p>
            </details>
            <details name="faq">
                <summary>Puis-je annuler une réservation ?</summary>
                <p>Oui, tant qu'elle n'est pas payée et que le car n'est pas parti, depuis Mes billets. Si vous avez déjà payé, présentez-vous au guichet pour être remboursé.</p>
            </details>
            <details name="faq">
                <summary>Où trouver mon billet ?</summary>
                <p>Une fois payé, votre billet est confirmé dans Mes billets. Affichez-le ou imprimez-le : il porte votre code d'embarquement à présenter au chauffeur.</p>
            </details>
            <details name="faq">
                <summary>D'où partent les cars ?</summary>
                <p>Tous nos cars partent de la gare routière des Baux Maraîchers, à Pikine.</p>
            </details>
        </div>
    </div>
</section>

<dialog class="modal modal-video" id="modal-video" aria-label="Vidéo de présentation SenTransport">
    <button type="button" class="modal-x" data-fermer aria-label="Fermer la vidéo">×</button>
    <video controls playsinline preload="none" poster="<?= url('assets/video/sentransport-pub.jpg') ?>">
        <source src="<?= url('assets/video/sentransport-pub.mp4') ?>" type="video/mp4">
    </video>
</dialog>

<?php if (!user()): ?>
<dialog class="modal modal-bienvenue" id="modal-bienvenue" aria-labelledby="bienvenue-titre">
    <div class="bienvenue-visuel" aria-hidden="true">
        <span class="b-soleil"></span>
        <span class="b-car"><svg viewBox="0 0 120 52"><rect x="2" y="4" width="114" height="36" rx="9" fill="#fff"/><rect x="2" y="24" width="112" height="10" fill="#0B3D6E"/><rect x="2" y="21" width="112" height="3" fill="#F2B417"/><g fill="#9ec3e6"><rect x="10" y="9" width="14" height="11" rx="2"/><rect x="28" y="9" width="14" height="11" rx="2"/><rect x="46" y="9" width="14" height="11" rx="2"/><rect x="64" y="9" width="14" height="11" rx="2"/><rect x="82" y="9" width="14" height="11" rx="2"/></g><rect x="101" y="8" width="13" height="18" rx="3" fill="#cfe2f5"/><circle cx="28" cy="42" r="8" fill="#0F1E2E"/><circle cx="28" cy="42" r="3" fill="#8a94a2"/><circle cx="94" cy="42" r="8" fill="#0F1E2E"/><circle cx="94" cy="42" r="3" fill="#8a94a2"/></svg></span>
        <span class="b-route"></span>
    </div>
    <div class="bienvenue-corps">
        <h2 id="bienvenue-titre">Bienvenue sur SenTransport</h2>
        <p class="muet">Réservez votre place en car depuis Dakar, sans faire la queue.</p>
        <ol class="bienvenue-etapes">
            <li><strong>Choisissez</strong> votre départ et votre siège</li>
            <li><strong>Payez</strong> par Wave, Orange Money ou au guichet</li>
            <li><strong>Voyagez</strong> avec votre billet sur le téléphone</li>
        </ol>
        <div class="modal-actions">
            <button type="button" class="btn btn-ligne" data-fermer data-ouvrir="modal-video">Voir la vidéo</button>
            <button type="button" class="btn" data-fermer data-focus="#depart">Trouver un départ</button>
        </div>
    </div>
    <button type="button" class="modal-x" data-fermer aria-label="Fermer">×</button>
</dialog>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
