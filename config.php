<?php
// SenTransport — configuration et fonctions communes
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'bd_sentransport';
const DB_USER = 'root';
const DB_PASS = '';

date_default_timezone_set('Africa/Dakar');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Racine web du site (ex. "/sentransport")
$__root = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$__dir  = str_replace('\\', '/', __DIR__);
define('BASE', $__root !== '' && stripos($__dir, $__root) === 0 ? substr($__dir, strlen($__root)) : '/sentransport');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function fcfa(int|string|null $n): string
{
    return number_format((int)$n, 0, ',', ' ') . ' F CFA';
}

function heure(string $t): string
{
    return str_replace(':', 'h', substr($t, 0, 5));
}

function date_fr(string $d, bool $long = false): string
{
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $ts = strtotime($d);
    $txt = (int)date('j', $ts) . ' ' . $mois[(int)date('n', $ts) - 1];
    if ($long) {
        $txt = $jours[(int)date('w', $ts)] . ' ' . $txt . ' ' . date('Y', $ts);
    }
    return $txt;
}

function jour_relatif(string $d): string
{
    $today = date('Y-m-d');
    if ($d === $today) return "Aujourd'hui";
    if ($d === date('Y-m-d', strtotime('+1 day'))) return 'Demain';
    return ucfirst(date_fr($d, true));
}

function jour_court(string $d): string
{
    $rel = jour_relatif($d);
    if ($rel === "Aujourd'hui" || $rel === 'Demain') return $rel;
    $j = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $m = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $ts = strtotime($d);
    return ucfirst($j[(int)date('w', $ts)]) . ' ' . (int)date('j', $ts) . ' ' . $m[(int)date('n', $ts) - 1];
}

// ---------- Messages flash ----------
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Formulaire expiré. Rechargez la page et réessayez.');
    }
}

// ---------- Authentification ----------
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    if (!user()) {
        flash('info', 'Connectez-vous pour continuer.');
        $_SESSION['apres_connexion'] = $_SERVER['REQUEST_URI'];
        redirect('connexion.php');
    }
    return user();
}

function require_staff(): array
{
    $u = require_login();
    if (!in_array($u['role'], ['agent', 'admin'], true)) {
        http_response_code(403);
        exit('Accès réservé au personnel SenTransport.');
    }
    return $u;
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function normaliser_tel(string $t): string
{
    $t = preg_replace('/[^\d+]/', '', $t);
    if (preg_match('/^(7\d{8})$/', $t)) $t = '+221' . $t;
    if (preg_match('/^221(7\d{8})$/', $t)) $t = '+' . $t;
    return $t;
}

// ---------- Métier ----------
/**
 * Une réservation bloque son siège tant qu'elle n'est pas annulée.
 * Une réservation annulée qui a déjà des paiements reste en base (historique de caisse),
 * donc son siège reste bloqué à cause de la clé unique (numVoyage, numSiege).
 */
const SQL_SIEGE_BLOQUE = "(r.statut <> 'annulee' OR EXISTS (SELECT 1 FROM paiement p WHERE p.numRes = r.numRes))";

function sieges_pris(string $numVoyage): array
{
    return array_map('intval', q(
        "SELECT r.numSiege FROM reservation r WHERE r.numVoyage = ? AND " . SQL_SIEGE_BLOQUE,
        [$numVoyage]
    )->fetchAll(PDO::FETCH_COLUMN));
}

/** Requête de base des voyages avec ligne, car et places restantes */
function sql_voyages(): string
{
    return "SELECT v.*, l.villeDepart, l.villeArrivee, l.distanceKm, c.marque, c.nbPlaces,
              c.nbPlaces - (SELECT COUNT(*) FROM reservation r WHERE r.numVoyage = v.numVoyage AND " . SQL_SIEGE_BLOQUE . ") AS placesLibres
            FROM voyage v
            JOIN ligne l ON l.codeLigne = v.codeLigne
            JOIN car c ON c.immatriculation = v.immatriculation";
}

function statut_label(string $s): string
{
    return ['en attente' => 'En attente de paiement', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'][$s] ?? $s;
}

function mode_label(string $m): string
{
    return $m === 'Especes' ? 'Espèces' : $m;
}
