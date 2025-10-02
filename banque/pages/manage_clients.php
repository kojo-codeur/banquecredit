<?php
require_once "config.php";

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin'])) {
    header('Location: index.php');
    exit;
}


$clients = [];
$employes = [];
$stats = [
    'total_clients' => 0,
    'clients_avec_employe' => 0,
    'moyenne_comptes' => 0,
    'moyenne_credits' => 0
];
$error = null;
$success = null;


function generateUniqueUsername($pdo, $nom, $prenom) {
    $baseUsername = strtolower($prenom . '.' . $nom);
    $baseUsername = preg_replace('/[^a-z0-9]/', '', $baseUsername);
    $username = $baseUsername;
    $counter = 1;
    
    while (true) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() == 0) {
            return $username;
        }
        $username = $baseUsername . $counter;
        $counter++;
    }
}


function generateAccountNumber($pdo) {
    $prefix = 'ACC' . date('Ymd');
    $counter = 1;
    while (true) {
        $accountNumber = $prefix . str_pad($counter, 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM compte WHERE num = ?");
        $stmt->execute([$accountNumber]);
        if ($stmt->fetchColumn() == 0) {
            return $accountNumber;
        }
        $counter++;
    }
}


function validatePassword($password) {
    if (strlen($password) < 8) {
        throw new Exception('Le mot de passe doit contenir au moins 8 caractères');
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        throw new Exception('Le mot de passe doit contenir des lettres et des chiffres');
    }
    return true;
}

function validateEmployee($pdo, $id_employe) {
    if ($id_employe === null) {
        return true; 
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE id_user = ? AND role IN ('employe', 'admin')");
    $stmt->execute([$id_employe]);
    if ($stmt->fetchColumn() == 0) {
        throw new Exception('L\'employé sélectionné est invalide ou n\'est pas un employé/admin');
    }
    return true;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_client') {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        $password = trim($_POST['password']);
        $id_employe = !empty($_POST['id_employe']) ? (int)$_POST['id_employe'] : null;
        $account_type = trim($_POST['account_type']);

        
        if (empty($nom) || empty($prenom)) {
            throw new Exception('Le nom et le prénom sont obligatoires');
        }
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email invalide');
        }
        if ($telephone && !preg_match('/^[0-9+\-\s]{8,15}$/', $telephone)) {
            throw new Exception('Numéro de téléphone invalide');
        }
        validatePassword($password);
        if (!in_array($account_type, ['courant', 'epargne'])) {
            throw new Exception('Type de compte invalide');
        }
        validateEmployee($pdo, $id_employe);

        
        error_log("Starting transaction for add_client");
        if (!$pdo->beginTransaction()) {
            throw new Exception('Impossible de démarrer la transaction');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO client (nom, prenom, telephone, adresse, email, date_inscription, id_employe) 
            VALUES (?, ?, ?, ?, ?, CURDATE(), ?)
        ");
        $stmt->execute([$nom, $prenom, $telephone, $adresse, $email, $id_employe]);
        $client_id = $pdo->lastInsertId();

        
        $username = generateUniqueUsername($pdo, $nom, $prenom);
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO user (username, password, role, id_cl, est_actif) 
            VALUES (?, ?, 'client', ?, 1)
        ");
        $stmt->execute([$username, $hashedPassword, $client_id]);

        
        $account_number = generateAccountNumber($pdo);
        $stmt = $pdo->prepare("
            INSERT INTO compte (num, date_ouverture, frais_ouverture, solde, type, id_cl)
            VALUES (?, CURDATE(), ?, ?, ?, ?)
        ");
        $stmt->execute([$account_number, 0.00, 0.00, $account_type, $client_id]);

        $pdo->commit();
        error_log("Transaction committed for add_client");
        $success = "Client ajouté avec succès. Identifiants: $username / [mot de passe fourni]";

    } catch (Exception $e) {
        error_log("Error in add_client: " . $e->getMessage());
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            error_log("Transaction echec");
        }
        $error = 'Erreur lors de l\'ajout du client: ' . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_employe') {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        $password = trim($_POST['password']);

        
        if (empty($nom) || empty($prenom)) {
            throw new Exception('Le nom et le prénom sont obligatoires');
        }
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email invalide');
        }
        if ($telephone && !preg_match('/^[0-9+\-\s]{8,15}$/', $telephone)) {
            throw new Exception('Numéro de téléphone invalide');
        }
        validatePassword($password);

        
        error_log("Starting transaction for add_employe");
        if (!$pdo->beginTransaction()) {
            throw new Exception('Impossible de démarrer la transaction');
        }

        
        $stmt = $pdo->prepare("
            INSERT INTO employe (nom, prenom, telephone, adresse, email) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nom, $prenom, $telephone, $adresse, $email]);
        $employe_id = $pdo->lastInsertId();

        
        $username = generateUniqueUsername($pdo, $nom, $prenom);
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO user (username, password, role, id_emp, est_actif) 
            VALUES (?, ?, 'employe', ?, 1)
        ");
        $stmt->execute([$username, $hashedPassword, $employe_id]);

        $pdo->commit();
        error_log("Transaction committed for add_employe");
        $success = "Employé ajouté avec succès. Identifiants: $username / [mot de passe fourni]";

    } catch (Exception $e) {
        error_log("Error in add_employe: " . $e->getMessage());
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            error_log("Transaction echoue");
        }
        $error = 'Erreur lors de l\'ajout de l\'employé: ' . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_client') {
    try {
        $id_cl = (int)$_POST['id_cl'];
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        $id_employe = !empty($_POST['id_employe']) ? (int)$_POST['id_employe'] : null;
        $password = !empty($_POST['password']) ? trim($_POST['password']) : null;

        
        if (empty($nom) || empty($prenom)) {
            throw new Exception('Le nom et le prénom sont obligatoires');
        }
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email invalide');
        }
        if ($telephone && !preg_match('/^[0-9+\-\s]{8,15}$/', $telephone)) {
            throw new Exception('Numéro de téléphone invalide');
        }
        if ($password) {
            validatePassword($password);
        }
        validateEmployee($pdo, $id_employe);

        
        error_log("Starting transaction for edit_client");
        if (!$pdo->beginTransaction()) {
            throw new Exception('Impossible de démarrer la transaction');
        }

        
        $stmt = $pdo->prepare("
            UPDATE client 
            SET nom = ?, prenom = ?, telephone = ?, adresse = ?, email = ?, id_employe = ?
            WHERE id_cl = ?
        ");
        $stmt->execute([$nom, $prenom, $telephone, $adresse, $email, $id_employe, $id_cl]);

        
        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE user SET password = ? WHERE id_cl = ?");
            $stmt->execute([$hashedPassword, $id_cl]);
        }

        $pdo->commit();
        error_log("Transaction committed for edit_client");
        $success = 'Client mis à jour avec succès';

    } catch (Exception $e) {
        error_log("Error in edit_client: " . $e->getMessage());
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            error_log("Transaction echoue");
        }
        $error = 'Erreur lors de la mise à jour du client: ' . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_client') {
    try {
        $id_cl = (int)$_POST['id_cl'];

        
        error_log("Starting transaction for delete_client");
        if (!$pdo->beginTransaction()) {
            throw new Exception('Impossible de démarrer la transaction');
        }

        
        $stmt = $pdo->prepare("DELETE FROM user WHERE id_cl = ?");
        $stmt->execute([$id_cl]);

        
        $stmt = $pdo->prepare("DELETE FROM client WHERE id_cl = ?");
        $stmt->execute([$id_cl]);

        $pdo->commit();
        error_log("Transaction committed for delete_client");
        $success = 'Client supprimé avec succès';

    } catch (Exception $e) {
        error_log("Error in delete_client: " . $e->getMessage());
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            error_log("Transaction echoue");
        }
        $error = 'Erreur lors de la suppression du client: ' . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_employe') {
    try {
        $id_cl = (int)$_POST['id_cl'];
        $id_employe = !empty($_POST['id_employe']) ? (int)$_POST['id_employe'] : null;

        validateEmployee($pdo, $id_employe);

        $stmt = $pdo->prepare("UPDATE client SET id_employe = ? WHERE id_cl = ?");
        $stmt->execute([$id_employe, $id_cl]);

        $success = 'Employé assigné avec succès';

    } catch (Exception $e) {
        error_log("Error in assign_employe: " . $e->getMessage());
        $error = 'Erreur lors de l\'assignation: ' . $e->getMessage();
    }
}


