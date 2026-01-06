<?php
session_start();
include 'config.php';

// Vérifie si l'utilisateur est un admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit();
}

$status_message = "";
$video = null;

// Récupérer les informations de la vidéo
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM videos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $video = $result->fetch_assoc();
    $stmt->close();
    
    if (!$video) {
        header("Location: admin-dashboard.php");
        exit();
    }
}

// Traiter la mise à jour
if (isset($_POST['update_video'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $url = $_POST['url'];
    
    $stmt = $conn->prepare("UPDATE videos SET title = ?, url = ? WHERE id = ?");
    $stmt->bind_param("ssi", $title, $url, $id);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ Vidéo mise à jour avec succès.</div>";
        // Mettre à jour les informations affichées
        $stmt = $conn->prepare("SELECT * FROM videos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $video = $result->fetch_assoc();
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la mise à jour de la vidéo.</div>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la vidéo - Culture Digitale</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #2ec4b6;
            --success: #33d499;
            --danger: #e63946;
            --warning: #ffbe0b;
            --dark: #1a2b47;
            --light: #f8f9fa;
            --gray-100: #f0f2f5;
            --gray-200: #e6e6e6;
            --gray-300: #d1d1d1;
            --gray-500: #888;
            --gray-700: #555;
            --gray-900: #333;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--gray-100);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .header h1 {
            font-size: 1.5rem;
            color: var(--dark);
        }

        .back-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            color: var(--gray-700);
            font-size: 0.9rem;
        }

        .back-btn:hover {
            color: var(--primary);
        }

        .success {
            background-color: var(--success);
            color: white;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .error {
            background-color: var(--danger);
            color: white;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--gray-700);
            font-weight: 500;
        }

        .form-group input[type="text"] {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--gray-300);
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .submit-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .submit-btn:hover {
            background-color: #3451c6;
        }

        .video-preview {
            margin-top: 1rem;
            padding: 1rem;
            background-color: var(--gray-100);
            border-radius: 6px;
        }

        .video-preview h3 {
            margin-bottom: 0.5rem;
            color: var(--gray-700);
            font-size: 1rem;
        }

        .video-preview a {
            color: var(--primary);
            text-decoration: none;
        }

        .video-preview a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Modifier la vidéo</h1>
            <a href="admin-dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Retour au tableau de bord
            </a>
        </div>

        <?php if (!empty($status_message)) echo $status_message; ?>

        <?php if ($video): ?>
        <form action="" method="post">
            <input type="hidden" name="id" value="<?php echo $video['id']; ?>">
            
            <div class="form-group">
                <label for="title">Titre de la vidéo</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($video['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="url">URL de la vidéo</label>
                <input type="text" id="url" name="url" value="<?php echo htmlspecialchars($video['url']); ?>" required>
            </div>

            <div class="video-preview">
                <h3>Aperçu de la vidéo</h3>
                <a href="<?php echo $video['url']; ?>" target="_blank">
                    <i class="fas fa-external-link-alt"></i>
                    Voir la vidéo
                </a>
            </div>
            
            <button type="submit" name="update_video" class="submit-btn">
                <i class="fas fa-save"></i>
                Enregistrer les modifications
            </button>
        </form>
        <?php else: ?>
            <div class="error">Vidéo non trouvée.</div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
$conn->close();
?> 