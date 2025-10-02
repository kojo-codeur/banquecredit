<?php
$role = $_SESSION['user']['role'] ?? null;
$client_id = $_SESSION['user']['id_cl'] ?? null;

if (!$role) {
    header('Location: ?page=login&error=' . urlencode("Vous devez vous connecter"));
    exit;
}

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT COUNT(*) FROM client");
    $clients = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM credit WHERE etat = 'actif'");
    $credits_en_cours = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM credit WHERE etat = 'paye'");
    $credits_payes = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM credit WHERE etat = 'retard'");
    $retards = $stmt->fetchColumn();

    $last_credits = $pdo->query("
        SELECT c.num_credit, c.montant, c.date_debut, c.date_fin, c.etat, cl.nom, cl.prenom
        FROM credit c
        JOIN client cl ON c.id_cl = cl.id_cl
        ORDER BY c.date_debut DESC
        LIMIT 5
    ");

    if ($role === 'client') {

        $comptes = $pdo->prepare("SELECT num, type, solde, date_ouverture FROM compte WHERE id_cl = ?");
        $comptes->execute([$client_id]);


        $credits = $pdo->prepare("SELECT num_credit, montant, date_debut, date_fin, etat FROM credit WHERE id_cl = ?");
        $credits->execute([$client_id]);


        $paiements = $pdo->prepare("
            SELECT p.date_payment, p.montant_total, p.montant_principal, p.montant_interet
            FROM payment p
            JOIN credit c ON p.id_cre = c.id_cre
            WHERE c.id_cl = ?
            ORDER BY p.date_payment DESC
            LIMIT 5
        ");
        $paiements->execute([$client_id]);
    }
} catch (PDOException $e) {
    error_log("Error fetching dashboard data: " . $e->getMessage());
    $error = "Erreur lors de la récupération des données: " . htmlspecialchars($e->getMessage());
}
?>

<?php if (isset($error)): ?>
    <div class="alert error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($role === 'admin' || $role === 'employe'): ?>
    <div class="cards">
        <div class="card"><div class="card-title">Clients</div><div class="card-value"><?= htmlspecialchars($clients) ?></div></div>
        <div class="card"><div class="card-title">Crédits en cours</div><div class="card-value"><?= htmlspecialchars($credits_en_cours) ?></div></div>
        <div class="card"><div class="card-title">Crédits payés</div><div class="card-value"><?= htmlspecialchars($credits_payes) ?></div></div>
        <div class="card"><div class="card-title">Retards</div><div class="card-value"><?= htmlspecialchars($retards) ?></div></div>
    </div>
    <section>
        <h2>Derniers crédits</h2>
        <table class="table-simple">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Client</th>
                    <th>Montant</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>État</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($last_credits->rowCount() === 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-file-invoice-dollar" style="font-size: 48px; margin-bottom: 20px;"></i>
                            <p>Aucun crédit trouvé.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $last_credits->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['num_credit']) ?></td>
                            <td><?= htmlspecialchars(($row['prenom'] ?? '') . ' ' . $row['nom']) ?></td>
                            <td><?= number_format($row['montant'], 0, ',', ' ') ?> FBu</td>
                            <td><?= date('d/m/Y', strtotime($row['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['date_fin'])) ?></td>
                            <td><span class="etat <?= htmlspecialchars(str_replace(' ', '_', $row['etat'])) ?>"><?= htmlspecialchars(ucfirst($row['etat'])) ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <br><br>
        <?php if ($role === 'admin'): ?>
            <a style="cursor: pointer; background: #1a3c6d; color: white; text-decoration: none;" href="?page=manage_clients" class="btn">Gérer les clients</a>
            <a style="cursor: pointer; background: #1a3c6d; color: white; text-decoration: none;" href="?page=manage_credits" class="btn">Gérer les crédits</a>
        <?php endif; ?>
    </section>
<?php elseif ($role === 'client'): ?>
    <section>
        <h2>Vos informations</h2>
        <h3>Vos comptes</h3>
        <table class="table-simple">
            <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Type</th>
                    <th>Solde</th>
                    <th>Date d'ouverture</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($comptes->rowCount() === 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-wallet" style="font-size: 48px; margin-bottom: 20px;"></i>
                            <p>Aucun compte trouvé.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($compte = $comptes->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= htmlspecialchars($compte['num']) ?></td>
                            <td><?= htmlspecialchars($compte['type']) ?></td>
                            <td><?= number_format($compte['solde'], 0, ',', ' ') ?> FBu</td>
                            <td><?= date('d/m/Y', strtotime($compte['date_ouverture'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <h3>Vos crédits</h3>
        <table class="table-simple">
            <thead>
                <tr>
                    <th>N° Crédit</th>
                    <th>Montant</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>État</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($credits->rowCount() === 0): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-file-invoice-dollar" style="font-size: 48px; margin-bottom: 20px;"></i>
                            <p>Aucun crédit trouvé.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($credit = $credits->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= htmlspecialchars($credit['num_credit']) ?></td>
                            <td><?= number_format($credit['montant'], 0, ',', ' ') ?> FBu</td>
                            <td><?= date('d/m/Y', strtotime($credit['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($credit['date_fin'])) ?></td>
                            <td><span class="etat <?= htmlspecialchars(str_replace(' ', '_', $credit['etat'])) ?>"><?= htmlspecialchars(ucfirst($credit['etat'])) ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <h3>Derniers paiements</h3>
        <table class="table-simple">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Montant Total</th>
                    <th>Principal</th>
                    <th>Intérêt</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($paiements->rowCount() === 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-money-bill" style="font-size: 48px; margin-bottom: 20px;"></i>
                            <p>Aucun paiement trouvé.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($paiement = $paiements->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($paiement['date_payment'])) ?></td>
                            <td><?= number_format($paiement['montant_total'], 0, ',', ' ') ?> FBu</td>
                            <td><?= number_format($paiement['montant_principal'] ?? 0, 0, ',', ' ') ?> FBu</td>
                            <td><?= number_format($paiement['montant_interet'] ?? 0, 0, ',', ' ') ?> FBu</td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