try {
    $stmt = $pdo->query("
        SELECT 
            c.*,
            COUNT(DISTINCT co.id_comp) as nb_comptes,
            COUNT(DISTINCT cr.id_cre) as nb_credits,
            SUM(CASE WHEN cr.etat = 'En cours' THEN 1 ELSE 0 END) as credits_en_cours,
            SUM(CASE WHEN cr.etat = 'Retard' THEN 1 ELSE 0 END) as credits_retard,
            SUM(CASE WHEN cr.etat = 'Payé' THEN 1 ELSE 0 END) as credits_payes,
            u.username as employe_attribue,
            u2.username as client_username,
            MAX(co.date_ouverture) as derniere_ouverture,
            MAX(cr.date_debut) as dernier_credit
        FROM client c 
        LEFT JOIN compte co ON c.id_cl = co.id_cl 
        LEFT JOIN credit cr ON c.id_cl = cr.id_cl 
        LEFT JOIN user u ON c.id_employe = u.id_user
        LEFT JOIN user u2 ON c.id_cl = u2.id_cl
        GROUP BY c.id_cl
        ORDER BY c.date_inscription DESC
    ");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    
    $employes = $pdo->query("SELECT id_user as id, username FROM user WHERE role IN ('employe', 'admin')")->fetchAll();

    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_clients,
            COUNT(DISTINCT id_employe) as clients_avec_employe,
            COALESCE(AVG(nb_comptes), 0) as moyenne_comptes,
            COALESCE(AVG(nb_credits), 0) as moyenne_credits
        FROM (
            SELECT 
                c.id_cl,
                c.id_employe,
                COUNT(DISTINCT co.id_comp) as nb_comptes,
                COUNT(DISTINCT cr.id_cre) as nb_credits
            FROM client c
            LEFT JOIN compte co ON c.id_cl = co.id_cl
            LEFT JOIN credit cr ON c.id_cl = cr.id_cl
            GROUP BY c.id_cl
        ) as stats
    ");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error fetching clients and stats: " . $e->getMessage());
    $error = "Erreur lors de la récupération des données: " . $e->getMessage();
}
?>

