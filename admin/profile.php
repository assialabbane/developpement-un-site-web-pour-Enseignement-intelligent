<?php
include 'modules/header.php';

$user_id = $_SESSION['user_id'];
$status_message = "";

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT username, email, role, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Traitement de la mise à jour du profil
if (isset($_POST['update_profile'])) {
    $email = $_POST['email'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Vérifier le mot de passe actuel
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    
    if (hash('sha256', $current_password) === $user_data['password']) {
        // Mise à jour de l'email
        $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        
        // Mise à jour du mot de passe si fourni
        if (!empty($new_password) && $new_password === $confirm_password) {
            $hashed_password = hash('sha256', $new_password);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            $stmt->execute();
            $status_message = "<div class='success'>✅ Profil mis à jour avec succès (email et mot de passe).</div>";
        } else if (!empty($new_password)) {
            $status_message = "<div class='error'>⚠️ Les nouveaux mots de passe ne correspondent pas.</div>";
        } else {
            $status_message = "<div class='success'>✅ Email mis à jour avec succès.</div>";
        }
    } else {
        $status_message = "<div class='error'>⚠️ Mot de passe actuel incorrect.</div>";
    }
}
?>

<main class="main-content">
    <div class="header">
        <h1>Mon Profil</h1>
    </div>

    <?php if (!empty($status_message)) echo $status_message; ?>

    <div class="card profile-card">
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                <p><?php echo $user['role'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?></p>
                <p>Membre depuis le <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></p>
            </div>
        </div>

        <form class="profile-form" method="post" action="">
            <div class="form-group">
                <label for="email">Adresse email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="current_password">Mot de passe actuel</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="new_password">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                <input type="password" id="new_password" name="new_password" class="form-control">
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
            </div>

            <button type="submit" name="update_profile" class="btn btn-primary">
                <i class="fas fa-save"></i>
                Mettre à jour le profil
            </button>
        </form>
    </div>
</main>

<?php include 'modules/footer.php'; ?> 