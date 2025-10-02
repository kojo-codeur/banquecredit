<?php


$host = "localhost";
$user = "root";
$pass = "";
$db   = "microfinance_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur connexion BD : " . $e->getMessage());
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'employe'])) {
    echo '<div class="alert error">Accès non autorisé</div>';
    exit;
}


$clients = [];
$error = null;
$success = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Token CSRF invalide";
    } else {
        
        if (isset($_POST['action']) && $_POST['action'] === 'add_client') {
            try {
                $nom = trim($_POST['nom']);
                $prenom = trim($_POST['prenom']);
                $email = trim($_POST['email']);
                $telephone = trim($_POST['telephone']);
                $adresse = trim($_POST['adresse']);

                
                if (empty($nom) || empty($prenom)) {
                    throw new Exception('Le nom et le prénom sont obligatoires');
                }

                
                $stmt = $pdo->prepare("
                    INSERT INTO client (nom, prenom, telephone, adresse, email, date_inscription) 
                    VALUES (?, ?, ?, ?, ?, CURDATE())
                ");
                
                $stmt->execute([$nom, $prenom, $telephone, $adresse, $email]);
                
                $success = 'Client ajouté avec succès';
                
            } catch (Exception $e) {
                $error = 'Erreur lors de l\'ajout du client: ' . $e->getMessage();
            }
        }

        
        elseif (isset($_POST['action']) && $_POST['action'] === 'update_client') {
            try {
                $id_cl = (int)$_POST['id_cl'];
                $nom = trim($_POST['nom']);
                $prenom = trim($_POST['prenom']);
                $email = trim($_POST['email']);
                $telephone = trim($_POST['telephone']);
                $adresse = trim($_POST['adresse']);

                
                if (empty($nom) || empty($prenom)) {
                    throw new Exception('Le nom et le prénom sont obligatoires');
                }

                
                $stmt = $pdo->prepare("
                    UPDATE client 
                    SET nom = ?, prenom = ?, telephone = ?, adresse = ?, email = ?
                    WHERE id_cl = ?
                ");
                
                $stmt->execute([$nom, $prenom, $telephone, $adresse, $email, $id_cl]);
                
                $success = 'Client modifié avec succès';
                
            } catch (Exception $e) {
                $error = 'Erreur lors de la modification du client: ' . $e->getMessage();
            }
        }

        
        elseif (isset($_POST['action']) && $_POST['action'] === 'delete_client') {
            try {
                $id_cl = (int)$_POST['id_cl'];

                
                $stmt = $pdo->prepare("SELECT id_cl FROM client WHERE id_cl = ?");
                $stmt->execute([$id_cl]);
                $client = $stmt->fetch();

                if (!$client) {
                    throw new Exception('Client non trouvé');
                }

                
                $pdo->beginTransaction();

                try {
                    
                    $stmt = $pdo->prepare("DELETE FROM user WHERE id_cl = ?");
                    $stmt->execute([$id_cl]);

                    
                    $stmt = $pdo->prepare("DELETE FROM compte WHERE id_cl = ?");
                    $stmt->execute([$id_cl]);

                    
                    $stmt = $pdo->prepare("DELETE FROM credit WHERE id_cl = ?");
                    $stmt->execute([$id_cl]);

                    
                    $stmt = $pdo->prepare("DELETE FROM client WHERE id_cl = ?");
                    $stmt->execute([$id_cl]);

                    $pdo->commit();
                    $success = 'Client supprimé avec succès';

                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
                
            } catch (Exception $e) {
                $error = 'Erreur lors de la suppression du client: ' . $e->getMessage();
            }
        }
    }
}


try {
    $stmt = $pdo->query("
        SELECT c.*, 
               COUNT(DISTINCT co.id_comp) as nb_comptes, 
               COUNT(DISTINCT cr.id_cre) as nb_credits
        FROM client c 
        LEFT JOIN compte co ON c.id_cl = co.id_cl 
        LEFT JOIN credit cr ON c.id_cl = cr.id_cl 
        GROUP BY c.id_cl
        ORDER BY c.date_inscription DESC
    ");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des clients: " . $e->getMessage();
}
?>


<div class="container">
    <div class="panel">
        <div class="panel-header">
            <h2>Gestion des Clients</h2>
            <button class="btn" onclick="openModal('addClientModal')">
                <i class="fas fa-plus"></i> Ajouter un Client
            </button>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table-simple">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Comptes</th>
                        <th>Crédits</th>
                        <th>Date Inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <h3>Aucun client trouvé</h3>
                                    <p>Commencez par ajouter votre premier client</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $client): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($client['id_cl']) ?></td>
                                <td><?= htmlspecialchars($client['nom']) ?></td>
                                <td><?= htmlspecialchars($client['prenom'] ?? '') ?></td>
                                <td><?= htmlspecialchars($client['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($client['telephone'] ?? '') ?></td>
                                <td><?= htmlspecialchars($client['nb_comptes'] ?? 0) ?></td>
                                <td><?= htmlspecialchars($client['nb_credits'] ?? 0) ?></td>
                                <td><?= $client['date_inscription'] ? date('d/m/Y', strtotime($client['date_inscription'])) : '' ?></td>
                                <td>
                                    <div class="actions">
                                        <button class="btn small primary" onclick="openEditClientModal(<?= $client['id_cl'] ?>)" title="Modifier">
                                            <i class="fas fa-edit"></i>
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
</div>

<div id="addClientModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addClientModal')">&times;</span>
        <h2><i class="fas fa-user-plus"></i> Ajouter un Client</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="add_client">
            
            <div class="form-row">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom" required>
            </div>
            
            <div class="form-row">
                <label for="prenom">Prénom *</label>
                <input type="text" id="prenom" name="prenom" required>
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
                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse" rows="3"></textarea>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn secondary" onclick="closeModal('addClientModal')">Annuler</button>
                <button type="submit" class="btn primary">Ajouter le Client</button>
            </div>
        </form>
    </div>
</div>

<div id="editClientModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('editClientModal')">&times;</span>
        <h2><i class="fas fa-edit"></i> Modifier le Client</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="update_client">
            <input type="hidden" id="edit_id_cl" name="id_cl">
            
            <div class="form-row">
                <label for="edit_nom">Nom *</label>
                <input type="text" id="edit_nom" name="nom" required>
            </div>
            
            <div class="form-row">
                <label for="edit_prenom">Prénom *</label>
                <input type="text" id="edit_prenom" name="prenom" required>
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
                <label for="edit_adresse">Adresse</label>
                <textarea id="edit_adresse" name="adresse" rows="3"></textarea>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn secondary" onclick="closeModal('editClientModal')">Annuler</button>
                <button type="submit" class="btn primary">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<form id="deleteForm" method="post" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="action" value="delete_client">
    <input type="hidden" name="id_cl" id="delete_client_id">
</form>

<script>
const clientsData = <?php echo json_encode($clients); ?>;

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

function openEditClientModal(clientId) {
    const client = clientsData.find(c => c.id_cl == clientId);
    if (client) {
        document.getElementById('edit_id_cl').value = client.id_cl;
        document.getElementById('edit_nom').value = client.nom || '';
        document.getElementById('edit_prenom').value = client.prenom || '';
        document.getElementById('edit_email').value = client.email || '';
        document.getElementById('edit_telephone').value = client.telephone || '';
        document.getElementById('edit_adresse').value = client.adresse || '';
        openModal('editClientModal');
    }
}

function deleteClient(clientId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce client ? Cette action est irréversible.')) {
        if (confirm('Tous les comptes et crédits associés seront également supprimés. Confirmer la suppression ?')) {
            document.getElementById('delete_client_id').value = clientId;
            document.getElementById('deleteForm').submit();
        }
    }
}


window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            closeModal(modal.id);
        }
    });
};


document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            closeModal(modal.id);
        });
    }
});


document.getElementById('addClientModal').addEventListener('click', function(event) {
    if (event.target === this) {
        document.getElementById('addClientModal').querySelector('form').reset();
    }
});
</script>

