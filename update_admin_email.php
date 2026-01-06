<?php
// Inclure la configuration de la base de données
require_once 'config.php';

// Vérifier la connexion
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Afficher les administrateurs actuels
$admin_query = "SELECT id, username, email, role FROM users WHERE role = 'admin'";
$result = $conn->query($admin_query);

echo "<h2>Administrateurs actuels :</h2>";
if ($result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Nom d'utilisateur</th><th>Email</th><th>Rôle</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Aucun administrateur trouvé.</p>";
}

// Formulaire de mise à jour
echo "<h2>Mettre à jour l'email d'un administrateur :</h2>";
echo "<form method='post'>";
echo "ID de l'administrateur : <input type='number' name='admin_id' required><br>";
echo "Nouvel email : <input type='email' name='new_email' required><br>";
echo "<input type='submit' name='update' value='Mettre à jour'>";
echo "</form>";

// Traitement de la mise à jour
if (isset($_POST['update'])) {
    $admin_id = intval($_POST['admin_id']);
    $new_email = filter_var($_POST['new_email'], FILTER_VALIDATE_EMAIL);
    
    if ($new_email === false) {
        echo "<p style='color: red;'>Email invalide !</p>";
    } else {
        // Vérifier si l'ID correspond à un administrateur
        $check = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
        $check->bind_param("i", $admin_id);
        $check->execute();
        $check_result = $check->get_result();
        
        if ($check_result->num_rows === 0) {
            echo "<p style='color: red;'>ID d'administrateur invalide !</p>";
        } else {
            // Mettre à jour l'email
            $update = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
            $update->bind_param("si", $new_email, $admin_id);
            
            if ($update->execute()) {
                echo "<p style='color: green;'>Email mis à jour avec succès !</p>";
                echo "<p>Rafraîchissez la page pour voir les changements.</p>";
            } else {
                echo "<p style='color: red;'>Erreur lors de la mise à jour : " . $conn->error . "</p>";
            }
        }
    }
}

$conn->close();
?> 