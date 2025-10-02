<?php
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$credits = [];
$clients = [];
$error = null;
$success = null;
$role = $_SESSION['user']['role'] ?? null;

if ($role !== 'admin' && $role !== 'employe') {
    header('Location: ?page=mes_credits&error=' . urlencode("Accès non autorisé"));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        $pdo->beginTransaction();

        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_credit':
                    $id_cl = (int)$_POST['id_cl'];
                    $montant = (float)$_POST['montant'];
                    $nombre_tranche = (int)$_POST['nombre_tranche'];
                    $date_debut = $_POST['date_debut'];
                    if ($montant <= 0 || $nombre_tranche < 1 || $nombre_tranche > 60 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_debut)) {
                        throw new Exception("Données invalides");
                    }
                    $date_fin = date('Y-m-d', strtotime("$date_debut + $nombre_tranche months"));
                    $num_credit = 'CRE' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare("INSERT INTO credit (num_credit, montant, nombre_tranche, date_debut, date_fin, etat, id_cl) VALUES (?, ?, ?, ?, ?, 'actif', ?)");
                    $stmt->execute([$num_credit, $montant, $nombre_tranche, $date_debut, $date_fin, $id_cl]);
                    $success = "Crédit créé avec succès";
                    break;

                case 'update_credit':
                    $id_cre = (int)$_POST['id_cre'];
                    $montant = (float)$_POST['montant'];
                    $nombre_tranche = (int)$_POST['nombre_tranche'];
                    $date_debut = $_POST['date_debut'];
                    $etat = $_POST['etat'];
                    if ($montant <= 0 || $nombre_tranche < 1 || $nombre_tranche > 60 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_debut) || !in_array($etat, ['actif', 'paye', 'retard'])) {
                        throw new Exception("Données invalides");
                    }
                    $date_fin = date('Y-m-d', strtotime("$date_debut + $nombre_tranche months"));
                    $stmt = $pdo->prepare("UPDATE credit SET montant = ?, nombre_tranche = ?, date_debut = ?, date_fin = ?, etat = ? WHERE id_cre = ?");
                    $stmt->execute([$montant, $nombre_tranche, $date_debut, $date_fin, $etat, $id_cre]);
                    $success = "Crédit mis à jour avec succès";
                    break;

                case 'add_payment':
                    $id_cre = (int)$_POST['id_cre'];
                    $montant_total = (float)$_POST['montant_total'];
                    $date_payment = $_POST['date_payment'];
                    $type_payment = $_POST['type_payment'];
                    if ($montant_total <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_payment) || !in_array($type_payment, ['Espèces', 'Chèque', 'Virement', 'Carte'])) {
                        throw new Exception("Données invalides");
                    }
                    $stmt = $pdo->prepare("SELECT montant, (SELECT SUM(montant_total) FROM payment WHERE id_cre = ? AND p_paye = 'paye') as total_paye FROM credit WHERE id_cre = ?");
                    $stmt->execute([$id_cre, $id_cre]);
                    $credit = $stmt->fetch();
                    if (!$credit) {
                        throw new Exception("Crédit introuvable");
                    }
                    $total_paye = ($credit['total_paye'] ?? 0) + $montant_total;
                    $etat = $total_paye >= $credit['montant'] ? 'paye' : 'actif';
                    $stmt = $pdo->prepare("INSERT INTO payment (id_cre, montant_total, date_payment, type_payment, p_paye) VALUES (?, ?, ?, ?, 'paye')");
                    $stmt->execute([$id_cre, $montant_total, $date_payment, $type_payment]);
                    $stmt = $pdo->prepare("UPDATE credit SET etat = ? WHERE id_cre = ?");
                    $stmt->execute([$etat, $id_cre]);
                    $success = "Paiement enregistré avec succès";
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

