<?php
require __DIR__ . '/config.php';

if (user()) redirect('compte.php');

$f = ['prenomClient' => '', 'nomClient' => '', 'telephone' => '', 'email' => ''];
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    $f['telephone'] = normaliser_tel($f['telephone']);
    $mdp = $_POST['motDePasse'] ?? '';

    if ($f['prenomClient'] === '') $erreurs['prenomClient'] = 'Indiquez votre prénom.';
    if ($f['nomClient'] === '') $erreurs['nomClient'] = 'Indiquez votre nom.';
    if (!preg_match('/^\+221[37]\d{8}$/', $f['telephone'])) $erreurs['telephone'] = 'Entrez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.';
    if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = "Cette adresse e-mail n'est pas valide.";
    if (strlen($mdp) < 8) $erreurs['motDePasse'] = 'Le mot de passe doit faire au moins 8 caractères.';
    if (!$erreurs && q('SELECT 1 FROM client WHERE telephone = ?', [$f['telephone']])->fetch()) {
        $erreurs['telephone'] = 'Ce numéro a déjà un compte. Connectez-vous plutôt.';
    }

    if (!$erreurs) {
        q("INSERT INTO client (nomClient, prenomClient, telephone, email, motDePasse, role) VALUES (?, ?, ?, ?, ?, 'client')",
            [$f['nomClient'], $f['prenomClient'], $f['telephone'], $f['email'] ?: null, password_hash($mdp, PASSWORD_DEFAULT)]);
        $c = q('SELECT * FROM client WHERE numClient = ?', [db()->lastInsertId()])->fetch();
        unset($c['motDePasse']);
        session_regenerate_id(true);
        $_SESSION['user'] = $c;
        flash('ok', 'Compte créé. Bienvenue ' . $c['prenomClient'] . ' !');
        $suite = $_SESSION['apres_connexion'] ?? null;
        unset($_SESSION['apres_connexion']);
        if ($suite && str_starts_with($suite, BASE . '/')) { header('Location: ' . $suite); exit; }
        redirect('voyages.php');
    }
}

$err = fn($k) => isset($erreurs[$k]) ? '<span class="aide" style="color:var(--piment)">' . e($erreurs[$k]) . '</span>' : '';
$accroche = 'Votre place vous attend.';
$sousAccroche = 'Un compte suffit pour réserver sur toutes nos lignes et garder vos billets sur votre téléphone.';
$titre = 'Créer un compte';
require __DIR__ . '/inc/header.php';
?>
<div class="auth">
    <?php require __DIR__ . '/inc/auth-visuel.php'; ?>
    <div class="auth-form">
        <form method="post" novalidate>
            <h1 style="font-size:2rem">Créer un compte</h1>
            <?= csrf_field() ?>
            <div class="grille-2">
                <div class="champ"><label for="prenomClient">Prénom</label><input id="prenomClient" name="prenomClient" autocomplete="given-name" value="<?= e($f['prenomClient']) ?>" required><?= $err('prenomClient') ?></div>
                <div class="champ"><label for="nomClient">Nom</label><input id="nomClient" name="nomClient" autocomplete="family-name" value="<?= e($f['nomClient']) ?>" required><?= $err('nomClient') ?></div>
            </div>
            <div class="champ">
                <label for="telephone">Numéro de téléphone</label>
                <input id="telephone" name="telephone" type="tel" inputmode="tel" autocomplete="tel" placeholder="77 123 45 67" value="<?= e($f['telephone']) ?>" required>
                <?= $err('telephone') ?: '<span class="aide">Il vous servira pour vous connecter et payer par Wave ou Orange Money.</span>' ?>
            </div>
            <div class="champ"><label for="email">E-mail <span class="muet">(facultatif)</span></label><input id="email" name="email" type="email" autocomplete="email" value="<?= e($f['email']) ?>"><?= $err('email') ?></div>
            <div class="champ"><label for="motDePasse">Mot de passe</label><input id="motDePasse" name="motDePasse" type="password" autocomplete="new-password" minlength="8" required><?= $err('motDePasse') ?: '<span class="aide">8 caractères minimum.</span>' ?></div>
            <button class="btn">Créer mon compte</button>
            <p class="muet" style="margin-top:18px">Déjà inscrit ? <a href="<?= url('connexion.php') ?>">Se connecter</a></p>
        </form>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
