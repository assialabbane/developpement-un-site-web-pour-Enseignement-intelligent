<?php
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');

    $username = $_POST["username"];
    $password = hash("sha256", $_POST["password"]);
    $fullname = $_POST["fullname"] ?? "";
    $email = $_POST["email"] ?? "";
    $gender = $_POST["gender"] ?? "";
    $birthdate = $_POST["birthdate"] ?? null;
    $role = (isset($_POST["role"]) && in_array($_POST["role"], ["admin", "utilisateur"])) ? $_POST["role"] : "utilisateur";

    // Vérifier si l'email existe déjà
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "⚠️ Cet email est déjà utilisé."]);
        $check_stmt->close();
        $conn->close();
        exit;
    }
    $check_stmt->close();

    // Vérifier si le nom d'utilisateur existe déjà
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "⚠️ Ce nom d'utilisateur est déjà utilisé."]);
        $check_stmt->close();
        $conn->close();
        exit;
    }
    $check_stmt->close();

    // Insérer l'utilisateur
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname, email, gender, birthdate) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $username, $password, $role, $fullname, $email, $gender, $birthdate);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "role" => $role]);
    } else {
        echo json_encode(["success" => false, "message" => "⚠️ Erreur lors de l'inscription : " . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit;
}
?>