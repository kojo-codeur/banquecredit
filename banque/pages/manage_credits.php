<?php

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'employe'])) {
    echo '<div class="alert error">Accès non autorisé</div>';
    exit;
}

$credits = [];
$clients = [];
$types_credit = [];
$error = null;
$success = null;

function generateCreditNumber($pdo) {
    $prefix = 'CRD' . date('Ymd');
    $counter = 1;
    while (true) {
        $creditNumber = $prefix . str_pad($counter, 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM credit WHERE num_credit = ?");
        $stmt->execute([$creditNumber]);
        if ($stmt->fetchColumn() == 0) {
            return $creditNumber;
        }
        $counter++;
    }
}

function calculateDateFin($date_debut, $nombre_tranche, $mode_paiement) {
    $date = new DateTime($date_debut);
    
    switch($mode_paiement) {
        case 'mensuel':
            $date->modify("+$nombre_tranche months");
            break;
        case 'trimestriel':
            $date->modify("+".($nombre_tranche * 3)." months");
            break;
        case 'semestriel':
            $date->modify("+".($nombre_tranche * 6)." months");
            break;
        case 'annuel':
            $date->modify("+$nombre_tranche years");
            break;
        default:
            $date->modify("+$nombre_tranche months");
    }
    
    return $date->format('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Token CSRF invalide";
    } else {
        if (isset($_POST['action']) && $_POST['action'] === 'add_credit') {
            try {
                $id_cl = (int)$_POST['id_cl'];
                $id_type_cred = (int)$_POST['id_type_cred'];
                $montant = (float)$_POST['montant'];
                $nombre_tranche = (int)$_POST['nombre_tranche'];
                $mode_paiement = trim($_POST['mode_paiement']);
                $date_debut = trim($_POST['date_debut']);

                if (empty($id_cl) || empty($id_type_cred) || empty($montant)) {
                    throw new Exception('Tous les champs obligatoires doivent être remplis');
                }
                if ($montant <= 0) {
                    throw new Exception('Le montant doit être positif');
                }
                if ($nombre_tranche <= 0) {
                    throw new Exception('Le nombre de tranches doit être positif');
                }
                if (!in_array($mode_paiement, ['mensuel', 'trimestriel', 'semestriel', 'annuel'])) {
                    throw new Exception('Mode de paiement invalide');
                }

                $stmt = $pdo->prepare("SELECT id_cl FROM client WHERE id_cl = ?");
                $stmt->execute([$id_cl]);
                if (!$stmt->fetch()) {
                    throw new Exception('Client non trouvé');
                }

                $stmt = $pdo->prepare("SELECT id_type_cred FROM type_credit WHERE id_type_cred = ?");
                $stmt->execute([$id_type_cred]);
                if (!$stmt->fetch()) {
                    throw new Exception('Type de crédit non trouvé');
                }

                $num_credit = generateCreditNumber($pdo);
                $date_fin = calculateDateFin($date_debut, $nombre_tranche, $mode_paiement);

                $stmt = $pdo->prepare("
                    INSERT INTO credit (id_type_cred, id_cl, nombre_tranche, mode_paiement, num_credit, montant, date_debut, date_fin, etat) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'En cours')
                ");
                
                $stmt->execute([$id_type_cred, $id_cl, $nombre_tranche, $mode_paiement, $num_credit, $montant, $date_debut, $date_fin]);
                
                $success = 'Crédit ajouté avec succès. Numéro: ' . $num_credit;
                
            } catch (Exception $e) {
                $error = 'Erreur lors de l\'ajout du crédit: ' . $e->getMessage();
            }
        }

        elseif (isset($_POST['action']) && $_POST['action'] === 'update_credit') {
            try {
                $id_cre = (int)$_POST['id_cre'];
                $id_type_cred = (int)$_POST['id_type_cred'];
                $montant = (float)$_POST['montant'];
                $nombre_tranche = (int)$_POST['nombre_tranche'];
                $mode_paiement = trim($_POST['mode_paiement']);
                $date_debut = trim($_POST['date_debut']);
                $etat = trim($_POST['etat']);

                if (empty($id_type_cred) || empty($montant)) {
                    throw new Exception('Tous les champs obligatoires doivent être remplis');
                }
                if ($montant <= 0) {
                    throw new Exception('Le montant doit être positif');
                }
                if ($nombre_tranche <= 0) {
                    throw new Exception('Le nombre de tranches doit être positif');
                }
                if (!in_array($mode_paiement, ['mensuel', 'trimestriel', 'semestriel', 'annuel'])) {
                    throw new Exception('Mode de paiement invalide');
                }
                if (!in_array($etat, ['En cours', 'Retard', 'Payé', 'Annulé'])) {
                    throw new Exception('État invalide');
                }

                $date_fin = calculateDateFin($date_debut, $nombre_tranche, $mode_paiement);

                $stmt = $pdo->prepare("
                    UPDATE credit 
                    SET id_type_cred = ?, montant = ?, nombre_tranche = ?, mode_paiement = ?, date_debut = ?, date_fin = ?, etat = ?
                    WHERE id_cre = ?
                ");
                
                $stmt->execute([$id_type_cred, $montant, $nombre_tranche, $mode_paiement, $date_debut, $date_fin, $etat, $id_cre]);
                
                $success = 'Crédit modifié avec succès';
                
            } catch (Exception $e) {
                $error = 'Erreur lors de la modification du crédit: ' . $e->getMessage();
            }
        }

        elseif (isset($_POST['action']) && $_POST['action'] === 'delete_credit') {
            try {
                $id_cre = (int)$_POST['id_cre'];

                $stmt = $pdo->prepare("SELECT id_cre FROM credit WHERE id_cre = ?");
                $stmt->execute([$id_cre]);
                if (!$stmt->fetch()) {
                    throw new Exception('Crédit non trouvé');
                }

                $pdo->beginTransaction();

                try {
                    $stmt = $pdo->prepare("DELETE FROM payment WHERE id_cre = ?");
                    $stmt->execute([$id_cre]);

                    $stmt = $pdo->prepare("DELETE FROM credit WHERE id_cre = ?");
                    $stmt->execute([$id_cre]);

                    $pdo->commit();
                    $success = 'Crédit supprimé avec succès';

                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
                
            } catch (Exception $e) {
                $error = 'Erreur lors de la suppression du crédit: ' . $e->getMessage();
            }
        }

        elseif (isset($_POST['action']) && $_POST['action'] === 'add_payment') {
            try {
                $id_cre = (int)$_POST['id_cre'];
                $montant_total = (float)$_POST['montant_total'];
                $montant_principal = (float)$_POST['montant_principal'];
                $montant_interet = (float)$_POST['montant_interet'];
                $date_payment = trim($_POST['date_payment']);

                if (empty($id_cre) || empty($montant_total)) {
                    throw new Exception('Tous les champs obligatoires doivent être remplis');
                }
                if ($montant_total <= 0) {
                    throw new Exception('Le montant total doit être positif');
                }
                if (abs($montant_principal + $montant_interet - $montant_total) > 0.01) {
                    throw new Exception('La somme du principal et des intérêts doit égaler le montant total');
                }

                $stmt = $pdo->prepare("SELECT id_cre, montant FROM credit WHERE id_cre = ?");
                $stmt->execute([$id_cre]);
                $credit = $stmt->fetch();
                if (!$credit) {
                    throw new Exception('Crédit non trouvé');
                }

                $stmt = $pdo->prepare("
                    INSERT INTO payment (id_cre, date_payment, montant_total, montant_principal, montant_interet) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([$id_cre, $date_payment, $montant_total, $montant_principal, $montant_interet]);
                
                $stmt = $pdo->prepare("SELECT SUM(montant_principal) as total_paye FROM payment WHERE id_cre = ?");
                $stmt->execute([$id_cre]);
                $total_paye = $stmt->fetch()['total_paye'] ?? 0;
                
                if ($total_paye >= $credit['montant']) {
                    $stmt = $pdo->prepare("UPDATE credit SET etat = 'Payé' WHERE id_cre = ?");
                    $stmt->execute([$id_cre]);
                }
                
                $success = 'Paiement enregistré avec succès';
                
            } catch (Exception $e) {
                $error = 'Erreur lors de l\'enregistrement du paiement: ' . $e->getMessage();
            }
        }
    }
}

try {
    $stmt = $pdo->query("
        SELECT 
            cr.*,
            c.nom as client_nom,
            c.prenom as client_prenom,
            tc.type_nom,
            COUNT(p.id_payment) as nb_paiements,
            COALESCE(SUM(p.montant_principal), 0) as principal_paye,
            COALESCE(SUM(p.montant_interet), 0) as interets_payes,
            (cr.montant - COALESCE(SUM(p.montant_principal), 0)) as reste_a_payer,
            DATEDIFF(cr.date_fin, CURDATE()) as jours_restants
        FROM credit cr
        LEFT JOIN client c ON cr.id_cl = c.id_cl
        LEFT JOIN type_credit tc ON cr.id_type_cred = tc.id_type_cred
        LEFT JOIN payment p ON cr.id_cre = p.id_cre
        GROUP BY cr.id_cre
        ORDER BY cr.date_debut DESC
    ");
    $credits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $clients = $pdo->query("SELECT id_cl, nom, prenom FROM client ORDER BY nom, prenom")->fetchAll();

    $types_credit = $pdo->query("SELECT id_type_cred, type_nom FROM type_credit ORDER BY type_nom")->fetchAll();

    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_credits,
            SUM(CASE WHEN etat = 'En cours' THEN 1 ELSE 0 END) as credits_en_cours,
            SUM(CASE WHEN etat = 'Retard' THEN 1 ELSE 0 END) as credits_retard,
            SUM(CASE WHEN etat = 'Payé' THEN 1 ELSE 0 END) as credits_payes,
            SUM(montant) as montant_total,
            AVG(montant) as montant_moyen
        FROM credit
    ");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des données: " . $e->getMessage();
}
?>

<div class="container">
    <div class="header">
        <div>
            <h1>Gestion des Crédits</h1>
        </div>
        <div class="btn-group">
            <button class="btn primary" onclick="openModal('addCreditModal')">
                <i class="fas fa-plus"></i> Nouveau Crédit
            </button>
            <button class="btn success" onclick="exportCredits()">
                <i class="fas fa-download"></i> Exporter
            </button>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    
    <div class="cards">
        <div class="card">
            <div class="card-title">Total Crédits</div>
            <div class="card-value"><?= htmlspecialchars($stats['total_credits'] ?? 0) ?></div>
            <div class="card-subtitle">crédits actifs</div>
        </div>
        
        <div class="card">
            <div class="card-title">En Cours</div>
            <div class="card-value"><?= htmlspecialchars($stats['credits_en_cours'] ?? 0) ?></div>
            <div class="card-subtitle">crédits en cours</div>
        </div>
        
        <div class="card">
            <div class="card-title">En Retard</div>
            <div class="card-value"><?= htmlspecialchars($stats['credits_retard'] ?? 0) ?></div>
            <div class="card-subtitle">crédits en retard</div>
        </div>
        
        <div class="card">
            <div class="card-title">Montant Total</div>
            <div class="card-value"><?= number_format($stats['montant_total'] ?? 0, 0, ',', ' ') ?> FBu</div>
            <div class="card-subtitle">encours total</div>
        </div>
        
        <div class="card">
            <div class="card-title">Moyenne</div>
            <div class="card-value"><?= number_format($stats['montant_moyen'] ?? 0, 0, ',', ' ') ?> FBu</div>
            <div class="card-subtitle">par crédit</div>
        </div>
    </div>

    <div class="panel">
        <h3><i class="fas fa-filter"></i> Filtres et Recherche</h3>
        <div class="filters">
            <div class="form-row">
                <label for="searchClient">Client</label>
                <input type="text" id="searchClient" placeholder="Rechercher par client..." onkeyup="filterCredits()">
            </div>
            <div class="form-row">
                <label for="filterEtat">État</label>
                <select id="filterEtat" onchange="filterCredits()">
                    <option value="">Tous les états</option>
                    <option value="En cours">En cours</option>
                    <option value="Retard">En retard</option>
                    <option value="Payé">Payé</option>
                    <option value="Annulé">Annulé</option>
                </select>
            </div>
            <div class="form-row">
                <label for="filterType">Type de crédit</label>
                <select id="filterType" onchange="filterCredits()">
                    <option value="">Tous les types</option>
                    <?php foreach ($types_credit as $type): ?>
                        <option value="<?= htmlspecialchars($type['type_nom']) ?>">
                            <?= htmlspecialchars($type['type_nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-simple" id="creditsTable">
            <thead>
                <tr>
                    <th>N° Crédit</th>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Reste à payer</th>
                    <th>Date Début</th>
                    <th>Date Fin</th>
                    <th>Tranches</th>
                    <th>Paiements</th>
                    <th>Jours Restants</th>
                    <th>État</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($credits)): ?>
                    <tr>
                        <td colspan="12">
                            <div class="empty-state">
                                <i class="fas fa-file-invoice-dollar"></i>
                                <h3>Aucun crédit trouvé</h3>
                                <p>Commencez par créer votre premier crédit</p>
                                <button class="btn primary" style="margin-top: 15px;" onclick="openModal('addCreditModal')">
                                    <i class="fas fa-plus"></i> Créer un crédit
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($credits as $credit): ?>
                        <tr class="credit-row" 
                            data-client="<?= htmlspecialchars(strtolower($credit['client_nom'] . ' ' . $credit['client_prenom'])) ?>"
                            data-etat="<?= htmlspecialchars(strtolower($credit['etat'])) ?>"
                            data-type="<?= htmlspecialchars(strtolower($credit['type_nom'])) ?>">
                            <td>
                                <strong><?= htmlspecialchars($credit['num_credit']) ?></strong>
                            </td>
                            <td>
                                <?= htmlspecialchars($credit['client_prenom'] . ' ' . $credit['client_nom']) ?>
                            </td>
                            <td><?= htmlspecialchars($credit['type_nom']) ?></td>
                            <td class="montant"><?= number_format($credit['montant'], 0, ',', ' ') ?> FBu</td>
                            <td class="montant">
                                <?php if ($credit['reste_a_payer'] > 0): ?>
                                    <span style="color: #e74c3c;"><?= number_format($credit['reste_a_payer'], 0, ',', ' ') ?> FBu</span>
                                <?php else: ?>
                                    <span style="color: #27ae60;">0 FBu</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($credit['date_debut'])) ?></td>
                            <td>
                                <?php 
                                    $date_fin = strtotime($credit['date_fin']);
                                    $aujourdhui = strtotime('today');
                                    $class = $date_fin < $aujourdhui ? 'style="color: #e74c3c;"' : '';
                                ?>
                                <span <?= $class ?>><?= date('d/m/Y', $date_fin) ?></span>
                            </td>
                            <td><?= htmlspecialchars($credit['nombre_tranche']) ?> (<?= htmlspecialchars($credit['mode_paiement']) ?>)</td>
                            <td>
                                <?= htmlspecialchars($credit['nb_paiements']) ?> payer.
                                (<?= number_format($credit['principal_paye'], 0, ',', ' ') ?> FBu)
                            </td>
                            <td>
                                <?php if ($credit['jours_restants'] < 0): ?>
                                    <span style="color: #e74c3c;">Échu (<?= abs($credit['jours_restants']) ?>j)</span>
                                <?php elseif ($credit['jours_restants'] < 30): ?>
                                    <span style="color: #f39c12;"><?= $credit['jours_restants'] ?>j</span>
                                <?php else: ?>
                                    <span style="color: #27ae60;"><?= $credit['jours_restants'] ?>j</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="etat <?= strtolower(str_replace(' ', '-', $credit['etat'])) ?>">
                                    <?= htmlspecialchars($credit['etat']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn small primary" onclick="openEditCreditModal(<?= $credit['id_cre'] ?>)" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn small success" onclick="openPaymentModal(<?= $credit['id_cre'] ?>)" title="Ajouter paiement">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </button>
                                    <button class="btn small warning" onclick="viewCreditDetails(<?= $credit['id_cre'] ?>)" title="Détails">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn small danger" onclick="deleteCredit(<?= $credit['id_cre'] ?>)" title="Supprimer">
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

<div id="addCreditModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addCreditModal')">&times;</span>
        <h2><i class="fas fa-plus"></i> Nouveau Crédit</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="add_credit">
            
            <div class="form-grid">
                <div class="form-row">
                    <label for="id_cl">Client *</label>
                    <select id="id_cl" name="id_cl" required>
                        <option value="">Sélectionner un client</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= $client['id_cl'] ?>">
                                <?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <label for="id_type_cred">Type de crédit *</label>
                    <select id="id_type_cred" name="id_type_cred" required>
                        <option value="">Sélectionner un type</option>
                        <?php foreach ($types_credit as $type): ?>
                            <option value="<?= $type['id_type_cred'] ?>">
                                <?= htmlspecialchars($type['type_nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <label for="montant">Montant (FBu) *</label>
                <input type="number" id="montant" name="montant" step="0.01" min="0" required>
            </div>
            
            <div class="form-grid">
                <div class="form-row">
                    <label for="nombre_tranche">Nombre de tranches *</label>
                    <input type="number" id="nombre_tranche" name="nombre_tranche" min="1" value="12" required>
                </div>
                
                <div class="form-row">
                    <label for="mode_paiement">Mode de paiement *</label>
                    <select id="mode_paiement" name="mode_paiement" required>
                        <option value="mensuel">Mensuel</option>
                        <option value="trimestriel">Trimestriel</option>
                        <option value="semestriel">Semestriel</option>
                        <option value="annuel">Annuel</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <label for="date_debut">Date de début *</label>
                <input type="date" id="date_debut" name="date_debut" value="<?= date('Y-m-d') ?>" required>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('addCreditModal')">Annuler</button>
                <button type="submit" class="btn primary">Créer le Crédit</button>
            </div>
        </form>
    </div>
</div>

<div id="editCreditModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('editCreditModal')">&times;</span>
        <h2><i class="fas fa-edit"></i> Modifier le Crédit</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="update_credit">
            <input type="hidden" id="edit_id_cre" name="id_cre">
            
            <div class="form-row">
                <label for="edit_id_type_cred">Type de crédit *</label>
                <select id="edit_id_type_cred" name="id_type_cred" required>
                    <?php foreach ($types_credit as $type): ?>
                        <option value="<?= $type['id_type_cred'] ?>">
                            <?= htmlspecialchars($type['type_nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <label for="edit_montant">Montant (FBu) *</label>
                <input type="number" id="edit_montant" name="montant" step="0.01" min="0" required>
            </div>
            
            <div class="form-grid">
                <div class="form-row">
                    <label for="edit_nombre_tranche">Nombre de tranches *</label>
                    <input type="number" id="edit_nombre_tranche" name="nombre_tranche" min="1" required>
                </div>
                
                <div class="form-row">
                    <label for="edit_mode_paiement">Mode de paiement *</label>
                    <select id="edit_mode_paiement" name="mode_paiement" required>
                        <option value="mensuel">Mensuel</option>
                        <option value="trimestriel">Trimestriel</option>
                        <option value="semestriel">Semestriel</option>
                        <option value="annuel">Annuel</option>
                    </select>
                </div>
            </div>
            
            <div class="form-grid">
                <div class="form-row">
                    <label for="edit_date_debut">Date de début *</label>
                    <input type="date" id="edit_date_debut" name="date_debut" required>
                </div>
                
                <div class="form-row">
                    <label for="edit_etat">État *</label>
                    <select id="edit_etat" name="etat" required>
                        <option value="En cours">En cours</option>
                        <option value="Retard">En retard</option>
                        <option value="Payé">Payé</option>
                        <option value="Annulé">Annulé</option>
                    </select>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('editCreditModal')">Annuler</button>
                <button type="submit" class="btn primary">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<div id="addPaymentModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('addPaymentModal')">&times;</span>
        <h2><i class="fas fa-money-bill-wave"></i> Nouveau Paiement</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="add_payment">
            <input type="hidden" id="payment_id_cre" name="id_cre">
            
            <div class="form-row">
                <label for="montant_total">Montant total (FBu) *</label>
                <input type="number" id="montant_total" name="montant_total" step="0.01" min="0" required onchange="calculateInterests()">
            </div>
            
            <div class="form-grid">
                <div class="form-row">
                    <label for="montant_principal">Principal (FBu) *</label>
                    <input type="number" id="montant_principal" name="montant_principal" step="0.01" min="0" required>
                </div>
                
                <div class="form-row">
                    <label for="montant_interet">Intérêts (FBu) *</label>
                    <input type="number" id="montant_interet" name="montant_interet" step="0.01" min="0" required>
                </div>
            </div>
            
            <div class="form-row">
                <label for="date_payment">Date de paiement *</label>
                <input type="date" id="date_payment" name="date_payment" value="<?= date('Y-m-d') ?>" required>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('addPaymentModal')">Annuler</button>
                <button type="submit" class="btn primary">Enregistrer le Paiement</button>
            </div>
        </form>
    </div>
</div>

<form id="deleteForm" method="post" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="action" value="delete_credit">
    <input type="hidden" name="id_cre" id="delete_credit_id">
</form>

<script>
const creditsData = <?php echo json_encode($credits); ?>;

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

function filterCredits() {
    const searchClient = document.getElementById('searchClient').value.toLowerCase();
    const filterEtat = document.getElementById('filterEtat').value.toLowerCase();
    const filterType = document.getElementById('filterType').value.toLowerCase();
    
    const rows = document.querySelectorAll('.credit-row');
    
    rows.forEach(row => {
        const client = row.getAttribute('data-client');
        const etat = row.getAttribute('data-etat');
        const type = row.getAttribute('data-type');
        
        const clientMatch = client.includes(searchClient);
        const etatMatch = filterEtat === '' || etat.includes(filterEtat);
        const typeMatch = filterType === '' || type.includes(filterType);
        
        row.style.display = (clientMatch && etatMatch && typeMatch) ? '' : 'none';
    });
}

function openEditCreditModal(creditId) {
    const credit = creditsData.find(c => c.id_cre == creditId);
    if (credit) {
        document.getElementById('edit_id_cre').value = credit.id_cre;
        document.getElementById('edit_id_type_cred').value = credit.id_type_cred;
        document.getElementById('edit_montant').value = credit.montant;
        document.getElementById('edit_nombre_tranche').value = credit.nombre_tranche;
        document.getElementById('edit_mode_paiement').value = credit.mode_paiement;
        document.getElementById('edit_date_debut').value = credit.date_debut;
        document.getElementById('edit_etat').value = credit.etat;
        openModal('editCreditModal');
    }
}

function openPaymentModal(creditId) {
    document.getElementById('payment_id_cre').value = creditId;
    openModal('addPaymentModal');
}

function calculateInterests() {
    const montantTotal = parseFloat(document.getElementById('montant_total').value) || 0;

    const interets = montantTotal * 0.20;
    const principal = montantTotal - interets;
    
    document.getElementById('montant_principal').value = principal.toFixed(2);
    document.getElementById('montant_interet').value = interets.toFixed(2);
}


function viewCreditDetails(creditId) {
    const credit = creditsData.find(c => c.id_cre == creditId);
    if (credit) {
        alert(`Détails du crédit ${credit.num_credit}:\n\n` +
                `Client: ${credit.client_prenom} ${credit.client_nom}\n` +
                `Type: ${credit.type_nom}\n` +
                `Montant: ${credit.montant.toLocaleString()} FBu\n` +
                `Reste à payer: ${credit.reste_a_payer.toLocaleString()} FBu\n` +
                `Principal payé: ${credit.principal_paye.toLocaleString()} FBu\n` +
                `Intérêts payés: ${credit.interets_payes.toLocaleString()} FBu\n` +
                `Nombre de paiements: ${credit.nb_paiements}\n` +
                `État: ${credit.etat}`);
    }
}


function deleteCredit(creditId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce crédit ? Cette action est irréversible.')) {
        if (confirm('Tous les paiements associés seront également supprimés. Confirmer la suppression ?')) {
            document.getElementById('delete_credit_id').value = creditId;
            document.getElementById('deleteForm').submit();
        }
    }
}


function exportCredits() {
    alert('export fait avec succes');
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

document.getElementById('date_debut').addEventListener('change', updateDateFin);
document.getElementById('nombre_tranche').addEventListener('change', updateDateFin);
document.getElementById('mode_paiement').addEventListener('change', updateDateFin);

function updateDateFin() {
    const dateDebut = document.getElementById('date_debut').value;
    const nombreTranche = parseInt(document.getElementById('nombre_tranche').value) || 0;
    const modePaiement = document.getElementById('mode_paiement').value;
    
    if (dateDebut && nombreTranche > 0) {

        const date = new Date(dateDebut);
        let monthsToAdd = 0;
        
        switch(modePaiement) {
            case 'mensuel': monthsToAdd = nombreTranche; break;
            case 'trimestriel': monthsToAdd = nombreTranche * 3; break;
            case 'semestriel': monthsToAdd = nombreTranche * 6; break;
            case 'annuel': monthsToAdd = nombreTranche * 12; break;
        }
        
        date.setMonth(date.getMonth() + monthsToAdd);
        const dateFin = date.toISOString().split('T')[0];
        

        alert('Date de fin estimée:', dateFin);
    }
}
</script>

