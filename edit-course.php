<?php
session_start();
include 'config.php';

// Vérifie si l'utilisateur est un admin
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit();
}

$status_message = "";
$course = null;

// Récupérer les informations du cours
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $course = $result->fetch_assoc();
    $stmt->close();
    
    if (!$course) {
        header("Location: admin-dashboard.php");
        exit();
    }
}

// Traiter la mise à jour
if (isset($_POST['update_course'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    // Initialiser la requête de base
    $update_query = "UPDATE courses SET title = ?, description = ?";
    $types = "ss";
    $params = array($title, $description);
    
    // Gérer l'upload de la nouvelle image
    if (isset($_FILES['course_image']) && $_FILES['course_image']['error'] == 0) {
        $target_dir = "uploads/courses/images/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $image_name = time() . "_" . basename($_FILES["course_image"]["name"]);
        $target_image = $target_dir . $image_name;
        
        // Vérifier le type de fichier
        $allowed_types = ["jpg", "jpeg", "png", "gif"];
        $image_type = strtolower(pathinfo($target_image, PATHINFO_EXTENSION));
        
        if (in_array($image_type, $allowed_types)) {
            if (move_uploaded_file($_FILES["course_image"]["tmp_name"], $target_image)) {
                // Supprimer l'ancienne image si elle existe
                if (!empty($course['image_path']) && file_exists($course['image_path'])) {
                    unlink($course['image_path']);
                }
                
                $update_query .= ", image_path = ?";
                $types .= "s";
                $params[] = $target_image;
            }
        }
    }
    
    // Gérer l'upload du nouveau fichier PDF
    if (isset($_FILES['course_file']) && $_FILES['course_file']['error'] == 0) {
        $target_dir = "uploads/courses/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = time() . "_" . basename($_FILES["course_file"]["name"]);
        $target_file = $target_dir . $file_name;
        
        // Vérifier que c'est un PDF
        if (strtolower(pathinfo($target_file, PATHINFO_EXTENSION)) == "pdf") {
            if (move_uploaded_file($_FILES["course_file"]["tmp_name"], $target_file)) {
                // Supprimer l'ancien fichier si il existe
                if (!empty($course['file_path']) && file_exists($course['file_path'])) {
                    unlink($course['file_path']);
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
        $status_message = "<div class='success'>✅ Cours mis à jour avec succès.</div>";
        // Mettre à jour les informations affichées
        $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $course = $result->fetch_assoc();
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la mise à jour du cours.</div>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le cours - Culture Digitale</title>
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
            font-size: 0.9rem;
            color: var(--gray-500);
        }

        .current-image {
            max-width: 200px;
            margin-top: 0.5rem;
            border-radius: 4px;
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
            <h1>Modifier le cours</h1>
            <a href="admin-dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Retour au tableau de bord
            </a>
        </div>

        <?php if (!empty($status_message)) echo $status_message; ?>

        <?php if ($course): ?>
        <form action="" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
            
            <div class="form-group">
                <label for="title">Titre du cours</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($course['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description du cours</label>
                <textarea id="description" name="description" required><?php echo htmlspecialchars($course['description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="course_image">Image du cours</label>
                <input type="file" id="course_image" name="course_image" accept="image/*">
                <div class="current-files">
                    Image actuelle :
                    <?php if (!empty($course['image_path']) && file_exists($course['image_path'])): ?>
                        <img src="<?php echo $course['image_path']; ?>" alt="Image actuelle" class="current-image">
                    <?php else: ?>
                        Aucune image
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="course_file">Fichier du cours (PDF)</label>
                <input type="file" id="course_file" name="course_file" accept=".pdf">
                <div class="current-files">
                    Fichier actuel : 
                    <?php if (!empty($course['file_path'])): ?>
                        <a href="<?php echo $course['file_path']; ?>" target="_blank">Voir le PDF</a>
                    <?php else: ?>
                        Aucun fichier
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" name="update_course" class="submit-btn">
                <i class="fas fa-save"></i>
                Enregistrer les modifications
            </button>
        </form>
        <?php else: ?>
            <div class="error">Cours non trouvé.</div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
$conn->close();
?> 