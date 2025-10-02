<?php
session_start();
require_once __DIR__ . '/../config.php';
if (!isset($_SESSION['user'])) { header('Location: ../index.php'); exit; }
// Only admin
if ($_SESSION['user']['role'] !== 'admin') { die('Accès refusé'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $id_cl = !empty($_POST['id_cl']) ? (int)$_POST['id_cl'] : null;
    $id_emp = !empty($_POST['id_emp']) ? (int)$_POST['id_emp'] : null;
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO user (username, password, role, id_cl, id_emp) VALUES (?,?,?,?,?)');
    $stmt->execute([$username, $hash, $role, $id_cl, $id_emp]);
    header('Location: /banque/pages/users.php'); exit;
}
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE FROM user WHERE id_user=?');
    $stmt->execute([ (int)$_GET['delete'] ]);
    header('Location: /banque/pages/users.php'); exit;
}
$users = $pdo->query('SELECT u.*, c.nom AS client_nom, e.nom AS emp_nom FROM user u LEFT JOIN client c ON u.id_cl = c.id_cl LEFT JOIN employe e ON u.id_emp = e.id')->fetchAll(PDO::FETCH_ASSOC);
$clients = $pdo->query('SELECT id_cl, nom, prenom FROM client')->fetchAll(PDO::FETCH_ASSOC);
$emps = $pdo->query('SELECT id, nom, prenom FROM employe')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>Utilisateurs</title><link rel="stylesheet" href="/banque/style.css"></head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<main class="main">
  <h1>Utilisateurs</h1>
  <section class="panel">
    <h2>Créer un utilisateur</h2>
    <form method="post" onsubmit="return validateForm(this)">
      <input type="hidden" name="action" value="add">
      <div class="form-row"><input name="username" placeholder="Nom d'utilisateur" required></div>
      <div class="form-row"><input type="password" name="password" placeholder="Mot de passe" required></div>
      <div class="form-row">
        <select name="role" required><option value="admin">Admin</option><option value="employe">Employé</option><option value="client">Client</option></select>
      </div>
      <div class="form-row">
        <select name="id_cl"><option value="">--Lier à client--</option><?php foreach($clients as $c): ?><option value="<?=$c['id_cl']?>"><?=htmlspecialchars($c['nom'].' '.$c['prenom'])?></option><?php endforeach; ?></select>
      </div>
      <div class="form-row">
        <select name="id_emp"><option value="">--Lier à employé--</option><?php foreach($emps as $e): ?><option value="<?=$e['id']?>"><?=htmlspecialchars($e['nom'].' '.$e['prenom'])?></option><?php endforeach; ?></select>
      </div>
      <div class="form-row"><button type="submit">Créer</button></div>
    </form>
  </section>
  <section class="panel">
    <h2>Liste des utilisateurs</h2>
    <table class="table-simple">
      <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Lié</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($users as $u): ?>
          <tr>
            <td><?=$u['id_user']?></td>
            <td><?=htmlspecialchars($u['username'])?></td>
            <td><?=htmlspecialchars($u['role'])?></td>
            <td><?=htmlspecialchars($u['client_nom'] ?? $u['emp_nom'] ?? '-')?></td>
            <td><a class="btn small" href="?delete=<?=$u['id_user']?>" onclick="return confirm('Supprimer utilisateur ?')">Supprimer</a></td>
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
