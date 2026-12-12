<?php
require __DIR__ . '/config.php';

if (user()) redirect('compte.php');

$tel = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tel = normaliser_tel($_POST['telephone'] ?? '');
    $c = q('SELECT * FROM client WHERE telephone = ?', [$tel])->fetch();
    if ($c && password_verify($_POST['motDePasse'] ?? '', $c['motDePasse'])) {
        session_regenerate_id(true);
        unset($c['motDePasse']);
        $_SESSION['user'] = $c;
        $suite = $_SESSION['apres_connexion'] ?? null;
        unset($_SESSION['apres_connexion']);
        flash('ok', 'Bonjour ' . $c['prenomClient'] . ', vous êtes connecté.');
        if ($suite && str_starts_with($suite, BASE . '/')) {
            header('Location: ' . $suite);
            exit;
        }
        redirect(in_array($c['role'], ['agent', 'admin'], true) ? 'admin/index.php' : 'compte.php');
    }
    flash('erreur', 'Numéro de téléphone ou mot de passe incorrect.');
}

$titre = 'Se connecter';
require __DIR__ . '/inc/header.php';
?>
<div class="auth">
    <?php require __DIR__ . '/inc/auth-visuel.php'; ?>
    <div class="auth-form">
        <form method="post">
            <h1 style="font-size:2rem">Se connecter</h1>
            <?= csrf_field() ?>
            <div class="champ">
                <label for="telephone">Numéro de téléphone</label>
                <input id="telephone" name="telephone" type="tel" inputmode="tel" autocomplete="tel" placeholder="77 123 45 67" value="<?= e($tel) ?>" required>
            </div>
            <div class="champ">
                <label for="motDePasse">Mot de passe</label>
                <input id="motDePasse" name="motDePasse" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn">Se connecter</button>
            <p class="muet" style="margin-top:18px">Pas encore de compte ? <a href="<?= url('inscription.php') ?>">Créer un compte</a></p>
        </form>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
