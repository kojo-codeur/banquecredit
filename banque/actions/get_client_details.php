<?php
require_once "../config.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die('Accès non autorisé');
}

if (!isset($_GET['id'])) {
    die('ID client manquant');
}

$clientId = $_GET['id'];

try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.username as employe_attribue
        FROM client c 
        LEFT JOIN users u ON c.id_employe = u.id
        WHERE c.id_cl = ?
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $comptes = $pdo->prepare("SELECT * FROM compte WHERE id_cl = ? ORDER BY date_ouverture DESC");
    $comptes->execute([$clientId]);
    
    $credits = $pdo->prepare("
        SELECT c.*, 
               (SELECT SUM(montant_total) FROM payment p WHERE p.id_cre = c.id_cre AND p.etat = 'Payé') as total_paye
        FROM credit c 
        WHERE c.id_cl = ? 
        ORDER BY c.date_debut DESC
    ");
    $credits->execute([$clientId]);
    
    echo '<div class="client-details">';
    echo '<h3>Informations Personnelles</h3>';
    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">';
    echo '<div><strong>Nom:</strong> ' . htmlspecialchars($client['prenom'] . ' ' . $client['nom']) . '</div>';
    echo '<div><strong>Email:</strong> ' . htmlspecialchars($client['email']) . '</div>';
    echo '<div><strong>Téléphone:</strong> ' . htmlspecialchars($client['telephone']) . '</div>';
    echo '<div><strong>Employé:</strong> ' . ($client['employe_attribue'] ? htmlspecialchars($client['employe_attribue']) : 'Non assigné') . '</div>';
    echo '<div><strong>Adresse:</strong> ' . htmlspecialchars($client['adresse']) . '</div>';
    echo '<div><strong>Inscription:</strong> ' . date('d/m/Y', strtotime($client['date_inscription'])) . '</div>';
    echo '</div>';
    
    echo '<h3>Comptes Bancaires</h3>';
    $comptesData = $comptes->fetchAll();
    if ($comptesData) {
        echo '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">';
        echo '<tr><th>N° Compte</th><th>Type</th><th>Solde</th><th>Ouverture</th></tr>';
        foreach ($comptesData as $compte) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($compte['num']) . '</td>';
            echo '<td>' . htmlspecialchars($compte['type']) . '</td>';
            echo '<td>' . number_format($compte['solde'], 2, ',', ' ') . ' Fbu</td>';
            echo '<td>' . date('d/m/Y', strtotime($compte['date_ouverture'])) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>Aucun compte trouvé.</p>';
    }
    
    echo '<h3>Historique des Crédits</h3>';
    $creditsData = $credits->fetchAll();
    if ($creditsData) {
        echo '<table style="width: 100%; border-collapse: collapse;">';
        echo '<tr><th>N° Crédit</th><th>Montant</th><th>Payé</th><th>Date Début</th><th>Date Fin</th><th>État</th></tr>';
        foreach ($creditsData as $credit) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($credit['num_credit']) . '</td>';
            echo '<td>' . number_format($credit['montant'], 2, ',', ' ') . ' Fbu</td>';
            echo '<td>' . number_format($credit['total_paye'] ?? 0, 2, ',', ' ') . ' Fbu</td>';
            echo '<td>' . date('d/m/Y', strtotime($credit['date_debut'])) . '</td>';
            echo '<td>' . date('d/m/Y', strtotime($credit['date_fin'])) . '</td>';
            echo '<td><span class="etat ' . htmlspecialchars($credit['etat']) . '">' . htmlspecialchars($credit['etat']) . '</span></td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>Aucun crédit trouvé.</p>';
    }
    
    echo '</div>';
    
} catch (PDOException $e) {
    echo '<div class="alert error">Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>