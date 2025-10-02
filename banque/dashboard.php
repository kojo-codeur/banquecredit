<?php
require_once "config.php";

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    if ($role === 'admin' || $role === 'employe') {

        $clients = $pdo->query('SELECT COUNT(*) FROM client')->fetchColumn();
        
        $credits_en_cours = $pdo->prepare('SELECT COUNT(*) FROM credit WHERE etat = ?');
        $credits_en_cours->execute(['En cours']);
        $credits_en_cours = $credits_en_cours->fetchColumn();

        $credits_payes = $pdo->prepare('SELECT COUNT(*) FROM credit WHERE etat = ?');
        $credits_payes->execute(['Payé']);
        $credits_payes = $credits_payes->fetchColumn();

        $retards = $pdo->prepare('SELECT COUNT(*) FROM credit WHERE etat = ?');
        $retards->execute(['Retard']);
        $retards = $retards->fetchColumn();

        $last_credits = $pdo->query("SELECT c.num_credit, cl.nom, cl.prenom, c.montant, c.date_debut, c.date_fin, c.etat 
                                    FROM credit c 
                                    JOIN client cl ON c.id_cl = cl.id_cl 
                                    ORDER BY c.id_cre DESC LIMIT 5");
    } elseif ($role === 'client') {
        $client_id = $user['id_cl'];
        
        $comptes = $pdo->prepare("SELECT num, type, solde, date_ouverture 
                                 FROM compte 
                                 WHERE id_cl = ?");
        $comptes->execute([$client_id]);

        $credits = $pdo->prepare("SELECT num_credit, montant, date_debut, date_fin, etat 
                                 FROM credit 
                                 WHERE id_cl = ? 
                                 ORDER BY id_cre DESC");
        $credits->execute([$client_id]);

        $paiements = $pdo->prepare("SELECT p.date_payment, p.montant_total, p.montant_principal, p.montant_interet, p.etat 
                                   FROM payment p 
                                   JOIN credit c ON p.id_cre = c.id_cre 
                                   WHERE c.id_cl = ? 
                                   ORDER BY p.date_payment DESC LIMIT 5");
        $paiements->execute([$client_id]);
    }
} catch (PDOException $e) {
    $error = "Erreur de base de données : " . $e->getMessage();
}

$page = $_GET['page'] ?? 'dashboard';

$pages_autorisees = [];
if ($role === 'admin' || $role === 'employe') {
    $pages_autorisees = ['dashboard', 'clients', 'credits', 'comptes', 'manage_clients', 'manage_credits'];
} else {
    $pages_autorisees = ['dashboard', 'comptes', 'credits', 'mes_credits'];
}

$pages_map = [
    'dashboard' => 'pages/main.php',
    'clients' => 'pages/clients.php',
    'credits' => 'pages/credits.php',
    'comptes' => 'pages/comptes.php',
    'manage_clients' => 'pages/manage_clients.php',
    'manage_credits' => 'pages/manage_credits.php',
    'mes_credits' => 'pages/mes_credits.php'
];

if (!in_array($page, $pages_autorisees)) {
    $page = 'dashboard';
}

$page_file = $pages_map[$page] ?? 'pages/main.php';

if (!file_exists($page_file)) {
    $page_file = 'pages/main.php';
    $error = "Page non trouvée";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Microfinance</title>
    <link rel="shortcut icon" href="Uploads/logo.jpg" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="topbar">
        <div class="brand">Microfinance</div>
        <div class="user-info">
            <span><?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($role) ?>)</span>
            <a href="deconnexion.php" class="btn small danger"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
        </div>
    </header>

    <nav class="sidebar">
        <a href="?page=dashboard"><i class="fas fa-home"></i> Tableau de bord</a>
        <?php if ($role === 'admin' || $role === 'employe'): ?>
            <a href="?page=clients"><i class="fas fa-users"></i> Clients</a>
            <a href="?page=comptes"><i class="fas fa-piggy-bank"></i> Comptes</a>
            <a href="?page=credits"><i class="fas fa-credit-card"></i> Crédits</a>
            <a href="?page=manage_clients"><i class="fas fa-user-cog"></i> Gestion Clients</a>
            <a href="?page=manage_credits"><i class="fas fa-file-invoice"></i> Gestion Crédits</a>
        <?php else: ?>
            <a href="?page=comptes"><i class="fas fa-piggy-bank"></i> Mes Comptes</a>
            <a href="?page=credits"><i class="fas fa-credit-card"></i> Mes Crédits</a>
            <a href="?page=mes_credits"><i class="fas fa-history"></i> Historique Crédits</a>
        <?php endif; ?>
    </nav>

    <main class="main">
        <h1>Tableau de Bord - <?= htmlspecialchars(ucfirst($role)) ?></h1>

        <?php if (isset($error)): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php include $page_file; ?>
    </main>

    <footer class="footer">
        &copy; <?= date('Y') ?> Microfinance. Tous droits réservés.
    </footer>

    <script src="script.js"></script>
</body>
</html>