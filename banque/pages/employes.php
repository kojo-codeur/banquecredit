<?php

if ($role !== 'admin') {
    echo '<div class="alert error">Accès non autorisé</div>';
    return;
}

try {
    
    $stmt = $pdo->query("
        SELECT u.id, u.username, u.role, u.date_creation, u.est_actif,
               COUNT(DISTINCT c.id_cl) as clients_gères
        FROM users u 
        LEFT JOIN client c ON u.id = c.id_employe 
        WHERE u.role IN ('employe', 'admin')
        GROUP BY u.id
        ORDER BY u.date_creation DESC
    ");
    $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des employés: " . $e->getMessage();
}
?>

<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Gestion des Employés</h2>
        <button class="btn" onclick="openModal('addEmployeModal')">
            <i class="fas fa-plus"></i> Ajouter un Employé
        </button>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table-simple">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom d'utilisateur</th>
                    <th>Rôle</th>
                    <th>Clients gérés</th>
                    <th>Statut</th>
                    <th>Date Création</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employes as $employe): ?>
                    <tr>
                        <td><?= htmlspecialchars($employe['id']) ?></td>
                        <td><?= htmlspecialchars($employe['username']) ?></td>
                        <td><?= htmlspecialchars($employe['role']) ?></td>
                        <td><?= htmlspecialchars($employe['clients_gères']) ?></td>
                        <td>
                            <span class="etat <?= $employe['est_actif'] ? 'actif' : 'inactif' ?>">
                                <?= $employe['est_actif'] ? 'Actif' : 'Inactif' ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y', strtotime($employe['date_creation'])) ?></td>
                        <td>
                            <button class="btn small" onclick="openEditEmployeModal(<?= htmlspecialchars($employe['id']) ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn small" style="background: #dc3545;" onclick="deleteEmploye(<?= htmlspecialchars($employe['id']) ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="addEmployeModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addEmployeModal')">&times;</span>
        <h2>Ajouter un Employé</h2>
        <form id="addEmployeForm" method="post" action="actions/add_employe.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            
            <div class="form-row">
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-row">
                <label for="password">Mot de passe</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required>
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-row">
                <label for="role">Rôle</label>
                <select id="role" name="role" required>
                    <option value="employe">Employé</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>
            
            <button type="submit" class="btn">Ajouter l'Employé</button>
        </form>
    </div>
</div>