<?php

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=microfinance_db', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8'
    ]);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}


if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];


$comptes = [];
$clients = [];
$stats = [];
$dernieres_transactions = [];
$error = null;
$success = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        $pdo->beginTransaction();

        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_compte':
                    if (!in_array($_SESSION['user']['role'], ['admin', 'employe'])) {
                        throw new Exception("Accès non autorisé");
                    }
                    $id_cl = (int)$_POST['id_cl'];
                    $type = $_POST['type'];
                    $solde = (float)($_POST['solde'] ?? 0);
                    $date_ouverture = $_POST['date_ouverture'] ?? date('Y-m-d');
                    if (!in_array($type, ['courant', 'epargne'])) {
                        throw new Exception("Type de compte invalide");
                    }
                    $num = 'ACC' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare("INSERT INTO compte (num, date_ouverture, frais_ouverture, solde, type, id_cl) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$num, $date_ouverture, 0.00, $solde, $type, $id_cl]);
                    $success = "Compte créé avec succès";
                    break;

                case 'update_compte':
                    if (!in_array($_SESSION['user']['role'], ['admin', 'employe'])) {
                        throw new Exception("Accès non autorisé");
                    }
                    $id_comp = (int)$_POST['id_comp'];
                    $type = $_POST['type'];
                    $solde = (float)$_POST['solde'];
                    if (!in_array($type, ['courant', 'epargne'])) {
                        throw new Exception("Type de compte invalide");
                    }
                    $stmt = $pdo->prepare("UPDATE compte SET type = ?, solde = ? WHERE id_comp = ?");
                    $stmt->execute([$type, $solde, $id_comp]);
                    $success = "Compte mis à jour avec succès";
                    break;

                case 'add_transaction':
                    if (!in_array($_SESSION['user']['role'], ['admin', 'employe'])) {
                        throw new Exception("Accès non autorisé");
                    }
                    $id_comp = (int)$_POST['id_comp'];
                    $type = $_POST['type'];
                    $montant = (float)$_POST['montant'];
                    $description = trim($_POST['description'] ?? '');
                    if (!in_array($type, ['depot', 'retrait'])) {
                        throw new Exception("Type de transaction invalide");
                    }
                    if ($montant <= 0) {
                        throw new Exception("Montant invalide");
                    }
                    
                    $stmt = $pdo->prepare("SELECT solde FROM compte WHERE id_comp = ?");
                    $stmt->execute([$id_comp]);
                    $compte = $stmt->fetch();
                    if (!$compte) {
                        throw new Exception("Compte introuvable");
                    }
                    $new_solde = $type === 'depot' ? $compte['solde'] + $montant : $compte['solde'] - $montant;
                    if ($new_solde < 0) {
                        throw new Exception("Solde insuffisant pour le retrait");
                    }
                    $stmt = $pdo->prepare("UPDATE compte SET solde = ? WHERE id_comp = ?");
                    $stmt->execute([$new_solde, $id_comp]);
                    
                    $stmt = $pdo->prepare("INSERT INTO transactions (id_comp, type, montant, date_transaction) VALUES (?, ?, ?, NOW())");
                    $stmt->execute([$id_comp, $type, $montant]);
                    $success = "Transaction effectuée avec succès";
                    break;

                case 'demande_compte':
                    if ($_SESSION['user']['role'] !== 'client') {
                        throw new Exception("Accès non autorisé");
                    }
                    $client_id = (int)$_SESSION['user']['id_cl'];
                    $type = $_POST['type'];
                    $solde_demande = (float)($_POST['solde_demande'] ?? 0);
                    $message = trim($_POST['message'] ?? '');
                    if (!in_array($type, ['courant', 'epargne'])) {
                        throw new Exception("Type de compte invalide");
                    }
                    
                    error_log("Demande de compte: client_id=$client_id, type=$type, solde=$solde_demande, message=$message");
                    $success = "Demande de compte envoyée avec succès";
                    break;
            }
            $pdo->commit();
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Erreur: " . htmlspecialchars($e->getMessage());
        error_log("Erreur action: " . $e->getMessage());
    }
}


if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    header("Location: index.php?error=" . urlencode("Accès non autorisé"));
    exit;
}
$role = $_SESSION['user']['role'];
$user = $_SESSION['user'];

