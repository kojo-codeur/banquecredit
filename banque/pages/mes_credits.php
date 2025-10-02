<?php
if ($role !== 'client') {
    header('Location: ?page=credits');
    exit;
}

$client_id = $user['id_cl'];

try {
    
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT SUM(montant_total) FROM payment p WHERE p.id_cre = c.id_cre AND p.etat = 'Payé') as total_paye,
               (SELECT COUNT(*) FROM payment p WHERE p.id_cre = c.id_cre) as nb_paiements
        FROM credit c 
        WHERE c.id_cl = ? 
        ORDER BY c.date_debut DESC
    ");
    $stmt->execute([$client_id]);
    $credits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    $paiements = $pdo->prepare("
        SELECT p.*, c.num_credit 
        FROM payment p 
        JOIN credit c ON p.id_cre = c.id_cre 
        WHERE c.id_cl = ? 
        ORDER BY p.date_payment DESC 
        LIMIT 10
    ");
    $paiements->execute([$client_id]);
    $derniers_paiements = $paiements->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des données: " . $e->getMessage();
}
?>

<div class="panel">
    <h2>Mes Crédits</h2>
    
    <?php if (isset($error)): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($credits)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-credit-card" style="font-size: 48px; margin-bottom: 20px;"></i>
            <p>Aucun crédit trouvé pour votre compte.</p>
        </div>
    <?php else: ?>
        <div class="cards">
            <?php 
            $total_credits = 0;
            $total_paye = 0;
            foreach ($credits as $credit): 
                $total_credits += $credit['montant'];
                $total_paye += $credit['total_paye'] ?? 0;
            ?>
            <div class="card">
                <div class="card-title">Crédit #<?= htmlspecialchars($credit['num_credit']) ?></div>
                <div class="card-value"><?= number_format($credit['montant'], 2, ',', ' ') ?> Fbu</div>
                <div style="margin-top: 10px; font-size: 0.9em;">
                    <div>Payé: <?= number_format($credit['total_paye'] ?? 0, 2, ',', ' ') ?> Fbu</div>
                    <div>Échéance: <?= date('d/m/Y', strtotime($credit['date_fin'])) ?></div>
                    <div class="etat <?= htmlspecialchars($credit['etat']) ?>" style="margin-top: 5px;">
                        <?= htmlspecialchars($credit['etat']) ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="table-responsive">
            <h3>Détails des Crédits</h3>
            <table class="table-simple">
                <thead>
                    <tr>
                        <th>N° Crédit</th>
                        <th>Montant</th>
                        <th>Taux</th>
                        <th>Date Début</th>
                        <th>Date Fin</th>
                        <th>Montant Payé</th>
                        <th>Reste</th>
                        <th>État</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($credits as $credit): 
                        $reste = $credit['montant'] - ($credit['total_paye'] ?? 0);
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($credit['num_credit']) ?></td>
                            <td><?= number_format($credit['montant'], 2, ',', ' ') ?> Fbu</td>
                            <td><?= htmlspecialchars($credit['taux_interet']) ?>%</td>
                            <td><?= date('d/m/Y', strtotime($credit['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($credit['date_fin'])) ?></td>
                            <td><?= number_format($credit['total_paye'] ?? 0, 2, ',', ' ') ?> Fbu</td>
                            <td><?= number_format($reste, 2, ',', ' ') ?> Fbu</td>
                            <td>
                                <span class="etat <?= htmlspecialchars($credit['etat']) ?>">
                                    <?= htmlspecialchars($credit['etat']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="panel">
            <h3>Derniers Paiements</h3>
            <?php if (!empty($derniers_paiements)): ?>
                <table class="table-simple">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Crédit</th>
                            <th>Montant</th>
                            <th>État</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($derniers_paiements as $paiement): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($paiement['date_payment'])) ?></td>
                                <td>#<?= htmlspecialchars($paiement['num_credit']) ?></td>
                                <td><?= number_format($paiement['montant_total'], 2, ',', ' ') ?> Fbu</td>
                                <td>
                                    <span class="etat <?= htmlspecialchars($paiement['etat']) ?>">
                                        <?= htmlspecialchars($paiement['etat']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun paiement enregistré.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>