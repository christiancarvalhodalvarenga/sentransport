<?php
// Fichier calendrier (.ics) d'un voyage réservé, pour l'ajouter au téléphone
require __DIR__ . '/config.php';
$u = require_login();

$r = q("SELECT r.numRes, r.numSiege, r.statut, v.dateDepart, v.heureDepart, v.immatriculation, l.villeDepart, l.villeArrivee, l.distanceKm, c.marque
        FROM reservation r
        JOIN voyage v ON v.numVoyage = r.numVoyage
        JOIN ligne l ON l.codeLigne = v.codeLigne
        JOIN car c ON c.immatriculation = v.immatriculation
        WHERE r.numRes = ? AND r.numClient = ?", [(int)($_GET['id'] ?? 0), $u['numClient']])->fetch();

if (!$r || $r['statut'] === 'annulee') {
    flash('erreur', 'Ce voyage ne peut pas être ajouté au calendrier.');
    redirect('compte.php');
}

// Heure de Dakar = UTC toute l'année
$debut = strtotime($r['dateDepart'] . ' ' . $r['heureDepart'] . ' UTC');
$fin = $debut + max(60, (int)round($r['distanceKm'] / 60 * 60)) * 60;   // 60 km/h de moyenne
$ics = fn(string $s) => str_replace([',', ';', "\n"], ['\,', '\;', '\n'], $s);

$lignes = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//SenTransport//Billets//FR',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:billet-' . $r['numRes'] . '@sentransport',
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . gmdate('Ymd\THis\Z', $debut),
    'DTEND:' . gmdate('Ymd\THis\Z', $fin),
    'SUMMARY:' . $ics('Car SenTransport ' . $r['villeDepart'] . ' – ' . $r['villeArrivee']),
    'LOCATION:' . $ics('Gare routière des Baux Maraîchers, Pikine'),
    'DESCRIPTION:' . $ics('Billet n° ' . $r['numRes'] . ', siège ' . $r['numSiege'] . '. Car ' . $r['marque'] . ' (' . $r['immatriculation'] . ').'
        . ($r['statut'] === 'confirmee' ? ' Billet payé.' : ' Pensez à payer avant le départ.')),
    'BEGIN:VALARM',
    'TRIGGER:-PT2H',
    'ACTION:DISPLAY',
    'DESCRIPTION:' . $ics('Départ de votre car pour ' . $r['villeArrivee'] . ' dans 2 heures'),
    'END:VALARM',
    'END:VEVENT',
    'END:VCALENDAR',
];

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="sentransport-billet-' . $r['numRes'] . '.ics"');
echo implode("\r\n", $lignes) . "\r\n";
