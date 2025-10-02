<?php
require_once "../config.php";

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'employe'])) {
    header("Location: ../pages/clients.php?error=" . urlencode("Accès non autorisé"));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header("Location: ../pages/clients.php?error=" . urlencode("Requête invalide ou jeton CSRF incorrect"));
    exit;
}

if (!isset($_POST['id_cl']) || !is_numeric($_POST['id_cl'])) {
    header("Location: ../pages/clients.php?error=" . urlencode("ID client invalide"));
    exit;
}

$id_cl = (int)$_POST['id_cl'];

try {
    error_log("Starting transaction for delete_client, id_cl: $id_cl");
    if (!$pdo->beginTransaction()) {
        throw new Exception("Impossible de démarrer la transaction");
    }

    $stmt = $pdo->prepare("DELETE FROM user WHERE id_cl = ?");
    $stmt->execute([$id_cl]);

    $stmt = $pdo->prepare("DELETE FROM client WHERE id_cl = ?");
    $stmt->execute([$id_cl]);

    $pdo->commit();
    error_log("Transaction committed for delete_client, id_cl: $id_cl");

    header("Location: ../pages/clients.php?success=" . urlencode("Client supprimé avec succès"));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
        error_log("Transaction rolled back for delete_client, id_cl: $id_cl, error: " . $e->getMessage());
    }
    header("Location: ../pages/clients.php?error=" . urlencode("Erreur lors de la suppression du client: " . $e->getMessage()));
    exit;
}
?>