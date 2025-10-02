<?php
require_once '../config.php';

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    die('Token CSRF invalide');
}

if ($_SESSION['role'] !== 'admin') {
    die('Accès non autorisé');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        $id_employe = !empty($_POST['id_employe']) ? (int)$_POST['id_employe'] : null;

        if (empty($nom) || empty($prenom)) {
            throw new Exception('Le nom et le prénom sont obligatoires');
        }

        $stmt = $pdo->prepare("
            INSERT INTO client (nom, prenom, telephone, adresse, email, date_inscription, id_employe) 
            VALUES (?, ?, ?, ?, ?, CURDATE(), ?)
        ");
        
        $stmt->execute([$nom, $prenom, $telephone, $adresse, $email, $id_employe]);
        
        $_SESSION['success_message'] = 'Client ajouté avec succès';
        header('Location: ../gestion_clients.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Erreur lors de l\'ajout du client: ' . $e->getMessage();
        header('Location: ../gestion_clients.php');
        exit;
    }
} else {
    header('Location: ../gestion_clients.php');
    exit;
}