<?php
session_start();
include 'config.php';

// Vérifier si l'utilisateur est un admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Vérifier si l'ID est fourni
if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'ID utilisateur non fourni']);
    exit();
}

$user_id = intval($_GET['id']);

// Préparer et exécuter la requête avec tous les champs
$stmt = $conn->prepare("SELECT username, email, role, fullname, gender, birthdate, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    // Formater les dates
    $user['birthdate'] = date('d/m/Y', strtotime($user['birthdate']));
    $user['created_at'] = date('d/m/Y H:i', strtotime($user['created_at']));
    
    // Formater le genre
    $user['gender'] = $user['gender'] === 'M' ? 'Homme' : 'Femme';
    
    header('Content-Type: application/json');
    echo json_encode($user);
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Utilisateur non trouvé']);
}

$stmt->close();
$conn->close(); 