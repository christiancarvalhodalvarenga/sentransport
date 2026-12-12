<?php
require __DIR__ . '/config.php';
$u = require_login();

$moi = q('SELECT * FROM client WHERE numClient = ?', [$u['numClient']])->fetch();
$f = ['prenomClient' => $moi['prenomClient'], 'nomClient' => $moi['nomClient'], 'telephone' => $moi['telephone'], 'email' => (string)$moi['email']];
$erreurs = [];
$erreursMdp = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profil') {
        foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
        $f['telephone'] = normaliser_tel($f['telephone']);
        if ($f['prenomClient'] === '') $erreurs['prenomClient'] = 'Indiquez votre prénom.';
        if ($f['nomClient'] === '') $erreurs['nomClient'] = 'Indiquez votre nom.';
        if (!preg_match('/^\+221[37]\d{8}$/', $f['telephone'])) $erreurs['telephone'] = 'Entrez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.';
        if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = "Cette adresse e-mail n'est pas valide.";
        if (!$erreurs && q('SELECT 1 FROM client WHERE telephone = ? AND numClient <> ?', [$f['telephone'], $u['numClient']])->fetch()) {
            $erreurs['telephone'] = 'Ce numéro est déjà utilisé par un autre compte.';
        }
        if (!$erreurs) {
            q('UPDATE client SET prenomClient = ?, nomClient = ?, telephone = ?, email = ? WHERE numClient = ?',
                [$f['prenomClient'], $f['nomClient'], $f['telephone'], $f['email'] ?: null, $u['numClient']]);
            $c = q('SELECT * FROM client WHERE numClient = ?', [$u['numClient']])->fetch();
            unset($c['motDePasse']);
            $_SESSION['user'] = $c;
            flash('ok', $f['telephone'] !== $moi['telephone']
                ? 'Profil enregistré. Connectez-vous désormais avec le ' . $f['telephone'] . '.'
                : 'Profil enregistré.');
            redirect('profil.php');
        }
    } elseif ($action === 'mdp') {
        $actuel = $_POST['actuel'] ?? '';
        $nouveau = $_POST['nouveau'] ?? '';
        if (!password_verify($actuel, $moi['motDePasse'])) $erreursMdp['actuel'] = 'Ce mot de passe ne correspond pas à votre mot de passe actuel.';
        if (strlen($nouveau) < 8) $erreursMdp['nouveau'] = 'Le nouveau mot de passe doit faire au moins 8 caractères.';
        elseif ($nouveau !== ($_POST['confirmer'] ?? '')) $erreursMdp['confirmer'] = 'Les deux mots de passe ne sont pas identiques.';
        if (!$erreursMdp) {
            q('UPDATE client SET motDePasse = ? WHERE numClient = ?', [password_hash($nouveau, PASSWORD_DEFAULT), $u['numClient']]);
            session_regenerate_id(true);
            flash('ok', 'Mot de passe modifié.');
            redirect('profil.php');
        }
    }
}

$err = fn($tab, $k) => isset($tab[$k]) ? '<span class="aide" style="color:var(--piment)">' . e($tab[$k]) . '</span>' : '';
$titre = 'Mon profil';
require __DIR__ . '/inc/header.php';
$u = user();
?>
<div class="wrap espace">
    <?php $onglet = 'profil'; require __DIR__ . '/inc/compte-tete.php'; ?>

    <div class="profil-grille">
        <form method="post" class="carte-form" novalidate>
            <h2>Mes informations</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profil">
            <div class="grille-2">
                <div class="champ"><label for="prenomClient">Prénom</label><input id="prenomClient" name="prenomClient" autocomplete="given-name" value="<?= e($f['prenomClient']) ?>" required><?= $err($erreurs, 'prenomClient') ?></div>
                <div class="champ"><label for="nomClient">Nom</label><input id="nomClient" name="nomClient" autocomplete="family-name" value="<?= e($f['nomClient']) ?>" required><?= $err($erreurs, 'nomClient') ?></div>
            </div>
            <div class="champ">
                <label for="telephone">Numéro de téléphone</label>
                <input id="telephone" name="telephone" type="tel" inputmode="tel" autocomplete="tel" value="<?= e($f['telephone']) ?>" required>
                <?= $err($erreurs, 'telephone') ?: '<span class="aide">Vous vous connectez avec ce numéro.</span>' ?>
            </div>
            <div class="champ"><label for="email">E-mail <span class="muet">(facultatif)</span></label><input id="email" name="email" type="email" autocomplete="email" value="<?= e($f['email']) ?>"><?= $err($erreurs, 'email') ?></div>
            <button class="btn">Enregistrer</button>
        </form>

        <div>
            <form method="post" class="carte-form" novalidate>
                <h2>Mot de passe</h2>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mdp">
                <div class="champ"><label for="actuel">Mot de passe actuel</label><input id="actuel" name="actuel" type="password" autocomplete="current-password" required><?= $err($erreursMdp, 'actuel') ?></div>
                <div class="champ"><label for="nouveau">Nouveau mot de passe</label><input id="nouveau" name="nouveau" type="password" autocomplete="new-password" minlength="8" required><?= $err($erreursMdp, 'nouveau') ?: '<span class="aide">8 caractères minimum.</span>' ?></div>
                <div class="champ"><label for="confirmer">Confirmer le nouveau mot de passe</label><input id="confirmer" name="confirmer" type="password" autocomplete="new-password" required><?= $err($erreursMdp, 'confirmer') ?></div>
                <button class="btn btn-bleu">Changer le mot de passe</button>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
