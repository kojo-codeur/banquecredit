<?php
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
$user = $_SESSION['user'];
?>
<header class="topbar">
    <div class="brand">Microfinance</div>
    <div class="user-info">
        <span><?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['role']) ?>)</span>
        <a href="deconnexion.php" class="btn-logout">Déconnexion</a>
    </div>
</header>
<nav class="sidebar">
    <?php if ($user['role'] === 'admin' || $user['role'] === 'employe'): ?>
        <a href="?page=dashboard"><i class="fas fa-tachometer-alt"></i> Tableau de Bord</a>
        <!-- <a href="?page=clients"><i class="fas fa-users"></i> Clients</a>
        <a href="?page=credits"><i class="fas fa-credit-card"></i> Crédits</a>
        <a href="?page=comptes"><i class="fas fa-piggy-bank"></i> Comptes</a> -->
        <?php if ($user['role'] === 'admin'): ?>
            <a href="?page=manage_clients"><i class="fas fa-user-cog"></i> Gestion Clients</a>
            <a href="?page=manage_credits"><i class="fas fa-cog"></i> Gestion Crédits</a>
        <?php endif; ?>
    <?php else: ?>
        <a href="?page=dashboard"><i class="fas fa-user"></i> Mes Informations</a>
        <a href="?page=comptes"><i class="fas fa-piggy-bank"></i> Mes Comptes</a>
        <a href="?page=mes_credits"><i class="fas fa-credit-card"></i> Mes Crédits</a>
    <?php endif; ?>
</nav>