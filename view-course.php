<?php
include 'config.php';

// Vérifier si un ID de cours est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: cours.php');
    exit();
}

// Récupérer les informations du cours
$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();
$stmt->close();

// Vérifier si le cours existe et a un fichier PDF
if (!$course || empty($course['file_path']) || !file_exists($course['file_path'])) {
    header('Location: cours.php');
    exit();
}

// Rediriger vers le fichier PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($course['file_path']) . '"');
readfile($course['file_path']);
exit();
?> 