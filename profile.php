<?php
// Inclure le fichier de configuration de la base de données
require_once 'config.php';

// Inclusion du header (qui démarre la session)
include 'header.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Rediriger vers la page de connexion si non connecté
    header("Location: login.html");
    exit;
}

// Récupérer les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    // Si l'utilisateur n'existe pas dans la base de données
    session_destroy();
    header("Location: login.html");
    exit;
}

// Initialiser les variables de message
$message = "";
$messageType = "";

// Traiter la mise à jour de l'email
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_email'])) {
    $email = trim($_POST['email']);
    
    // Validation de base
    if (empty($email)) {
        $message = "Veuillez remplir le champ email.";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Adresse email invalide.";
        $messageType = "error";
    } else {
        // Vérifier si l'email existe déjà pour un autre utilisateur
        $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($check_email);
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $email_result = $stmt->get_result();
        
        if ($email_result->num_rows > 0) {
            $message = "Cette adresse email est déjà utilisée par un autre compte.";
            $messageType = "error";
        } else {
            // Mettre à jour l'email
            $update_query = "UPDATE users SET email = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $email, $user_id);
            
            if ($stmt->execute()) {
                $message = "Email mis à jour avec succès!";
                $messageType = "success";
                
                // Mettre à jour les données de session
                if(isset($_SESSION['email'])) {
                    $_SESSION['email'] = $email;
                }
                
                // Mettre à jour les données utilisateur pour l'affichage
                $user['email'] = $email;
            } else {
                $message = "Erreur lors de la mise à jour de l'email.";
                $messageType = "error";
            }
        }
    }
}

// Traiter la mise à jour du mot de passe
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Vérifier si le mot de passe actuel est correct
    $password_correct = isPasswordCorrect($current_password, $user['password']);
    
    if (!$password_correct) {
        $message = "Le mot de passe actuel est incorrect.";
        $messageType = "error";
    } elseif (strlen($new_password) < 8) {
        $message = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
        $messageType = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "Les nouveaux mots de passe ne correspondent pas.";
        $messageType = "error";
    } else {
        // Modification: Utiliser hash SHA256
        $hashed_password = hash("sha256", $new_password);
        $update_query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            $message = "Mot de passe mis à jour avec succès!";
            $messageType = "success";
        } else {
            $message = "Erreur lors de la mise à jour du mot de passe.";
            $messageType = "error";
        }
    }
}

/**
 * Vérifie si le mot de passe fourni correspond au mot de passe stocké
 */
function isPasswordCorrect($provided_password, $stored_password) {
    // Cas 1: Vérifier si le mot de passe est haché avec bcrypt (commence par $2y$)
    if (strpos($stored_password, '$2y$') === 0) {
        return password_verify($provided_password, $stored_password);
    }
    
    // Cas 2: Vérifier si c'est un hachage MD5 (32 caractères hexadécimaux)
    if (strlen($stored_password) == 32 && ctype_xdigit($stored_password)) {
        return md5($provided_password) === $stored_password;
    }
    
    // Cas 3: Vérifier si c'est un hachage SHA1 (40 caractères hexadécimaux)
    if (strlen($stored_password) == 40 && ctype_xdigit($stored_password)) {
        return sha1($provided_password) === $stored_password;
    }
    
    // Cas 4: Vérifier si c'est un hachage SHA256 (64 caractères hexadécimaux)
    if (strlen($stored_password) == 64 && ctype_xdigit($stored_password)) {
        return hash('sha256', $provided_password) === $stored_password;
    }
    
    // Cas 5: Autre hachage SHA plus long (comme SHA512)
    if (strlen($stored_password) > 64 && ctype_xdigit($stored_password)) {
        $algorithms = ['sha384', 'sha512'];
        foreach ($algorithms as $algo) {
            if (hash($algo, $provided_password) === $stored_password) {
                return true;
            }
        }
        return false;
    }
    
    // Cas 6: Si aucun des cas précédents, comparer directement
    return $provided_password === $stored_password;
}
?>

<div class="main-content profile-page">
    <div class="banner">
        <h1>Mon Profil</h1>
        <p>Gérez vos informations personnelles</p>
    </div>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="profile-container">
            <div class="profile-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="profile-info">
                        <h2>Informations du compte</h2>
                        <div class="user-details">
                            <h3>Détails de mon profil</h3>
                            <p><strong>Nom d'utilisateur :</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                            <p><strong>Email :</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><strong>Nom complet :</strong> <?php echo htmlspecialchars($user['fullname'] ?? ''); ?></p>
                            <p><strong>Genre :</strong> <?php
                                if (strtolower($user['gender']) === 'm' || $user['gender'] === 'Homme') {
                                    echo 'Homme';
                                } elseif (strtolower($user['gender']) === 'f' || $user['gender'] === 'Femme') {
                                    echo 'Femme';
                                } else {
                                    echo htmlspecialchars($user['gender']);
                                }
                            ?></p>
                            <p><strong>Date de naissance :</strong> <?php echo !empty($user['birthdate']) ? date('d/m/Y', strtotime($user['birthdate'])) : ''; ?></p>
                            <p><strong>Inscrit le :</strong> <?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>
                </div>

                <div class="profile-forms">
                    <div class="form-section">
                        <h3>Modifier l'email</h3>
                        <form action="profile.php" method="POST" class="profile-form">
                            <div class="form-group">
                                <label for="email">Nouvel email :</label>
                                <input type="email" id="email" name="email" class="form-control" required 
                                       placeholder="Entrez votre nouvel email">
                            </div>
                            <button type="submit" name="update_email" class="btn btn-primary">
                                <i class="fas fa-envelope"></i> Mettre à jour l'email
                            </button>
                        </form>
                    </div>

                    <div class="form-section">
                        <h3>Modifier le mot de passe</h3>
                        <form action="profile.php" method="POST" class="profile-form">
                            <div class="form-group">
                                <label for="current_password">Mot de passe actuel :</label>
                                <input type="password" id="current_password" name="current_password" 
                                       class="form-control" required placeholder="Entrez votre mot de passe actuel">
                            </div>
                            <div class="form-group">
                                <label for="new_password">Nouveau mot de passe :</label>
                                <input type="password" id="new_password" name="new_password" 
                                       class="form-control" required placeholder="Entrez votre nouveau mot de passe">
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirmer le mot de passe :</label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       class="form-control" required placeholder="Confirmez votre nouveau mot de passe">
                            </div>
                            <button type="submit" name="update_password" class="btn btn-primary">
                                <i class="fas fa-lock"></i> Mettre à jour le mot de passe
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
// Fermer la connexion
$conn->close();
include 'footer.php'; 
?>