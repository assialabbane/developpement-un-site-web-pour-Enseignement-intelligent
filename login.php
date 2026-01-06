<?php
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    $email = $_POST["email"];
    $password = hash("sha256", $_POST["password"]);

    // Récupérer toutes les informations nécessaires de l'utilisateur
    $stmt = $conn->prepare("SELECT id, role, username, email, created_at FROM users WHERE email = ? AND password = ?");
    $stmt->bind_param("ss", $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        session_start();
        $_SESSION["user_id"] = $user['id'];
        $_SESSION["email"] = $user['email'];
        $_SESSION["username"] = $user['username'];
        $_SESSION["role"] = $user['role'];
        $_SESSION["created_at"] = $user['created_at'];

        // Définir l'URL de redirection en fonction du rôle
        $redirect_url = ($user['role'] === "admin") 
            ? "admin-dashboard.php" 
            : (isset($_SESSION['return_to']) ? $_SESSION['return_to'] : 'digital-culture-website-enhanced.html');

        // Nettoyer la variable de session return_to
        if (isset($_SESSION['return_to'])) {
            unset($_SESSION['return_to']);
        }

        echo json_encode([
            "success" => true, 
            "role" => $user['role'],
            "redirect_url" => $redirect_url
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Identifiants incorrects"]);
    }

    $stmt->close();
    $conn->close();
    exit;
}
?>