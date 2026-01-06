<?php
// Configuration de la base de données
$conn = new mysqli("localhost", "root", "", "culture_digitale");

// Vérifier la connexion
if ($conn->connect_error) {
    die("Échec de connexion: " . $conn->connect_error);
}

// Définir l'encodage des caractères
$conn->set_charset("utf8");
?>