try {
    $stmt = $pdo->query("
        SELECT c.*, cl.nom, cl.prenom, cl.telephone,
               (SELECT COUNT(*) FROM payment p WHERE p.id_cre = c.id_cre) as nb_paiements,
               (SELECT SUM(montant_total) FROM payment p WHERE p.id_cre = c.id_cre AND p.p_paye = 'paye') as total_paye
        FROM credit c 
        JOIN client cl ON c.id_cl = cl.id_cl 
        ORDER BY c.date_debut DESC
    ");
    $credits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $clients = $pdo->query("SELECT id_cl, nom, prenom FROM client ORDER BY nom")->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des crédits: " . htmlspecialchars($e->getMessage());
    error_log("Error credits: " . $e->getMessage());
}
?>

<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Gestion des Crédits</h2>
        <button class="btn" onclick="openModal('addCreditModal')">
            <i class="fas fa-plus"></i> Nouveau Crédit
        </button>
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

    <div class="table-responsive">
        <table class="table-simple">
            <thead>
                <tr>
                    <th>N° Crédit</th>
                    <th>Client</th>
                    <th>Montant</th>
                    <th>Tranches</th>
                    <th>Date Début</th>
                    <th>Date Fin</th>
                    <th>Paiements</th>
                    <th>Payé</th>
                    <th>État</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($credits)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-file-invoice-dollar" style="font-size: 48px; margin-bottom: 20px;"></i>
                            <p>Aucun crédit trouvé.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($credits as $credit): ?>
                        <tr>
                            <td><?= htmlspecialchars($credit['num_credit']) ?></td>
                            <td><?= htmlspecialchars(($credit['prenom'] ?? '') . ' ' . $credit['nom']) ?></td>
                            <td><?= number_format($credit['montant'], 2, ',', ' ') ?> FBu</td>
                            <td><?= htmlspecialchars($credit['nombre_tranche']) ?></td>
                            <td><?= date('d/m/Y', strtotime($credit['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($credit['date_fin'])) ?></td>
                            <td><?= htmlspecialchars($credit['nb_paiements']) ?></td>
                            <td><?= number_format($credit['total_paye'] ?? 0, 2, ',', ' ') ?> FBu</td>
                            <td>
                                <span class="etat <?= htmlspecialchars($credit['etat']) ?>">
                                    <?= htmlspecialchars(ucfirst($credit['etat'])) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <button class="btn small" onclick="viewCreditDetails(<?= $credit['id_cre'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn small" onclick="openEditCreditModal(<?= $credit['id_cre'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn small" style="background: #28a745;" onclick="openPaymentModal(<?= $credit['id_cre'] ?>)">
                                        <i class="fas fa-money-bill"></i>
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
        <h2>Nouveau Crédit</h2>
        <form id="addCreditForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="add_credit">
            <div class="form-row">
                <label for="client_id">Client *</label>
                <select id="client_id" name="id_cl" required>
                    <option value="">Sélectionner un client</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?= $client['id_cl'] ?>">
                            <?= htmlspecialchars(($client['prenom'] ?? '') . ' ' . $client['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="montant">Montant (Fbu) *</label>
                <input type="number" id="montant" name="montant" step="0.01" min="0" required>
            </div>
            <div class="form-row">
                <label for="nombre_tranche">Nombre de tranches</label>
                <input type="number" id="nombre_tranche" name="nombre_tranche" min="1" max="60" value="12" required>
            </div>
            <div class="form-row">
                <label for="date_debut">Date de début</label>
                <input type="date" id="date_debut" name="date_debut" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('addCreditModal')">Annuler</button>
                <button type="submit" class="btn">Créer le Crédit</button>
            </div>
        </form>
    </div>
</div>

<div id="editCreditModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('editCreditModal')">&times;</span>
        <h2>Modifier le Crédit</h2>
        <form id="editCreditForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="update_credit">
            <input type="hidden" id="edit_id_cre" name="id_cre">
            <div class="form-row">
                <label for="edit_montant">Montant (Fbu) *</label>
                <input type="number" id="edit_montant" name="montant" step="0.01" min="0" required>
            </div>
            <div class="form-row">
                <label for="edit_nombre_tranche">Nombre de tranches</label>
                <input type="number" id="edit_nombre_tranche" name="nombre_tranche" min="1" max="60" required>
            </div>
            <div class="form-row">
                <label for="edit_date_debut">Date de début</label>
                <input type="date" id="edit_date_debut" name="date_debut" required>
            </div>
            <div class="form-row">
                <label for="edit_etat">État *</label>
                <select id="edit_etat" name="etat" required>
                    <option value="actif">Actif</option>
                    <option value="paye">Payé</option>
                    <option value="retard">Retard</option>
                </select>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('editCreditModal')">Annuler</button>
                <button type="submit" class="btn">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<div id="paymentModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('paymentModal')">&times;</span>
        <h2>Enregistrer un Paiement</h2>
        <form id="paymentForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="action" value="add_payment">
            <input type="hidden" id="payment_credit_id" name="id_cre">
            <div class="form-row">
                <label for="montant_total">Montant total (Fbu) *</label>
                <input type="number" id="montant_total" name="montant_total" step="0.01" min="0" required>
            </div>
            <div class="form-row">
                <label for="date_payment">Date du paiement</label>
                <input type="date" id="date_payment" name="date_payment" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-row">
                <label for="type_payment">Type de paiement</label>
                <select id="type_payment" name="type_payment" required>
                    <option value="Espèces">Espèces</option>
                    <option value="Chèque">Chèque</option>
                    <option value="Virement">Virement</option>
                    <option value="Carte">Carte</option>
                </select>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6c757d;" onclick="closeModal('paymentModal')">Annuler</button>
                <button type="submit" class="btn">Enregistrer le Paiement</button>
            </div>
        </form>
    </div>
</div>

<div id="creditDetailsModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <span class="close" onclick="closeModal('creditDetailsModal')">&times;</span>
        <div id="creditDetailsContent"></div>
    </div>
</div>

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

function viewCreditDetails(creditId) {
    const credit = creditsData.find(c => c.id_cre == creditId);
    if (!credit) {
        alert('Crédit introuvable');
        return;
    }
    let html = `
        <h2>Détails du crédit ${credit.num_credit}</h2>
        <p><strong>Client:</strong> ${credit.prenom ? credit.prenom + ' ' : ''}${credit.nom}</p>
        <p><strong>Montant:</strong> ${Number(credit.montant).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} Fbu</p>
        <p><strong>Nombre de tranches:</strong> ${credit.nombre_tranche}</p>
        <p><strong>Date de début:</strong> ${new Date(credit.date_debut).toLocaleDateString('fr-FR')}</p>
        <p><strong>Date de fin:</strong> ${new Date(credit.date_fin).toLocaleDateString('fr-FR')}</p>
        <p><strong>État:</strong> <span class="etat ${credit.etat}">${credit.etat.charAt(0).toUpperCase() + credit.etat.slice(1)}</span></p>
        <p><strong>Total payé:</strong> ${Number(credit.total_paye || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} Fbu</p>
        <p><strong>Nombre de paiements:</strong> ${credit.nb_paiements}</p>
    `;
    document.getElementById('creditDetailsContent').innerHTML = html;
    openModal('creditDetailsModal');
}

function openEditCreditModal(creditId) {
    const credit = creditsData.find(c => c.id_cre == creditId);
    if (!credit) {
        alert('Crédit introuvable');
        return;
    }
    document.getElementById('edit_id_cre').value = credit.id_cre;
    document.getElementById('edit_montant').value = credit.montant;
    document.getElementById('edit_nombre_tranche').value = credit.nombre_tranche;
    document.getElementById('edit_date_debut').value = credit.date_debut;
    document.getElementById('edit_etat').value = credit.etat;
    openModal('editCreditModal');
}

function openPaymentModal(creditId) {
    document.getElementById('payment_credit_id').value = creditId;
    document.getElementById('montant_total').value = '';
    document.getElementById('date_payment').value = '<?php echo date('Y-m-d'); ?>';
    openModal('paymentModal');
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

