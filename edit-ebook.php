<?php
session_start();
include 'config.php';

// Vérifie si l'utilisateur est un admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit();
}

$status_message = "";
$ebook = null;

// Récupérer les informations de l'e-book
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM ebooks WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $ebook = $result->fetch_assoc();
    $stmt->close();
    
    if (!$ebook) {
        header("Location: admin-dashboard.php");
        exit();
    }
}

// Traiter la mise à jour
if (isset($_POST['update_ebook'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $pages = $_POST['pages'];
    $size = $_POST['size'];
    
    // Initialiser la requête de base
    $update_query = "UPDATE ebooks SET title = ?, description = ?, pages = ?, size = ?";
    $types = "ssss";
    $params = array($title, $description, $pages, $size);
    
    // Gérer l'upload de la nouvelle miniature
    if (isset($_FILES['ebook_thumbnail']) && $_FILES['ebook_thumbnail']['error'] == 0) {
        $target_dir = "uploads/ebooks/thumbnails/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $thumbnail_name = time() . "_" . basename($_FILES["ebook_thumbnail"]["name"]);
        $target_thumbnail = $target_dir . $thumbnail_name;
        
        // Vérifier le type de fichier
        $allowed_types = ["jpg", "jpeg", "png", "gif"];
        $thumbnail_type = strtolower(pathinfo($target_thumbnail, PATHINFO_EXTENSION));
        
        if (in_array($thumbnail_type, $allowed_types)) {
            if (move_uploaded_file($_FILES["ebook_thumbnail"]["tmp_name"], $target_thumbnail)) {
                // Supprimer l'ancienne miniature si elle existe
                if (!empty($ebook['thumbnail_path']) && file_exists($ebook['thumbnail_path'])) {
                    unlink($ebook['thumbnail_path']);
                }
                
                $update_query .= ", thumbnail_path = ?";
                $types .= "s";
                $params[] = $target_thumbnail;
            }
        }
    }
    
    // Gérer l'upload du nouveau fichier PDF
    if (isset($_FILES['ebook_file']) && $_FILES['ebook_file']['error'] == 0) {
        $target_dir = "uploads/ebooks/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = time() . "_" . basename($_FILES["ebook_file"]["name"]);
        $target_file = $target_dir . $file_name;
        
        // Vérifier que c'est un PDF
        if (strtolower(pathinfo($target_file, PATHINFO_EXTENSION)) == "pdf") {
            if (move_uploaded_file($_FILES["ebook_file"]["tmp_name"], $target_file)) {
                // Supprimer l'ancien fichier si il existe
                if (!empty($ebook['file_path']) && file_exists($ebook['file_path'])) {
                    unlink($ebook['file_path']);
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
        $status_message = "<div class='success'>✅ E-book mis à jour avec succès.</div>";
        // Mettre à jour les informations affichées
        $stmt = $conn->prepare("SELECT * FROM ebooks WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $ebook = $result->fetch_assoc();
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la mise à jour de l'e-book.</div>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'e-book - Culture Digitale</title>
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
        .form-group input[type="number"],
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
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

        .current-thumbnail {
            max-width: 200px;
            margin-top: 0.5rem;
            border-radius: 4px;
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
            <h1>Modifier l'e-book</h1>
            <a href="admin-dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Retour au tableau de bord
            </a>
        </div>

        <?php if (!empty($status_message)) echo $status_message; ?>

        <?php if ($ebook): ?>
        <form action="" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $ebook['id']; ?>">
            
            <div class="form-group">
                <label for="title">Titre de l'e-book</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($ebook['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description de l'e-book</label>
                <textarea id="description" name="description" required><?php echo htmlspecialchars($ebook['description']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="pages">Nombre de pages</label>
                    <input type="number" id="pages" name="pages" value="<?php echo htmlspecialchars($ebook['pages']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="size">Taille du fichier</label>
                    <input type="text" id="size" name="size" value="<?php echo htmlspecialchars($ebook['size']); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="ebook_thumbnail">Miniature de l'e-book</label>
                <input type="file" id="ebook_thumbnail" name="ebook_thumbnail" accept="image/*">
                <div class="current-files">
                    <h4>Miniature actuelle :</h4>
                    <?php if (!empty($ebook['thumbnail_path']) && file_exists($ebook['thumbnail_path'])): ?>
                        <img src="<?php echo $ebook['thumbnail_path']; ?>" alt="Miniature actuelle" class="current-thumbnail">
                    <?php else: ?>
                        <span>Aucune miniature</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="ebook_file">Fichier de l'e-book (PDF)</label>
                <input type="file" id="ebook_file" name="ebook_file" accept=".pdf">
                <div class="current-files">
                    <h4>Fichier actuel :</h4>
                    <?php if (!empty($ebook['file_path'])): ?>
                        <a href="<?php echo $ebook['file_path']; ?>" target="_blank" class="file-link">
                            <i class="fas fa-file-pdf"></i>
                            Voir le PDF
                        </a>
                    <?php else: ?>
                        <span>Aucun fichier</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" name="update_ebook" class="submit-btn">
                <i class="fas fa-save"></i>
                Enregistrer les modifications
            </button>
        </form>
        <?php else: ?>
            <div class="error">E-book non trouvé.</div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
$conn->close();
?> 