if ($role === 'admin' || $role === 'employe') {
    $is_admin_view = true;
    $page_title = "Gestion des Comptes Bancaires";
    try {
        $stmt = $pdo->query("
            SELECT co.*, cl.nom, cl.prenom, cl.telephone, cl.email,
                   u.username as employe_attribue
            FROM compte co 
            JOIN client cl ON co.id_cl = cl.id_cl 
            LEFT JOIN user u ON cl.id_employe = u.id_user
            ORDER BY co.date_ouverture DESC
        ");
        $comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $clients = $pdo->query("SELECT id_cl, nom, prenom FROM client ORDER BY nom")->fetchAll();

        $stats = $pdo->query("
            SELECT 
                COUNT(*) as total_comptes,
                COUNT(DISTINCT id_cl) as clients_avec_compte,
                SUM(solde) as total_soldes,
                AVG(solde) as moyenne_solde,
                COUNT(CASE WHEN type = 'epargne' THEN 1 END) as comptes_epargne,
                COUNT(CASE WHEN type = 'courant' THEN 1 END) as comptes_courant
            FROM compte
        ")->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Erreur lors de la récupération des comptes: " . htmlspecialchars($e->getMessage());
        error_log("Erreur compte: " . $e->getMessage());
    }
} else {
    $is_admin_view = false;
    $page_title = "Mes Comptes Bancaires";
    $client_id = $user['id_cl'];
    try {
        $stmt = $pdo->prepare("
            SELECT co.*,
                   (SELECT COUNT(*) FROM transactions t WHERE t.id_comp = co.id_comp) as nb_transactions,
                   (SELECT SUM(montant) FROM transactions t WHERE t.id_comp = co.id_comp AND t.type = 'depot') as total_depots,
                   (SELECT SUM(montant) FROM transactions t WHERE t.id_comp = co.id_comp AND t.type = 'retrait') as total_retraits
            FROM compte co 
            WHERE co.id_cl = ? 
            ORDER BY co.date_ouverture DESC
        ");
        $stmt->execute([$client_id]);
        $comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $transactions = $pdo->prepare("
            SELECT t.*, co.num as num_compte
            FROM transactions t 
            JOIN compte co ON t.id_comp = co.id_comp 
            WHERE co.id_cl = ? 
            ORDER BY t.date_transaction DESC 
            LIMIT 10
        ");
        $transactions->execute([$client_id]);
        $dernieres_transactions = $transactions->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Erreur lors de la récupération des comptes: " . htmlspecialchars($e->getMessage());
        error_log("Erreur compte client: " . $e->getMessage());
    }
}
?>

<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2><?= htmlspecialchars($page_title) ?></h2>
        <?php if ($is_admin_view): ?>
            <button class="btn" onclick="openModal('addCompteModal')">
                <i class="fas fa-plus"></i> Nouveau Compte
            </button>
        <?php else: ?>
            <button class="btn">
                <i class="fas fa-info"></i> si tu n'as pas de compte veuille allez au guichet proche
            </button>
        <?php endif; ?>
    </div>

    
    <?php if (isset($error)): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($success)): ?>
        <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert error"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['success'])): ?>
        <div class="alert success"><?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>

    
    <?php if ($is_admin_view): ?>
        <div class="cards">
            <div class="card">
                <div class="card-title">Total Comptes</div>
                <div class="card-value"><?= htmlspecialchars($stats['total_comptes'] ?? 0) ?></div>
                <div style="font-size: 0.8em; margin-top: 5px;">
                    <?= htmlspecialchars($stats['clients_avec_compte'] ?? 0) ?> clients
                </div>
            </div>
            <div class="card">
                <div class="card-title">Solde Total</div>
                <div class="card-value"><?= number_format($stats['total_soldes'] ?? 0, 0, ',', ' ') ?> FBu</div>
                <div style="font-size: 0.8em; margin-top: 5px;">
                    Moyenne: <?= number_format($stats['moyenne_solde'] ?? 0, 0, ',', ' ') ?> FBu
                </div>
            </div>
            <div class="card">
                <div class="card-title">Comptes Courant</div>
                <div class="card-value"><?= htmlspecialchars($stats['comptes_courant'] ?? 0) ?></div>
                <div style="font-size: 0.8em; margin-top: 5px;">
                    <?= number_format(($stats['comptes_courant'] / max($stats['total_comptes'], 1)) * 100, 1) ?>%
                </div>
            </div>
            <div class="card">
                <div class="card-title">Comptes Épargne</div>
                <div class="card-value"><?= htmlspecialchars($stats['comptes_epargne'] ?? 0) ?></div>
                <div style="font-size: 0.8em; margin-top: 5px;">
                    <?= number_format(($stats['comptes_epargne'] / max($stats['total_comptes'], 1)) * 100, 1) ?>%
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if (!empty($comptes)): ?>
            <div class="cards">
                <?php 
                $total_solde = 0;
                $total_comptes = count($comptes);
                foreach ($comptes as $compte) {
                    $total_solde += $compte['solde'];
                }
                ?>
                <div class="card">
                    <div class="card-title">Solde Total</div>
                    <div class="card-value"><?= number_format($total_solde, 2, ',', ' ') ?> FBu</div>
                    <div style="font-size: 0.8em; margin-top: 5px;">Sur <?= $total_comptes ?> compte(s)</div>
                </div>
                <div class="card">
                    <div class="card-title">Comptes Actifs</div>
                    <div class="card-value"><?= $total_comptes ?></div>
                    <div style="font-size: 0.8em; margin-top: 5px;">
                        <?= count(array_filter($comptes, function($c) { return $c['solde'] > 0; })) ?> avec solde
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    
    <div class="table-responsive">
        <table class="table-simple">
            <thead>
                <tr>
                    <?php if ($is_admin_view): ?>
                        <th>N° Compte</th>
                        <th>Client</th>
                        <th>Employé</th>
                    <?php else: ?>
                        <th>N° Compte</th>
                    <?php endif; ?>
                    <th>Type</th>
                    <th>Solde</th>
                    <th>Date Ouverture</th>
                    <th>Statut</th>
                    <?php if ($is_admin_view): ?>
                        <th>Transactions</th>
                    <?php else: ?>
                        <th>Dernière Opération</th>
                    <?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($comptes)): ?>
                    <tr>
                        <td colspan="<?= $is_admin_view ? 8 : 6 ?>" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-piggy-bank" style="font-size: 48px; margin-bottom: 20px;"></i>
                            <p><?= $is_admin_view ? 'Aucun compte trouvé.' : 'Aucun compte trouvé pour votre profil.' ?></p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($comptes as $compte): ?>
                        <tr>
                            <?php if ($is_admin_view): ?>
                                <td>
                                    <strong><?= htmlspecialchars($compte['num']) ?></strong>
                                    <?php if ($compte['solde'] < 0): ?>
                                        <span style="color: #dc3545; margin-left: 5px;" title="Compte à découvert">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><strong><?= htmlspecialchars(($compte['prenom'] ?? '') . ' ' . $compte['nom']) ?></strong></div>
                                    <div style="font-size: 0.9em; color: #666;"><?= htmlspecialchars($compte['email'] ?? '') ?></div>
                                </td>
                                <td>
                                    <?php if ($compte['employe_attribue']): ?>
                                        <span class="etat actif"><?= htmlspecialchars($compte['employe_attribue']) ?></span>
                                    <?php else: ?>
                                        <span class="etat inactif">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                            <?php else: ?>
                                <td>
                                    <strong><?= htmlspecialchars($compte['num']) ?></strong>
                                    <?php if ($compte['solde'] < 0): ?>
                                        <span style="color: #dc3545; margin-left: 5px;" title="Compte à découvert">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="etat <?= $compte['type'] === 'epargne' ? 'actif' : 'Payé' ?>">
                                    <?= htmlspecialchars(ucfirst($compte['type'])) ?>
                                </span>
                            </td>
                            <td>
                                <strong style="color: <?= $compte['solde'] >= 0 ? '#28a745' : '#dc3545' ?>;">
                                    <?= number_format($compte['solde'], 2, ',', ' ') ?> FBu
                                </strong>
                            </td>
                            <td><?= date('d/m/Y', strtotime($compte['date_ouverture'])) ?></td>
                            <td>
                                <span class="etat <?= $compte['solde'] >= 0 ? 'actif' : 'inactif' ?>">
                                    <?= $compte['solde'] >= 0 ? 'Actif' : 'À découvert' ?>
                                </span>
                            </td>
                            <?php if ($is_admin_view): ?>
                                <td>
                                    <button class="btn small" onclick="viewCompteTransactions(<?= $compte['id_comp'] ?>)">
                                        <i class="fas fa-list"></i> Voir
                                    </button>
                                </td>
                            <?php else: ?>
                                <td>
                                    <?php if ($compte['nb_transactions'] > 0): ?>
                                        <?= number_format($compte['nb_transactions']) ?> opérations
                                    <?php else: ?>
                                        <span style="color: #999;">Aucune</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <?php if ($is_admin_view): ?>
                                        <button class="btn small" onclick="openEditCompteModal(<?= $compte['id_comp'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn small" style="background: #17a2b8;" onclick="viewCompteDetails(<?= $compte['id_comp'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn small" style="background: #28a745;" onclick="openTransactionModal(<?= $compte['id_comp'] ?>)">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn small" onclick="viewCompteDetails(<?= $compte['id_comp'] ?>)">
                                            <i class="fas fa-eye"></i> Détails
                                        </button>
                                        <button class="btn small" style="background: #28a745;" onclick="openVirementModal(<?= $compte['id_comp'] ?>)">
                                            <i class="fas fa-money-bill-wave"></i> Virement
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    
    <?php if (!$is_admin_view && !empty($dernieres_transactions)): ?>
        <div class="panel">
            <h3>Dernières Transactions</h3>
            <table class="table-simple">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Compte</th>
                        <th>Type</th>
                        <th>Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dernieres_transactions as $transaction): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($transaction['date_transaction'])) ?></td>
                            <td><?= htmlspecialchars($transaction['num_compte']) ?></td>
                            <td>
                                <span class="etat <?= $transaction['type'] === 'depot' ? 'actif' : 'Retard' ?>">
                                    <?= htmlspecialchars(ucfirst($transaction['type'])) ?>
                                </span>
                            </td>
                            <td style="color: <?= $transaction['type'] === 'depot' ? '#28a745' : '#dc3545' ?>;">
                                <?= number_format($transaction['montant'], 2, ',', ' ') ?> FBu
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>


