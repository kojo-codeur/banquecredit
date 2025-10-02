<?php
session_start();
require_once __DIR__ . '/../config.php';
if (!isset($_SESSION['user'])) { header('Location: ../index.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $stmt = $pdo->prepare('INSERT INTO payment (id_cre, date_payment, montant_total, montant_principal, montant_interet, remboursement, piece_comptable, penalite, p_paye, l_paye, pl_paye) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$_POST['id_cre'], $_POST['date_payment'], $_POST['montant_total'], $_POST['montant_principal'] ?? 0, $_POST['montant_interet'] ?? 0, $_POST['remboursement'] ?? 0, $_POST['piece_comptable'] ?? null, $_POST['penalite'] ?? 0, 'Oui', 'Non', 'Non']);
    header('Location: /banque/pages/paiements.php'); exit;
}
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE FROM payment WHERE id_payment=?');
    $stmt->execute([ (int)$_GET['delete'] ]);
    header('Location: /banque/pages/paiements.php'); exit;
}
$payments = $pdo->query('SELECT p.*, c.num_credit FROM payment p LEFT JOIN credit c ON p.id_cre = c.id_cre ORDER BY id_payment DESC')->fetchAll(PDO::FETCH_ASSOC);
$credits = $pdo->query('SELECT id_cre, num_credit FROM credit ORDER BY num_credit')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>Paiements</title><link rel="stylesheet" href="/banque/style.css"></head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<main class="main">
  <h1>Paiements</h1>
  <section class="panel">
    <h2>Ajouter paiement</h2>
    <form method="post" onsubmit="return validateForm(this)">
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <select name="id_cre" required>
          <option value="">--Sélectionner crédit--</option>
          <?php foreach($credits as $c): ?>
            <option value="<?=$c['id_cre']?>"><?=htmlspecialchars($c['num_credit'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row"><input type="date" name="date_payment" required></div>
      <div class="form-row"><input type="number" name="montant_total" placeholder="Montant total" step="0.01" required></div>
      <div class="form-row"><input type="number" name="montant_principal" placeholder="Montant principal" step="0.01"></div>
      <div class="form-row"><input type="number" name="montant_interet" placeholder="Montant intérêt" step="0.01"></div>
      <div class="form-row"><input name="piece_comptable" placeholder="Pièce comptable"></div>
      <div class="form-row"><input type="number" name="penalite" placeholder="Pénalité" step="0.01"></div>
      <div class="form-row"><button type="submit">Enregistrer paiement</button></div>
    </form>
  </section>
  <section class="panel">
    <h2>Historique</h2>
    <table class="table-simple">
      <thead><tr><th>ID</th><th>Crédit</th><th>Date</th><th>Montant</th><th>Principal</th><th>Intérêt</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($payments as $p): ?>
          <tr>
            <td><?=$p['id_payment']?></td>
            <td><?=htmlspecialchars($p['num_credit'])?></td>
            <td><?=$p['date_payment']?></td>
            <td><?=number_format($p['montant_total'],0,',',' ')?></td>
            <td><?=number_format($p['montant_principal'],0,',',' ')?></td>
            <td><?=number_format($p['montant_interet'],0,',',' ')?></td>
            <td><a class="btn small" href="?delete=<?=$p['id_payment']?>" onclick="return confirm('Supprimer ?')">🗑️</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="/banque/script.js"></script>
</body>
</html>
