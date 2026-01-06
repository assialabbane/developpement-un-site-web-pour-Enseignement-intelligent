<?php
session_start();
include 'config.php';

// Vérifie si l'utilisateur est un admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit();
}

$status_message = "";
$td = null;

// Récupérer les informations du TD
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM tds WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $td = $result->fetch_assoc();
    $stmt->close();
    
    if (!$td) {
        header("Location: admin-dashboard.php");
        exit();
    }
}

// Traiter la mise à jour
if (isset($_POST['update_td'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    // Initialiser la requête de base
    $update_query = "UPDATE tds SET title = ?, description = ?";
    $types = "ss";
    $params = array($title, $description);
    
    // Gérer l'upload du nouveau fichier PDF
    if (isset($_FILES['td_file']) && $_FILES['td_file']['error'] == 0) {
        $target_dir = "uploads/tds/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = time() . "_" . basename($_FILES["td_file"]["name"]);
        $target_file = $target_dir . $file_name;
        
        // Vérifier que c'est un PDF
        if (strtolower(pathinfo($target_file, PATHINFO_EXTENSION)) == "pdf") {
            if (move_uploaded_file($_FILES["td_file"]["tmp_name"], $target_file)) {
                // Supprimer l'ancien fichier si il existe
                if (!empty($td['file_path']) && file_exists($td['file_path'])) {
                    unlink($td['file_path']);
                }
                
                $update_query .= ", file_path = ?";
                $types .= "s";
                $params[] = $target_file;
            }
        }
    }
    
    // Ajouter l'ID à la fin des paramètres
    $update_query .= " WHERE id = ?";
    $types .= "i";
    $params[] = $id;
    
    // Préparer et exécuter la requête
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ TD mis à jour avec succès.</div>";
        // Mettre à jour les informations affichées
        $stmt = $conn->prepare("SELECT * FROM tds WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $td = $result->fetch_assoc();
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la mise à jour du TD.</div>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le TD - Culture Digitale</title>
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

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--gray-300);
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .current-files {
            margin-top: 0.5rem;
            padding: 1rem;
            background-color: var(--gray-100);
            border-radius: 6px;
        }

        .current-files h4 {
            color: var(--gray-700);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .file-link {
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-link:hover {
            text-decoration: underline;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Modifier le TD</h1>
            <a href="admin-dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Retour au tableau de bord
            </a>
        </div>

        <?php if (!empty($status_message)) echo $status_message; ?>

        <?php if ($td): ?>
        <form action="" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $td['id']; ?>">
            
            <div class="form-group">
                <label for="title">Titre du TD</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($td['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description du TD</label>
                <textarea id="description" name="description" required><?php echo htmlspecialchars($td['description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="td_file">Fichier du TD (PDF)</label>
                <input type="file" id="td_file" name="td_file" accept=".pdf">
                <div class="current-files">
                    <h4>Fichier actuel :</h4>
                    <?php if (!empty($td['file_path'])): ?>
                        <a href="<?php echo $td['file_path']; ?>" target="_blank" class="file-link">
                            <i class="fas fa-file-pdf"></i>
                            Voir le PDF
                        </a>
                    <?php else: ?>
                        <span>Aucun fichier</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" name="update_td" class="submit-btn">
                <i class="fas fa-save"></i>
                Enregistrer les modifications
            </button>
        </form>
        <?php else: ?>
            <div class="error">TD non trouvé.</div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
$conn->close();
?> 