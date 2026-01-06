<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est un admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? null;

if (!$user_id) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID utilisateur manquant']);
    exit;
}

// Empêcher la suppression de son propre compte
if ($user_id == $_SESSION['user_id']) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte']);
    exit;
}

try {
    // Commencer une transaction
    $conn->begin_transaction();

    // Supprimer les résultats de quiz de l'utilisateur
    $stmt = $conn->prepare("DELETE FROM quiz_results WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    // Supprimer l'utilisateur
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        // Valider la transaction
        $conn->commit();
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Utilisateur supprimé avec succès']);
    } else {
        throw new Exception($stmt->error);
    }
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollback();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}

$conn->close(); 