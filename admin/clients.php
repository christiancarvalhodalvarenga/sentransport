<?php
require __DIR__ . '/../config.php';
$moi = require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_admin()) {
        flash('erreur', 'Seul un administrateur peut changer les rôles.');
    } else {
        $num = (int)($_POST['numClient'] ?? 0);
        $role = $_POST['role'] ?? '';
        if ($num === (int)$moi['numClient']) {
            flash('erreur', 'Vous ne pouvez pas changer votre propre rôle.');
        } elseif (in_array($role, ['client', 'agent', 'admin'], true)) {
            q('UPDATE client SET role = ? WHERE numClient = ?', [$role, $num]);
            flash('ok', 'Rôle mis à jour.');
        }
    }
    redirect('admin/clients.php' . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

$recherche = trim($_GET['q'] ?? '');
$params = [];
$where = '';
if ($recherche !== '') {
    $where = 'WHERE c.nomClient LIKE ? OR c.prenomClient LIKE ? OR c.telephone LIKE ?';
    $params = array_fill(0, 3, '%' . $recherche . '%');
}
$clients = q("SELECT c.numClient, c.nomClient, c.prenomClient, c.telephone, c.email, c.role,
                     (SELECT COUNT(*) FROM reservation r WHERE r.numClient = c.numClient AND r.statut <> 'annulee') AS nbRes,
                     (SELECT COALESCE(SUM(p.montant),0) FROM paiement p JOIN reservation r ON r.numRes = p.numRes WHERE r.numClient = c.numClient) AS total
              FROM client c $where ORDER BY c.nomClient, c.prenomClient", $params)->fetchAll();

$roles = ['client' => 'Client', 'agent' => 'Agent de guichet', 'admin' => 'Administrateur'];
$titre = 'Clients';
require __DIR__ . '/layout.php';
?>
<div class="a-tete"><h1>Clients</h1><span class="muet"><?= count($clients) ?> compte<?= count($clients) > 1 ? 's' : '' ?></span></div>

<form class="filtres" method="get" style="grid-template-columns: 1fr auto; margin-top:0">
    <div class="champ"><label for="q">Rechercher un nom ou un numéro</label><input id="q" name="q" value="<?= e($recherche) ?>" placeholder="Ndiaye, 77 123…"></div>
    <button class="btn btn-bleu">Rechercher</button>
</form>

<section class="bloc">
    <table class="tbl">
        <thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th class="d">Billets</th><th class="d">Total payé</th><th>Rôle</th></tr></thead>
        <tbody>
        <?php foreach ($clients as $c): ?>
            <tr>
                <td><strong><?= e($c['prenomClient'] . ' ' . $c['nomClient']) ?></strong></td>
                <td class="num"><?= e($c['telephone']) ?></td>
                <td class="petit"><?= e($c['email'] ?? '') ?: '<span class="muet">–</span>' ?></td>
                <td class="d"><?= (int)$c['nbRes'] ?></td>
                <td class="d"><?= fcfa($c['total']) ?></td>
                <td>
                    <?php if (is_admin() && (int)$c['numClient'] !== (int)$moi['numClient']): ?>
                        <form method="post" class="actions" style="justify-content:flex-start">
                            <?= csrf_field() ?><input type="hidden" name="numClient" value="<?= $c['numClient'] ?>">
                            <select name="role" aria-label="Rôle" onchange="this.form.submit()">
                                <?php foreach ($roles as $k => $l): ?><option value="<?= $k ?>" <?= $c['role'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    <?php else: ?>
                        <?= $roles[$c['role']] ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$clients): ?><tr><td colspan="6" class="muet">Aucun client ne correspond à « <?= e($recherche) ?> ».</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/footer.php'; ?>