<?php if ($is_admin_view): ?>
<div id="addCompteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addCompteModal')">&times;</span>
        <h2>Ouvrir un Nouveau Compte</h2>
        <form id="addCompteForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="add_compte">
            <div class="form-row">
                <label for="client_id_compte">Client *</label>
                <select id="client_id_compte" name="id_cl" required>
                    <option value="">Sélectionner un client</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?= $client['id_cl'] ?>">
                            <?= htmlspecialchars(($client['prenom'] ?? '') . ' ' . $client['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="type_compte">Type de Compte *</label>
                <select id="type_compte" name="type" required>
                    <option value="courant">Compte Courant</option>
                    <option value="epargne">Compte Épargne</option>
                </select>
            </div>
            <div class="form-row">
                <label for="solde_initial">Solde Initial (Fbu)</label>
                <input type="number" id="solde_initial" name="solde" step="0.01" min="0" value="0">
            </div>
            <div class="form-row">
                <label for="date_ouverture">Date d'Ouverture</label>
                <input type="date" id="date_ouverture" name="date_ouverture" value="<?= date('Y-m-d') ?>">
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('addCompteModal')">Annuler</button>
                <button type="submit" class="btn">Créer le Compte</button>
            </div>
        </form>
    </div>
</div>

<div id="editCompteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('editCompteModal')">&times;</span>
        <h2>Modifier le Compte</h2>
        <form id="editCompteForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="update_compte">
            <input type="hidden" id="edit_id_comp" name="id_comp">
            <div class="form-row">
                <label for="edit_type">Type de Compte *</label>
                <select id="edit_type" name="type" required>
                    <option value="courant">Compte Courant</option>
                    <option value="epargne">Compte Épargne</option>
                </select>
            </div>
            <div class="form-row">
                <label for="edit_solde">Solde (FBu)</label>
                <input type="number" id="edit_solde" name="solde" step="0.01" required>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('editCompteModal')">Annuler</button>
                <button type="submit" class="btn">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
    
<div id="demandeCompteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('demandeCompteModal')">&times;</span>
        <h2>Demander un Nouveau Compte</h2>
        <form id="demandeCompteForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="demande_compte">
            <div class="form-row">
                <label for="type_demande">Type de Compte souhaité *</label>
                <select id="type_demande" name="type" required>
                    <option value="">Sélectionner un type</option>
                    <option value="courant">Compte Courant</option>
                    <option value="epargne">Compte Épargne</option>
                </select>
            </div>
            <div class="form-row">
                <label for="solde_initial_demande">Dépôt initial souhaité (FBu)</label>
                <input type="number" id="solde_initial_demande" name="solde_demande" step="0.01" min="0" value="0">
            </div>
            <div class="form-row">
                <label for="message_demande">Message (optionnel)</label>
                <textarea id="message_demande" name="message" rows="3" placeholder="Précisez vos besoins..."></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('demandeCompteModal')">Annuler</button>
                <button type="submit" class="btn">Envoyer la Demande</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin_view): ?>
<div id="transactionModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('transactionModal')">&times;</span>
        <h2>Effectuer une Transaction</h2>
        <form id="transactionForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="add_transaction">
            <input type="hidden" id="transaction_compte_id" name="id_comp">
            <div class="form-row">
                <label for="type_transaction">Type *</label>
                <select id="type_transaction" name="type" required>
                    <option value="depot">Dépôt</option>
                    <option value="retrait">Retrait</option>
                </select>
            </div>
            <div class="form-row">
                <label for="montant_transaction">Montant (FBu) *</label>
                <input type="number" id="montant_transaction" name="montant" step="0.01" min="0.01" required>
            </div>
            <div class="form-row">
                <label for="description_transaction">Description</label>
                <input type="text" id="description_transaction" name="description" placeholder="Libellé de l'opération...">
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('transactionModal')">Annuler</button>
                <button type="submit" class="btn">Exécuter</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>


<div id="compteDetailsModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 800px;">
        <span class="close" onclick="closeModal('compteDetailsModal')">&times;</span>
        <div id="compteDetailsContent"></div>
    </div>
</div>

<script>
const comptesData = <?php echo json_encode($comptes); ?>;
const transactionsData = <?php echo json_encode($dernieres_transactions); ?>;

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

function viewCompteTransactions(compteId) {
    const compte = comptesData.find(c => c.id_comp == compteId);
    if (!compte) {
        alert('Compte introuvable');
        return;
    }
    const compteTransactions = transactionsData.filter(t => t.id_comp == compteId);
    let html = `
        <h2>Transactions du compte ${compte.num}</h2>
        <table class="table-simple">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
    `;
    if (compteTransactions.length === 0) {
        html += '<tr><td colspan="3">Aucune transaction trouvée</td></tr>';
    } else {
        compteTransactions.forEach(t => {
            html += `
                <tr>
                    <td>${new Date(t.date_transaction).toLocaleString('fr-FR')}</td>
                    <td><span class="etat ${t.type === 'depot' ? 'actif' : 'Retard'}">${t.type.charAt(0).toUpperCase() + t.type.slice(1)}</span></td>
                    <td style="color: ${t.type === 'depot' ? '#28a745' : '#dc3545'};">${Number(t.montant).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} FBu</td>
                </tr>
            `;
        });
    }
    html += '</tbody></table>';
    document.getElementById('compteDetailsContent').innerHTML = html;
    openModal('compteDetailsModal');
}

function viewCompteDetails(compteId) {
    const compte = comptesData.find(c => c.id_comp == compteId);
    if (!compte) {
        alert('Compte introuvable');
        return;
    }
    let html = `
        <h2>Détails du compte ${compte.num}</h2>
        <p><strong>Type:</strong> ${compte.type.charAt(0).toUpperCase() + compte.type.slice(1)}</p>
        <p><strong>Solde:</strong> <span style="color: ${compte.solde >= 0 ? '#28a745' : '#dc3545'};">${Number(compte.solde).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} FBu</span></p>
        <p><strong>Date d'ouverture:</strong> ${new Date(compte.date_ouverture).toLocaleDateString('fr-FR')}</p>
        <p><strong>Statut:</strong> ${compte.solde >= 0 ? 'Actif' : 'À découvert'}</p>
    `;
    if (<?php echo $is_admin_view ? 'true' : 'false'; ?>) {
        html += `
            <p><strong>Client:</strong> ${compte.prenom ? compte.prenom + ' ' : ''}${compte.nom}</p>
            <p><strong>Email:</strong> ${compte.email || 'Non défini'}</p>
            <p><strong>Employé attribué:</strong> ${compte.employe_attribue || 'Non assigné'}</p>
        `;
    }
    document.getElementById('compteDetailsContent').innerHTML = html;
    openModal('compteDetailsModal');
}

function openEditCompteModal(compteId) {
    const compte = comptesData.find(c => c.id_comp == compteId);
    if (!compte) {
        alert('Compte introuvable');
        return;
    }
    document.getElementById('edit_id_comp').value = compte.id_comp;
    document.getElementById('edit_type').value = compte.type;
    document.getElementById('edit_solde').value = compte.solde;
    openModal('editCompteModal');
}

function openTransactionModal(compteId) {
    document.getElementById('transaction_compte_id').value = compteId;
    document.getElementById('montant_transaction').value = '';
    document.getElementById('description_transaction').value = '';
    openModal('transactionModal');
}

function openVirementModal(compteId) {
    alert('veuille allez au guichet proche pour faire cette virement');
}

window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
};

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