<div class="container">
    <div class="header">
        <div>
            <h1>Gestion des Clients et Employés</h1>
        </div>
        <div class="btn-group">
            <button class="btn primary" onclick="openModal('addClientModal')">
                <i class="fas fa-user-plus"></i> Nouveau Client
            </button>
            <button class="btn primary" onclick="openModal('addEmployeModal')">
                <i class="fas fa-user-tie"></i> Nouvel Employé
            </button>
            <button class="btn success" onclick="exportClients()">
                <i class="fas fa-download"></i> Exporter
            </button>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($success)): ?>
        <div class="alert success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="cards">
        <div class="card">
            <div class="card-title">Total Clients</div>
            <div class="card-value"><?= htmlspecialchars($stats['total_clients'] ?? 0) ?></div>
            <div class="card-subtitle">
                <?= htmlspecialchars($stats['clients_avec_employe'] ?? 0) ?> avec employé
            </div>
        </div>
        <div class="card">
            <div class="card-title">Moyenne Comptes</div>
            <div class="card-value"><?= number_format($stats['moyenne_comptes'] ?? 0, 1) ?></div>
            <div class="card-subtitle">par client</div>
        </div>
        <div class="card">
            <div class="card-title">Moyenne Crédits</div>
            <div class="card-value"><?= number_format($stats['moyenne_credits'] ?? 0, 1) ?></div>
            <div class="card-subtitle">par client</div>
        </div>
        <div class="card">
            <div class="card-title">Clients Actifs</div>
            <div class="card-value">
                <?= count(array_filter($clients, function($c) { 
                    return ($c['nb_credits'] ?? 0) > 0 && (($c['credits_en_cours'] ?? 0) > 0 || ($c['credits_retard'] ?? 0) > 0);
                })) ?>
            </div>
            <div class="card-subtitle">avec crédits en cours</div>
        </div>
    </div>
    
    <div class="panel">
        <h3><i class="fas fa-filter"></i> Filtres et Recherche</h3>
        <div class="filters" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <div class="form-row">
                <label for="searchNom">Nom</label>
                <input type="text" id="searchNom" placeholder="Rechercher par nom..." onkeyup="filterClients()">
            </div>
            <div class="form-row">
                <label for="filterEmploye">Employé assigné</label>
                <select id="filterEmploye" onchange="filterClients()">
                    <option value="">Tous les employés</option>
                    <?php foreach ($employes as $emp): ?>
                        <option value="<?= htmlspecialchars($emp['username']) ?>">
                            <?= htmlspecialchars($emp['username']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="filterStatut">Statut crédit</label>
                <select id="filterStatut" onchange="filterClients()">
                    <option value="">Tous les statuts</option>
                    <option value="avec_credits">Avec crédits</option>
                    <option value="sans_credits">Sans crédits</option>
                    <option value="en_retard">En retard</option>
                </select>
            </div>
        </div>
    </div>

    
    <div class="table-responsive">
        <table class="table-simple" id="clientsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom Complet</th>
                    <th>Contact</th>
                    <th>Employé</th>
                    <th>Username</th>
                    <th>Comptes</th>
                    <th>Crédits</th>
                    <th>En Cours</th>
                    <th>Retard</th>
                    <th>Payés</th>
                    <th>Inscription</th>
                    <th>Dernière Activité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clients)): ?>
                    <tr>
                        <td colspan="13">
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <h3>Aucun client trouvé</h3>
                                <p>Commencez par ajouter votre premier client</p>
                                <button class="btn primary" style="margin-top: 15px;" onclick="openModal('addClientModal')">
                                    <i class="fas fa-plus"></i> Ajouter un client
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clients as $client): 
                        $derniere_activite = max(
                            $client['derniere_ouverture'] ? strtotime($client['derniere_ouverture']) : 0,
                            $client['dernier_credit'] ? strtotime($client['dernier_credit']) : 0
                        );
                    ?>
                        <tr class="client-row" 
                            data-nom="<?= htmlspecialchars(strtolower($client['nom'] . ' ' . $client['prenom'])) ?>"
                            data-employe="<?= htmlspecialchars(strtolower($client['employe_attribue'] ?? '')) ?>"
                            data-statut="<?= 
                                ($client['credits_retard'] > 0 ? 'en_retard' : 
                                ($client['nb_credits'] > 0 ? 'avec_credits' : 'sans_credits')) 
                            ?>">
                            <td>#<?= htmlspecialchars($client['id_cl']) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?></strong>
                                <?php if ($client['credits_retard'] > 0): ?>
                                    <span style="color: #e74c3c; margin-left: 5px;" title="Client en retard">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><i class="fas fa-envelope"></i> <?= htmlspecialchars($client['email'] ?? 'Non renseigné') ?></div>
                                <div style="font-size: 0.9em; color: #666; margin-top: 5px;">
                                    <i class="fas fa-phone"></i> <?= htmlspecialchars($client['telephone'] ?? 'Non renseigné') ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($client['employe_attribue']): ?>
                                    <span class="etat actif"><?= htmlspecialchars($client['employe_attribue']) ?></span>
                                <?php else: ?>
                                    <span class="etat inactif">Non assigné</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($client['client_username'] ?? 'N/A') ?></td>
                            <td>
                                <span class="<?= ($client['nb_comptes'] ?? 0) > 0 ? 'etat actif' : 'etat inactif' ?>">
                                    <?= htmlspecialchars($client['nb_comptes'] ?? 0) ?>
                                </span>
                            </td>
                            <td>
                                <span class="<?= ($client['nb_credits'] ?? 0) > 0 ? 'etat actif' : 'etat inactif' ?>">
                                    <?= htmlspecialchars($client['nb_credits'] ?? 0) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($client['credits_en_cours'] ?? 0) ?></td>
                            <td>
                                <?php if (($client['credits_retard'] ?? 0) > 0): ?>
                                    <span class="etat retard"><?= htmlspecialchars($client['credits_retard']) ?></span>
                                <?php else: ?>
                                    <?= htmlspecialchars($client['credits_retard'] ?? 0) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($client['credits_payes'] ?? 0) ?></td>
                            <td><?= date('d/m/Y', strtotime($client['date_inscription'])) ?></td>
                            <td>
                                <?php if ($derniere_activite > 0): ?>
                                    <?= date('d/m/Y', $derniere_activite) ?>
                                <?php else: ?>
                                    <span style="color: #999;">Aucune</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn small primary" onclick="openEditClientModal(<?= $client['id_cl'] ?>)" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn small success" onclick="openClientDetailsModal(<?= $client['id_cl'] ?>)" title="Détails">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn small secondary" onclick="assignEmploye(<?= $client['id_cl'] ?>)" title="Assigner employé">
                                        <i class="fas fa-user-tie"></i>
                                    </button>
                                    <button class="btn small danger" onclick="deleteClient(<?= $client['id_cl'] ?>)" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<div id="addClientModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addClientModal')">&times;</span>
        <h2><i class="fas fa-user-plus"></i> Ajouter un Nouveau Client</h2>
        <form method="post">
            <input type="hidden" name="action" value="add_client">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-row">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" required>
                </div>
                <div class="form-row">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" required>
                </div>
            </div>
            <div class="form-row">
                <label for="email">Email</label>
                <input type="email" id="email" name="email">
            </div>
            <div class="form-row">
                <label for="telephone">Téléphone</label>
                <input type="text" id="telephone" name="telephone">
            </div>
            <div class="form-row">
                <label for="adresse">Adresse complète</label>
                <textarea id="adresse" name="adresse" rows="3"></textarea>
            </div>
            <div class="form-row">
                <label for="password">Mot de passe *</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-row">
                <label for="account_type">Type de compte *</label>
                <select id="account_type" name="account_type" required>
                    <option value="courant">Compte courant</option>
                    <option value="epargne">Compte épargne</option>
                </select>
            </div>
            <div class="form-row">
                <label for="id_employe">Employé assigné</label>
                <select id="id_employe" name="id_employe">
                    <option value="">Non assigné</option>
                    <?php foreach ($employes as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('addClientModal')">Annuler</button>
                <button type="submit" class="btn primary">Créer le Client</button>
            </div>
        </form>
    </div>
</div>


<div id="addEmployeModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addEmployeModal')">&times;</span>
        <h2><i class="fas fa-user-tie"></i> Ajouter un Nouvel Employé</h2>
        <form method="post">
            <input type="hidden" name="action" value="add_employe">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-row">
                    <label for="emp_nom">Nom *</label>
                    <input type="text" id="emp_nom" name="nom" required>
                </div>
                <div class="form-row">
                    <label for="emp_prenom">Prénom *</label>
                    <input type="text" id="emp_prenom" name="prenom" required>
                </div>
            </div>
            <div class="form-row">
                <label for="emp_email">Email</label>
                <input type="email" id="emp_email" name="email">
            </div>
            <div class="form-row">
                <label for="emp_telephone">Téléphone</label>
                <input type="text" id="emp_telephone" name="telephone">
            </div>
            <div class="form-row">
                <label for="emp_adresse">Adresse complète</label>
                <textarea id="emp_adresse" name="adresse" rows="3"></textarea>
            </div>
            <div class="form-row">
                <label for="emp_password">Mot de passe *</label>
                <input type="password" id="emp_password" name="password" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('addEmployeModal')">Annuler</button>
                <button type="submit" class="btn primary">Créer l'Employé</button>
            </div>
        </form>
    </div>
</div>


<div id="editClientModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('editClientModal')">&times;</span>
        <h2><i class="fas fa-edit"></i> Modifier le Client</h2>
        <form method="post" id="editClientForm">
            <input type="hidden" name="action" value="edit_client">
            <input type="hidden" name="id_cl" id="edit_client_id">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-row">
                    <label for="edit_nom">Nom *</label>
                    <input type="text" id="edit_nom" name="nom" required>
                </div>
                <div class="form-row">
                    <label for="edit_prenom">Prénom *</label>
                    <input type="text" id="edit_prenom" name="prenom" required>
                </div>
            </div>
            <div class="form-row">
                <label for="edit_email">Email</label>
                <input type="email" id="edit_email" name="email">
            </div>
            <div class="form-row">
                <label for="edit_telephone">Téléphone</label>
                <input type="text" id="edit_telephone" name="telephone">
            </div>
            <div class="form-row">
                <label for="edit_adresse">Adresse complète</label>
                <textarea id="edit_adresse" name="adresse" rows="3"></textarea>
            </div>
            <div class="form-row">
                <label for="edit_password">Nouveau mot de passe (optionnel)</label>
                <input type="password" id="edit_password" name="password">
            </div>
            <div class="form-row">
                <label for="edit_id_employe">Employé assigné</label>
                <select id="edit_id_employe" name="id_employe">
                    <option value="">Non assigné</option>
                    <?php foreach ($employes as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('editClientModal')">Annuler</button>
                <button type="submit" class="btn primary">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>


<div id="clientDetailsModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('clientDetailsModal')">&times;</span>
        <h2><i class="fas fa-user"></i> Détails du Client</h2>
        <div id="clientDetailsContent"></div>
        <div class="modal-footer">
            <button type="button" class="btn secondary" onclick="closeModal('clientDetailsModal')">Fermer</button>
        </div>
    </div>
</div>


<div id="assignEmployeModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('assignEmployeModal')">&times;</span>
        <h2><i class="fas fa-user-tie"></i> Assigner un Employé</h2>
        <form method="post">
            <input type="hidden" name="action" value="assign_employe">
            <input type="hidden" id="assign_client_id" name="id_cl">
            <div class="form-row">
                <label for="assign_id_employe">Sélectionner un employé</label>
                <select id="assign_id_employe" name="id_employe">
                    <option value="">Non assigné</option>
                    <?php foreach ($employes as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('assignEmployeModal')">Annuler</button>
                <button type="submit" class="btn primary">Assigner</button>
            </div>
        </form>
    </div>
</div>

<script>
    
const clientsData = <?php echo json_encode($clients); ?>;

function filterClients() {
    const searchNom = document.getElementById('searchNom').value.toLowerCase();
    const filterEmploye = document.getElementById('filterEmploye').value.toLowerCase();
    const filterStatut = document.getElementById('filterStatut').value;

    const rows = document.querySelectorAll('.client-row');

    rows.forEach(row => {
        const nom = row.getAttribute('data-nom');
        const employe = row.getAttribute('data-employe');
        const statut = row.getAttribute('data-statut');

        const nomMatch = nom.includes(searchNom);
        const employeMatch = filterEmploye === '' || employe.includes(filterEmploye);
        const statutMatch = filterStatut === '' || statut === filterStatut;

        row.style.display = (nomMatch && employeMatch && statutMatch) ? '' : 'none';
    });
}

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

function assignEmploye(clientId) {
    document.getElementById('assign_client_id').value = clientId;
    openModal('assignEmployeModal');
}

function openEditClientModal(clientId) {
    const client = clientsData.find(c => c.id_cl == clientId);
    if (client) {
        document.getElementById('edit_client_id').value = client.id_cl;
        document.getElementById('edit_nom').value = client.nom;
        document.getElementById('edit_prenom').value = client.prenom;
        document.getElementById('edit_email').value = client.email || '';
        document.getElementById('edit_telephone').value = client.telephone || '';
        document.getElementById('edit_adresse').value = client.adresse || '';
        document.getElementById('edit_id_employe').value = client.id_employe || '';
        document.getElementById('edit_password').value = '';
        openModal('editClientModal');
    }
}

function openClientDetailsModal(clientId) {
    const client = clientsData.find(c => c.id_cl == clientId);
    if (client) {
        const content = `
            <div class="panel">
                <h3>Informations Générales</h3>
                <p><strong>Nom:</strong> ${client.prenom} ${client.nom}</p>
                <p><strong>Email:</strong> ${client.email || 'Non renseigné'}</p>
                <p><strong>Téléphone:</strong> ${client.telephone || 'Non renseigné'}</p>
                <p><strong>Adresse:</strong> ${client.adresse || 'Non renseignée'}</p>
                <p><strong>Date d'inscription:</strong> ${new Date(client.date_inscription).toLocaleDateString('fr-FR')}</p>
                <p><strong>Employé assigné:</strong> ${client.employe_attribue || 'Non assigné'}</p>
                <p><strong>Nom d'utilisateur:</strong> ${client.client_username || 'N/A'}</p>
            </div>
            <div class="panel">
                <h3>Statistiques</h3>
                <p><strong>Comptes:</strong> ${client.nb_comptes || 0}</p>
                <p><strong>Crédits:</strong> ${client.nb_credits || 0}</p>
                <p><strong>Crédits en cours:</strong> ${client.credits_en_cours || 0}</p>
                <p><strong>Crédits en retard:</strong> ${client.credits_retard || 0}</p>
                <p><strong>Crédits payés:</strong> ${client.credits_payes || 0}</p>
            </div>
        `;
        document.getElementById('clientDetailsContent').innerHTML = content;
        openModal('clientDetailsModal');
    }
}

function deleteClient(clientId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce client ? Cette action est irréversible.')) {
        if (confirm('Cette action supprimera également tous les comptes et crédits associés. Confirmer la suppression ?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_client">
                <input type="hidden" name="id_cl" value="${clientId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
}

function exportClients() {
    window.location.href = 'actions/export_clients.php';
}

window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }
});
</script>