<?php
// Activer l'affichage des erreurs PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'config.php';

// Gestion des erreurs
function handle_error($errno, $errstr, $errfile, $errline) {
    echo "<div class='error'>⚠️ Erreur PHP: $errstr dans $errfile à la ligne $errline</div>";
    return true;
}
set_error_handler('handle_error');

// Gestion des exceptions
function handle_exception($exception) {
    echo "<div class='error'>⚠️ Exception: " . $exception->getMessage() . "<br>" .
         "Fichier: " . $exception->getFile() . ":" . $exception->getLine() . 
         "<br>Trace: " . $exception->getTraceAsString() . "</div>";
}
set_exception_handler('handle_exception');

// Vérification de base de la session
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

// Afficher les informations de session pour le débogage (à retirer plus tard)
try {
    echo "<!--\nSession data:\n";
    print_r($_SESSION);
    echo "\n-->";
} catch (Exception $e) {
    echo "<div class='error'>⚠️ Erreur lors de l'affichage des données de session: " . $e->getMessage() . "</div>";
}

// Vérifier la connexion à la base de données
try {
    if ($conn->connect_error) {
        throw new Exception("Erreur de connexion à la base de données : " . $conn->connect_error);
    }
} catch (Exception $e) {
    echo "<div class='error'>⚠️ " . $e->getMessage() . "</div>";
    exit();
}

// Mettre à jour la structure de la table users pour rendre l'email obligatoire
try {
    $alter_table = "ALTER TABLE users 
                    MODIFY email varchar(100) NOT NULL,
                    ADD CONSTRAINT check_email CHECK (email != '')";
    $conn->query($alter_table);
} catch (Exception $e) {
    // Ignorer les erreurs si la contrainte existe déjà
    echo "<div class='warning'>⚠️ Erreur lors de la mise à jour de la structure de la table: " . $e->getMessage() . "</div>";
}

// Vérifier la structure de la table users
try {
    $check_table = $conn->query("SHOW COLUMNS FROM users");
    $columns = [];
    if ($check_table) {
        while ($col = $check_table->fetch_assoc()) {
            $columns[$col['Field']] = $col['Type'];
        }
    }
} catch (Exception $e) {
    echo "<div class='warning'>⚠️ Erreur lors de la vérification de la structure de la table: " . $e->getMessage() . "</div>";
}

// Débogage de la structure de la table
try {
    $debug_info = [];
    $debug_info['table_structure'] = $columns;
} catch (Exception $e) {
    echo "<div class='warning'>⚠️ Erreur lors du débogage de la structure de la table: " . $e->getMessage() . "</div>";
}

// Récupérer les informations de l'administrateur connecté
try {
    $admin_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ? AND role = 'admin'");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
} catch (Exception $e) {
    echo "<div class='error'>⚠️ Erreur lors de la récupération des informations de l'administrateur: " . $e->getMessage() . "</div>";
    exit();
}

// Vérification de base de la session
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

// Afficher les informations de session pour le débogage (à retirer plus tard)
echo "<!--\nSession data:\n";
print_r($_SESSION);
echo "\n-->";

// Vérifier la connexion à la base de données
if ($conn->connect_error) {
    die("Erreur de connexion à la base de données : " . $conn->connect_error);
}

// Mettre à jour la structure de la table users pour rendre l'email obligatoire
$alter_table = "ALTER TABLE users 
                MODIFY email varchar(100) NOT NULL,
                ADD CONSTRAINT check_email CHECK (email != '')";
try {
    $conn->query($alter_table);
} catch (Exception $e) {
    // Ignorer les erreurs si la contrainte existe déjà
}

// Vérifier la structure de la table users
$check_table = $conn->query("SHOW COLUMNS FROM users");
$columns = [];
if ($check_table) {
    while ($col = $check_table->fetch_assoc()) {
        $columns[$col['Field']] = $col['Type'];
    }
}

// Débogage de la structure de la table
$debug_info = [];
$debug_info['table_structure'] = $columns;

// Récupérer les informations de l'administrateur connecté
$admin_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ? AND role = 'admin'");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Debug des informations de session et de l'utilisateur
error_log("Session ID: " . session_id());
error_log("User ID in session: " . $_SESSION['user_id']);
error_log("User data from DB: " . print_r($user, true));

if (!$user) {
    // Si l'utilisateur n'existe pas dans la base de données
    session_destroy();
    header("Location: login.html");
    exit();
}

// Afficher les informations de débogage en commentaire HTML
echo "<!--\nInformations de débogage:\n";
print_r($debug_info);
echo "\n-->";

// S'assurer que les valeurs ne sont pas nulles
$user['username'] = $user['username'] ?? 'Administrateur';
$user['email'] = $user['email'] ?? 'Email non défini';
$user['created_at'] = $user['created_at'] ?? date('Y-m-d');

// Configuration pour l'upload de fichiers
$target_dir = "uploads/courses/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}
$target_dir_ebooks = "uploads/ebooks/";
if (!file_exists($target_dir_ebooks)) {
    mkdir($target_dir_ebooks, 0777, true);
}   
 // Gestion de l'upload du fichier
$target_dir_tds = "uploads/tds/";
if (!file_exists($target_dir_tds)) {
    mkdir($target_dir_tds, 0777, true);
}



// Messages de statut
$status_message = "";

// Ajouter un cours PDF
if (isset($_POST['add_course'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    // Gestion de l'upload du fichier PDF
    $file_name = basename($_FILES["course_file"]["name"]);
    $target_file = $target_dir . time() . "_" . $file_name;
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Gestion de l'upload de l'image
    $image_path = "";
    if(isset($_FILES["course_image"]) && $_FILES["course_image"]["error"] == 0) {
        $image_name = basename($_FILES["course_image"]["name"]);
        $image_path = $target_dir . "images/" . time() . "_" . $image_name;
        
        // Créer le dossier des images s'il n'existe pas
        if (!file_exists($target_dir . "images/")) {
            mkdir($target_dir . "images/", 0777, true);
        }
        
        // Vérifier que c'est bien une image
        $allowed_extensions = ["jpg", "jpeg", "png", "gif"];
        $image_ext = strtolower(pathinfo($image_path, PATHINFO_EXTENSION));
        
        if (!in_array($image_ext, $allowed_extensions)) {
            $status_message = "<div class='error'>⚠️ Format d'image non valide. Utilisez JPG, JPEG, PNG ou GIF.</div>";
        } else {
            move_uploaded_file($_FILES["course_image"]["tmp_name"], $image_path);
        }
    }
    
    // Vérifier que c'est bien un PDF
    if ($file_type != "pdf") {
        $status_message = "<div class='error'>⚠️ Seuls les fichiers PDF sont acceptés.</div>";
    } else {
        // Upload du fichier
        if (move_uploaded_file($_FILES["course_file"]["tmp_name"], $target_file)) {
            // Insertion dans la base de données
            $stmt = $conn->prepare("INSERT INTO courses (title, description, image_path, file_path) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $title, $description, $image_path, $target_file);
            
            if ($stmt->execute()) {
                $status_message = "<div class='success'>✅ Cours ajouté avec succès.</div>";
            } else {
                $status_message = "<div class='error'>⚠️ Erreur lors de l'ajout du cours: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de l'upload du fichier.</div>";
        }
    }
}

// Ajouter un TD
if (isset($_POST['add_td'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    
    $file_name = basename($_FILES["td_file"]["name"]);
    $target_file = $target_dir_tds . time() . "_" . $file_name;
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Vérifier que c'est bien un PDF
    if ($file_type != "pdf") {
        $status_message = "<div class='error'>⚠️ Seuls les fichiers PDF sont acceptés pour les TDs.</div>";
    } else {
        // Upload du fichier
        if (move_uploaded_file($_FILES["td_file"]["tmp_name"], $target_file)) {
            // Insertion dans la base de données
            $stmt = $conn->prepare("INSERT INTO tds (title, description, file_path) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $title, $description, $target_file);
            
            if ($stmt->execute()) {
                $status_message = "<div class='success'>✅ TD ajouté avec succès.</div>";
            } else {
                $status_message = "<div class='error'>⚠️ Erreur lors de l'ajout du TD: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de l'upload du fichier.</div>";
        }
    }
}

// Supprimer un TD
if (isset($_GET['delete_td'])) {
    $td_id = $_GET['delete_td'];
    
    // Récupérer le chemin du fichier avant de supprimer l'entrée
    $stmt = $conn->prepare("SELECT file_path FROM tds WHERE id = ?");
    $stmt->bind_param("i", $td_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $file_path = $row['file_path'];
        
        // Supprimer l'entrée de la base de données
        $delete_stmt = $conn->prepare("DELETE FROM tds WHERE id = ?");
        $delete_stmt->bind_param("i", $td_id);
        
        if ($delete_stmt->execute()) {
            // Supprimer le fichier physique
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $status_message = "<div class='success'>✅ TD supprimé avec succès.</div>";
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de la suppression du TD.</div>";
        }
        $delete_stmt->close();
    }
    $stmt->close();
}

// Supprimer un cours
if (isset($_GET['delete_course'])) {
    $course_id = $_GET['delete_course'];
    
    // Récupérer le chemin du fichier avant de supprimer l'entrée
    $stmt = $conn->prepare("SELECT file_path FROM courses WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $file_path = $row['file_path'];
        
        // Supprimer l'entrée de la base de données
        $delete_stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
        $delete_stmt->bind_param("i", $course_id);
        
        if ($delete_stmt->execute()) {
            // Supprimer le fichier physique
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $status_message = "<div class='success'>✅ Cours supprimé avec succès.</div>";
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de la suppression du cours.</div>";
        }
        $delete_stmt->close();
    }
    $stmt->close();
}

// Ajouter une vidéo
if (isset($_POST['add_video'])) {
    $title = $_POST['title'];
    $url = $_POST['url'];
    
    $stmt = $conn->prepare("INSERT INTO videos (title, url) VALUES (?, ?)");
    $stmt->bind_param("ss", $title, $url);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ Vidéo ajoutée avec succès.</div>";
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de l'ajout de la vidéo.</div>";
    }
    $stmt->close();
}

// Supprimer une vidéo
if (isset($_GET['delete_video'])) {
    $video_id = $_GET['delete_video'];
    
    $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->bind_param("i", $video_id);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ Vidéo supprimée avec succès.</div>";
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la suppression de la vidéo.</div>";
    }
    $stmt->close();
}

// Ajouter une question de quiz
if (isset($_POST['add_question'])) {
    $question = $_POST['question'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $correct_option = $_POST['correct_option'];
    
    $stmt = $conn->prepare("INSERT INTO quiz (question, option_a, option_b, option_c, correct_option) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $question, $option_a, $option_b, $option_c, $correct_option);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ Question ajoutée avec succès.</div>";
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de l'ajout de la question: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Supprimer une question de quiz
if (isset($_GET['delete_question'])) {
    $question_id = $_GET['delete_question'];
    
    $stmt = $conn->prepare("DELETE FROM quiz WHERE id = ?");
    $stmt->bind_param("i", $question_id);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ Question supprimée avec succès.</div>";
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la suppression de la question.</div>";
    }
    $stmt->close();
}
// Ajouter un e-book
if (isset($_POST['add_ebook'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $pages = $_POST['pages'];
    $size = $_POST['size'];
    
    // Gestion de l'upload du fichier PDF
    $file_name = basename($_FILES["ebook_file"]["name"]);
    $target_file = $target_dir_ebooks . time() . "_" . $file_name;
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Traitement de la miniature
    $thumbnail_path = "";
    if(isset($_FILES["ebook_thumbnail"]) && $_FILES["ebook_thumbnail"]["error"] == 0) {
        $thumbnail_name = basename($_FILES["ebook_thumbnail"]["name"]);
        $thumbnail_path = $target_dir_ebooks . "thumbnails/" . time() . "_" . $thumbnail_name;
        
        // Créer le dossier des miniatures s'il n'existe pas
        if (!file_exists($target_dir_ebooks . "thumbnails/")) {
            mkdir($target_dir_ebooks . "thumbnails/", 0777, true);
        }
        
        // Vérifier que c'est bien une image
        $allowed_extensions = ["jpg", "jpeg", "png", "gif"];
        $thumb_ext = strtolower(pathinfo($thumbnail_path, PATHINFO_EXTENSION));
        
        if (!in_array($thumb_ext, $allowed_extensions)) {
            $status_message = "<div class='error'>⚠️ Format d'image non valide. Utilisez JPG, JPEG, PNG ou GIF.</div>";
        } else {
            move_uploaded_file($_FILES["ebook_thumbnail"]["tmp_name"], $thumbnail_path);
        }
    }
    
    // Vérifier que c'est bien un PDF
    if ($file_type != "pdf") {
        $status_message = "<div class='error'>⚠️ Seuls les fichiers PDF sont acceptés pour les e-books.</div>";
    } else {
        // Upload du fichier
        if (move_uploaded_file($_FILES["ebook_file"]["tmp_name"], $target_file)) {
            // Insertion dans la base de données
            $stmt = $conn->prepare("INSERT INTO ebooks (title, description, file_path, thumbnail_path, pages, size, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssssss", $title, $description, $target_file, $thumbnail_path, $pages, $size);
            
            if ($stmt->execute()) {
                $status_message = "<div class='success'>✅ E-book ajouté avec succès.</div>";
            } else {
                $status_message = "<div class='error'>⚠️ Erreur lors de l'ajout de l'e-book: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de l'upload du fichier.</div>";
        }
    }
}

// Supprimer un e-book
if (isset($_GET['delete_ebook'])) {
    $ebook_id = $_GET['delete_ebook'];
    
    // Récupérer les chemins des fichiers avant de supprimer l'entrée
    $stmt = $conn->prepare("SELECT file_path, thumbnail_path FROM ebooks WHERE id = ?");
    $stmt->bind_param("i", $ebook_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $file_path = $row['file_path'];
        $thumbnail_path = $row['thumbnail_path'];
        
        // Supprimer l'entrée de la base de données
        $delete_stmt = $conn->prepare("DELETE FROM ebooks WHERE id = ?");
        $delete_stmt->bind_param("i", $ebook_id);
        
        if ($delete_stmt->execute()) {
            // Supprimer les fichiers physiques
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            if (!empty($thumbnail_path) && file_exists($thumbnail_path)) {
                unlink($thumbnail_path);
            }
            $status_message = "<div class='success'>✅ E-book supprimé avec succès.</div>";
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de la suppression de l'e-book.</div>";
        }
        $delete_stmt->close();
    }
    $stmt->close();
}


// Récupérer les cours pour affichage
$course_result = $conn->query("SELECT * FROM courses ORDER BY created_at DESC");

// Récupérer les vidéos pour affichage
$video_result = $conn->query("SELECT * FROM videos");

// Récupérer les questions de quiz pour affichage
$quiz_result = $conn->query("SELECT * FROM quiz");

$ebooks_result = $conn->query("SELECT * FROM ebooks ORDER BY created_at DESC");
// Récupérer les TDs pour affichage
$tds_result = $conn->query("SELECT * FROM tds ORDER BY created_at DESC");

// Récupérer les résultats des quiz avec les emails et usernames des utilisateurs
$quiz_results_query = "SELECT qr.*, u.email as user_email, u.username, 
                             DATE_FORMAT(qr.date_quiz, '%d/%m/%Y %H:%i') as formatted_date
                      FROM quiz_results qr 
                      LEFT JOIN users u ON qr.user_id = u.id 
                      ORDER BY qr.date_quiz DESC";
$quiz_results = $conn->query($quiz_results_query);

// Récupérer la liste des utilisateurs
$users_query = "SELECT id, username, email, role FROM users ORDER BY id DESC";
$users_result = $conn->query($users_query);

// Traitement de l'ajout d'un utilisateur
if (isset($_POST['add_user'])) {
    // Vérifier que tous les champs requis sont présents
    if (!isset($_POST['username']) || !isset($_POST['email']) || !isset($_POST['password']) || !isset($_POST['role'])) {
        $_SESSION['status_message'] = "<div class='error'>⚠️ Tous les champs sont requis.</div>";
        header("Location: admin-dashboard.php");
        exit;
    }

    // Sanitiser les entrées
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    // Vérifier que le mot de passe n'est pas vide
    if (empty($password)) {
        $_SESSION['status_message'] = "<div class='error'>⚠️ Le mot de passe ne peut pas être vide.</div>";
        header("Location: admin-dashboard.php");
        exit;
    }

    // Vérifier que l'email est valide
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['status_message'] = "<div class='error'>⚠️ L'adresse email n'est pas valide.</div>";
        header("Location: admin-dashboard.php");
        exit;
    }

    // Vérifier que le rôle est valide
    if (!in_array($role, ['user', 'admin'])) {
        $_SESSION['status_message'] = "<div class='error'>⚠️ Rôle invalide.</div>";
        header("Location: admin-dashboard.php");
        exit;
    }

    // Vérifier si l'utilisateur existe déjà
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['status_message'] = "<div class='error'>⚠️ Un utilisateur avec cette adresse email existe déjà.</div>";
        header("Location: admin-dashboard.php");
        exit;
    }

    // Hasher le mot de passe
    $hashed_password = hash('sha256', $password);

    // Insérer l'utilisateur
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
    
    if ($stmt->execute()) {
        $_SESSION['status_message'] = "<div class='success'>✅ Utilisateur ajouté avec succès.</div>";
    } else {
        $_SESSION['status_message'] = "<div class='error'>⚠️ Erreur lors de l'ajout de l'utilisateur: " . $stmt->error . "</div>";
    }
    
    // Redirection après le traitement
    header("Location: admin-dashboard.php");
    exit;
}

// Traitement de la modification d'un utilisateur
if (isset($_POST['edit_user'])) {
    $user_id = $_POST['user_id'];
    $email = $_POST['email'];
    $role = $_POST['role'];

    $stmt = $conn->prepare("UPDATE users SET email = ?, role = ? WHERE id = ?");
    $stmt->bind_param("ssi", $email, $role, $user_id);
    
    if ($stmt->execute()) {
        $status_message = "<div class='success'>✅ Utilisateur modifié avec succès.</div>";
    } else {
        $status_message = "<div class='error'>⚠️ Erreur lors de la modification de l'utilisateur.</div>";
    }
}

// Traitement de la suppression d'un utilisateur
if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    
    if ($user_id != $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $status_message = "<div class='success'>✅ Utilisateur supprimé avec succès.</div>";
        } else {
            $status_message = "<div class='error'>⚠️ Erreur lors de la suppression de l'utilisateur.</div>";
        }
    } else {
        $status_message = "<div class='error'>⚠️ Vous ne pouvez pas supprimer votre propre compte.</div>";
    }
}

// Traitement de la mise à jour du profil admin
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_email'])) {
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $status_message = "<div class='alert alert-error'>Veuillez remplir le champ email.</div>";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $status_message = "<div class='alert alert-error'>Adresse email invalide.</div>";
        } else {
            $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
            $stmt = $conn->prepare($check_email);
            $stmt->bind_param("si", $email, $_SESSION['user_id']);
            $stmt->execute();
            $email_result = $stmt->get_result();
            
            if ($email_result->num_rows > 0) {
                $status_message = "<div class='alert alert-error'>Cette adresse email est déjà utilisée.</div>";
            } else {
                $update_query = "UPDATE users SET email = ? WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("si", $email, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $status_message = "<div class='alert alert-success'>Email mis à jour avec succès!</div>";
                    $_SESSION['email'] = $email;
                } else {
                    $status_message = "<div class='alert alert-error'>Erreur lors de la mise à jour de l'email.</div>";
                }
            }
        }
    }
    
    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Récupérer le mot de passe actuel de l'admin
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        
        if (hash("sha256", $current_password) !== $user_data['password']) {
            $status_message = "<div class='alert alert-error'>Le mot de passe actuel est incorrect.</div>";
        } elseif (strlen($new_password) < 8) {
            $status_message = "<div class='alert alert-error'>Le nouveau mot de passe doit contenir au moins 8 caractères.</div>";
        } elseif ($new_password !== $confirm_password) {
            $status_message = "<div class='alert alert-error'>Les nouveaux mots de passe ne correspondent pas.</div>";
        } else {
            $hashed_password = hash("sha256", $new_password);
            $update_query = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $status_message = "<div class='alert alert-success'>Mot de passe mis à jour avec succès!</div>";
            } else {
                $status_message = "<div class='alert alert-error'>Erreur lors de la mise à jour du mot de passe.</div>";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord administrateur - Culture Digitale</title>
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
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--gray-50);
            color: var(--dark);
            min-height: 100vh;
            display: flex;
        }

        .sidebar {
            width: 250px;
            background-color: var(--dark);
            color: white;
            padding: 2rem;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            transition: width 0.3s ease;
        }

        .sidebar-header {
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .sidebar-header h2 {
            font-size: 1.2rem;
            color: white;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            color: var(--gray-300);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease, transform 0.3s ease;
            gap: 1rem;
            position: relative;
            overflow: hidden;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background-color: white;
            padding: 1rem 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .logout-btn {
            background-color: var(--danger);
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background-color: #d32f2f;
        }

        .dashboard-cards {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card {
            background-color: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: none;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }

        .card.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        .section-content {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .form-section {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .form-section h3 {
            margin-bottom: 15px;
            color: var(--dark);
        }

        .input-group {
            margin-bottom: 15px;
        }

        .input-group input,
        .input-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid var(--gray-200);
            border-radius: 4px;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-primary {
            background-color: var(--primary);
        }

        .btn-danger {
            background-color: var(--danger);
        }

        .btn:hover {
            opacity: 0.9;
        }

        .status-message {
            margin: 1rem;
            padding: 1rem;
            border-radius: 8px;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .list-section {
            background-color: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .card-title {
            font-size: 1.1rem;
            color: var(--dark);
            margin: 0;
        }

        .success {
            background-color: var(--success);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            margin: 1rem 0;
        }

        .error {
            background-color: var(--danger);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            margin: 1rem 0;
        }

        form {
            display: grid;
            gap: 1rem;
            max-width: 800px;
            margin: 0 auto;
        }

        input[type="text"],
        input[type="file"],
        textarea,
        select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            font-family: inherit;
        }

        button[type="submit"] {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        button[type="submit"]:hover {
            background-color: #3451c6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        th {
            background-color: var(--primary);
            color: white;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .delete-btn {
            background-color: var(--danger);
            color: white;
            padding: 0.5rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            width: 35px;
            height: 35px;
        }

        .delete-btn:hover {
            background-color: #ff0000;
            transform: scale(1.05);
        }

        .delete-btn i {
            font-size: 1rem;
        }

        /* Ajout de styles pour les inputs de fichiers */
        .file-inputs {
            display: grid;
            gap: 1rem;
        }
        
        .input-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .input-group label {
            font-weight: 500;
            color: var(--gray-700);
        }

        .input-group small {
            color: var(--gray-500);
            font-size: 0.8rem;
        }
        
        .input-group input[type="text"],
        .input-group input[type="number"],
        .input-group textarea {
            padding: 0.8rem;
            border: 1px solid var(--gray-300);
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .input-group input[type="file"] {
            padding: 0.5rem;
            border: 1px dashed var(--gray-300);
            border-radius: 8px;
            background-color: var(--gray-100);
        }

        .submit-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background-color: #3451c6;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .edit-btn {
            background-color: var(--primary);
            color: white;
            padding: 0.5rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            width: 35px;
            height: 35px;
        }

        .edit-btn:hover {
            background-color: #3451c6;
            transform: scale(1.05);
        }

        .edit-btn i {
            font-size: 1rem;
        }

        /* Styles pour le tableau des résultats de quiz */
        #quiz-results table {
            background-color: white;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
            width: 100%;
            margin-top: 1rem;
        }

        #quiz-results th {
            background-color: var(--primary);
            color: white;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            padding: 1rem;
        }

        #quiz-results td {
            padding: 1rem;
            font-size: 0.95rem;
            color: var(--gray-700);
            border-bottom: 1px solid var(--gray-200);
        }

        #quiz-results tr:hover {
            background-color: var(--gray-100);
        }

        /* Styles pour les différents niveaux de score */
        .excellent-score {
            color: #28a745 !important;
            font-weight: bold;
        }

        .good-score {
            color: #17a2b8 !important;
            font-weight: bold;
        }

        .average-score {
            color: #ffc107 !important;
            font-weight: bold;
        }

        .poor-score {
            color: #dc3545 !important;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            #quiz-results table {
                font-size: 0.9rem;
            }

            #quiz-results th,
            #quiz-results td {
                padding: 0.75rem;
            }
        }

        /* Styles pour la gestion des utilisateurs */
        .inline-form {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .inline-input {
            padding: 0.5rem;
            border: 1px solid var(--gray-200);
            border-radius: 4px;
            font-size: 0.9rem;
            width: auto;
            min-width: 200px;
        }

        .inline-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.1);
        }

        select.inline-input {
            min-width: 120px;
            background-color: white;
        }

        .save-btn {
            background-color: var(--success);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            transition: all 0.3s ease;
        }

        .save-btn:hover {
            background-color: #2a8c3a;
            transform: scale(1.05);
        }

        .reset-password-btn {
            background-color: var(--warning);
            color: white;
            padding: 0.5rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            width: 35px;
            height: 35px;
            transition: all 0.3s ease;
        }

        .reset-password-btn:hover {
            background-color: #e6a800;
            transform: scale(1.05);
        }

        /* Amélioration du style général */
        .card {
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            border-bottom: 1px solid var(--gray-200);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .nav-link {
            position: relative;
            overflow: hidden;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background-color: white;
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .nav-link.active::after {
            width: 100%;
        }

        /* Animation pour les messages de statut */
        .success, .error {
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Style amélioré pour les tableaux */
        table {
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }

        th {
            background-color: var(--primary);
            color: white;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        tr:nth-child(even) {
            background-color: var(--gray-100);
        }

        tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }

        /* Style amélioré pour les boutons */
        button[type="submit"],
        .action-btn {
            position: relative;
            overflow: hidden;
        }

        button[type="submit"]::after,
        .action-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.3s ease, height 0.3s ease;
        }

        button[type="submit"]:hover::after,
        .action-btn:hover::after {
            width: 200%;
            height: 200%;
        }

        /* Styles pour le profil admin */
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            padding: 2rem;
            background: linear-gradient(135deg, var(--primary), #2a4073);
            border-radius: 12px;
            color: white;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }

        .profile-info h2 {
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }

        .profile-info p {
            margin: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
        }

        .profile-forms {
            padding: 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .form-section h3 {
            margin-bottom: 1rem;
            color: var(--dark);
            font-size: 1.2rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--gray-700);
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.1);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background-color: var(--success);
            color: white;
        }

        .alert-error {
            background-color: var(--danger);
            color: white;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: #3651d1;
            transform: translateY(-2px);
        }
    </style>
</head>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gérer les clics sur les liens de navigation
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const sectionId = this.getAttribute('data-section');
            
            // Désactiver toutes les sections et les liens
            document.querySelectorAll('.card').forEach(card => {
                card.classList.remove('active');
            });
            document.querySelectorAll('.nav-link').forEach(navLink => {
                navLink.classList.remove('active');
            });
            
            // Activer la section et le lien cliqués
            const section = document.getElementById(sectionId);
            if (section) {
                section.classList.add('active');
                this.classList.add('active');
            }
        });
    });
});
</script>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-graduation-cap fa-2x"></i>
            <h2>Culture Digitale</h2>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="#" data-section="admin-profile" class="nav-link">
                    <i class="fas fa-user-shield"></i>
                    <span>Mon Profil</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="users" class="nav-link">
                    <i class="fas fa-users"></i>
                    <span>Utilisateurs</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="courses" class="nav-link">
                    <i class="fas fa-book"></i>
                    <span>Cours</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="videos" class="nav-link">
                    <i class="fas fa-video"></i>
                    <span>Vidéos</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="quiz" class="nav-link">
                    <i class="fas fa-question-circle"></i>
                    <span>Quiz</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="quiz-results" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    <span>Résultats Quiz</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="ebooks" class="nav-link">
                    <i class="fas fa-file-pdf"></i>
                    <span>E-books</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" data-section="tds" class="nav-link">
                    <i class="fas fa-tasks"></i>
                    <span>TDs</span>
                </a>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="header">
            <h1>Tableau de bord administrateur</h1>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                Déconnexion
            </a>
        </div>
        
        <!-- Messages de statut -->
        <?php if (isset($_SESSION['status_message'])): ?>
            <div class="status-message">
                <?php 
                echo $_SESSION['status_message'];
                unset($_SESSION['status_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($status_message)) echo $status_message; ?>

        <div class="dashboard-cards">
            <!-- Section Cours -->
            <div class="card active" id="courses">
                <div class="card-header">
                    <h2 class="card-title">Gestion des cours</h2>
                </div>
                <div class="section-content">
                    <div class="form-section">
                        <h3>Ajouter un nouveau cours</h3>
                        <form action="" method="post" enctype="multipart/form-data">
                            <input type="text" name="title" placeholder="Titre du cours" required>
                            <textarea name="description" placeholder="Description du cours" required></textarea>
                            <div class="file-inputs">
                                <div class="input-group">
                                    <label>Image du cours (JPG, PNG, GIF)</label>
                                    <input type="file" name="course_image" accept="image/*">
                                </div>
                                <div class="input-group">
                                    <label>Fichier du cours (PDF)</label>
                                    <input type="file" name="course_file" accept=".pdf" required>
                                </div>
                            </div>
                            <button type="submit" name="add_course">Ajouter le cours</button>
                        </form>
                    </div>
                    <div class="list-section">
                        <h3>Liste des cours</h3>
                        <table>
                            <tr>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Image</th>
                                <th>Fichier</th>
                                <th>Date d'ajout</th>
                                <th>Actions</th>
                            </tr>
                            <?php 
                            if ($course_result->num_rows > 0) {
                                while ($row = $course_result->fetch_assoc()) { 
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($row['description'], 0, 100)) . (strlen($row['description']) > 100 ? '...' : ''); ?></td>
                                    <td>
                                        <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                                            <img src="<?php echo $row['image_path']; ?>" alt="Image du cours" style="max-height: 50px;">
                                        <?php else: ?>
                                            <span>Pas d'image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a href="<?php echo $row['file_path']; ?>" target="_blank">Voir PDF</a></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-course.php?id=<?php echo $row['id']; ?>" class="edit-btn">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin-dashboard.php?delete_course=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce cours?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='6' style='text-align:center;'>Aucun cours disponible</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Vidéos -->
            <div class="card" id="videos">
                <div class="card-header">
                    <h2 class="card-title">Gestion des vidéos</h2>
                </div>
                <div class="section-content">
                    <div class="form-section">
                        <h3>Ajouter une nouvelle vidéo</h3>
                        <form action="" method="post">
                            <input type="text" name="title" placeholder="Titre de la vidéo" required>
                            <input type="text" name="url" placeholder="URL de la vidéo" required>
                            <button type="submit" name="add_video">Ajouter la vidéo</button>
                        </form>
                    </div>
                    <div class="list-section">
                        <h3>Liste des vidéos</h3>
                        <table>
                            <tr>
                                <th>Titre</th>
                                <th>URL</th>
                                <th>Actions</th>
                            </tr>
                            <?php 
                            if ($video_result->num_rows > 0) {
                                while ($row = $video_result->fetch_assoc()) { 
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td>
                                        <?php
                                        // Extraire l'ID de la vidéo YouTube à partir de l'URL
                                        if (preg_match('/(?:youtube\\.com\/watch\\?v=|youtu\\.be\/)([^\\&\\?\/]+)/', $row['url'], $matches)) {
                                            $youtube_id = $matches[1];
                                            echo '<iframe width="200" height="113" src="https://www.youtube.com/embed/' . htmlspecialchars($youtube_id) . '" frameborder="0" allowfullscreen></iframe>';
                                        } else {
                                            // Si ce n'est pas une URL YouTube, afficher le lien brut
                                            echo '<a href="' . htmlspecialchars($row['url']) . '" target="_blank">Voir Vidéo</a>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-video.php?id=<?php echo $row['id']; ?>" class="edit-btn">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin-dashboard.php?delete_video=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette vidéo?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='3' style='text-align:center;'>Aucune vidéo disponible</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Quiz -->
            <div class="card" id="quiz">
                <div class="card-header">
                    <h2 class="card-title">Gestion des quiz</h2>
                </div>
                <div class="section-content">
                    <div class="form-section">
                        <h3>Ajouter une nouvelle question</h3>
                        <form action="" method="post">
                            <input type="text" name="question" placeholder="Question" required>
                            <input type="text" name="option_a" placeholder="Option A" required>
                            <input type="text" name="option_b" placeholder="Option B" required>
                            <input type="text" name="option_c" placeholder="Option C" required>
                            <select name="correct_option" required>
                                <option value="">Sélectionner la bonne réponse</option>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                            </select>
                            <button type="submit" name="add_question">Ajouter la question</button>
                        </form>
                    </div>
                    <div class="list-section">
                        <h3>Liste des questions</h3>
                        <table>
                            <tr>
                                <th>Question</th>
                                <th>Option A</th>
                                <th>Option B</th>
                                <th>Option C</th>
                                <th>Réponse correcte</th>
                                <th>Actions</th>
                            </tr>
                            <?php 
                            if ($quiz_result->num_rows > 0) {
                                while ($row = $quiz_result->fetch_assoc()) { 
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['question']); ?></td>
                                    <td><?php echo htmlspecialchars($row['option_a']); ?></td>
                                    <td><?php echo htmlspecialchars($row['option_b']); ?></td>
                                    <td><?php echo htmlspecialchars($row['option_c']); ?></td>
                                    <td><?php echo strtoupper($row['correct_option']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-quiz.php?id=<?php echo $row['id']; ?>" class="edit-btn">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin-dashboard.php?delete_question=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette question?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='6' style='text-align:center;'>Aucune question disponible</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Résultats des Quiz -->
            <div class="card" id="quiz-results">
                <div class="card-header">
                    <h2 class="card-title">Résultats des Quiz</h2>
                </div>
                <div class="section-content">
                    <div class="list-section">
                        <table>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Score</th>
                                <th>Date du quiz</th>
                            </tr>
                            <?php 
                            if ($quiz_results && $quiz_results->num_rows > 0) {
                                while ($row = $quiz_results->fetch_assoc()) { 
                                    // Calculer la classe CSS en fonction du score
                                    $scoreClass = '';
                                    if ($row['score'] >= 8) {
                                        $scoreClass = 'excellent-score';
                                    } elseif ($row['score'] >= 6) {
                                        $scoreClass = 'good-score';
                                    } elseif ($row['score'] >= 4) {
                                        $scoreClass = 'average-score';
                                    } else {
                                        $scoreClass = 'poor-score';
                                    }
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_email']); ?></td>
                                    <td class="<?php echo $scoreClass; ?>"><?php echo $row['score']; ?></td>
                                    <td><?php echo $row['formatted_date']; ?></td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center;'>Aucun résultat disponible</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section E-books -->
            <div class="card" id="ebooks">
                <div class="card-header">
                    <h2 class="card-title">Gestion des e-books</h2>
                </div>
                <div class="section-content">
                    <div class="form-section">
                        <h3>Ajouter un nouvel e-book</h3>
                        <form action="" method="post" enctype="multipart/form-data">
                            <div class="input-group">
                                <label for="title">Titre de l'e-book</label>
                                <input type="text" id="title" name="title" required>
                            </div>
                            
                            <div class="input-group">
                                <label for="description">Description de l'e-book</label>
                                <textarea id="description" name="description" rows="4" required></textarea>
                            </div>
                            
                            <div class="input-group">
                                <label for="pages">Nombre de pages</label>
                                <input type="number" id="pages" name="pages" min="1" required>
                            </div>
                            
                            <div class="input-group">
                                <label for="size">Taille du fichier (ex: 2.5 MB)</label>
                                <input type="text" id="size" name="size" placeholder="ex: 2.5 MB" required>
                            </div>
                            
                            <div class="input-group">
                                <label for="ebook_file">Fichier PDF de l'e-book</label>
                                <input type="file" id="ebook_file" name="ebook_file" accept=".pdf" required>
                                <small>Format accepté : PDF uniquement</small>
                            </div>
                            
                            <div class="input-group">
                                <label for="ebook_thumbnail">Image de couverture</label>
                                <input type="file" id="ebook_thumbnail" name="ebook_thumbnail" accept="image/*">
                                <small>Formats acceptés : JPG, PNG, GIF</small>
                            </div>
                            
                            <button type="submit" name="add_ebook" class="submit-btn">
                                <i class="fas fa-plus"></i> Ajouter l'e-book
                            </button>
                        </form>
                    </div>
                    <div class="list-section">
                        <h3>Liste des e-books</h3>
                        <table>
                            <tr>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Pages</th>
                                <th>Taille</th>
                                <th>Fichier</th>
                                <th>Date d'ajout</th>
                                <th>Actions</th>
                            </tr>
                            <?php 
                            if ($ebooks_result->num_rows > 0) {
                                while ($row = $ebooks_result->fetch_assoc()) { 
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($row['description'], 0, 100)) . (strlen($row['description']) > 100 ? '...' : ''); ?></td>
                                    <td><?php echo $row['pages']; ?></td>
                                    <td><?php echo htmlspecialchars($row['size']); ?></td>
                                    <td><a href="<?php echo $row['file_path']; ?>" target="_blank">Voir PDF</a></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-ebook.php?id=<?php echo $row['id']; ?>" class="edit-btn">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin-dashboard.php?delete_ebook=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet e-book?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='7' style='text-align:center;'>Aucun e-book disponible</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section TDs -->
            <div class="card" id="tds">
                <div class="card-header">
                    <h2 class="card-title">Gestion des TDs</h2>
                </div>
                <div class="section-content">
                    <div class="form-section">
                        <h3>Ajouter un nouveau TD</h3>
                        <form action="" method="post" enctype="multipart/form-data">
                            <input type="text" name="title" placeholder="Titre du TD" required>
                            <textarea name="description" placeholder="Description du TD" required></textarea>
                            <input type="file" name="td_file" accept=".pdf" required>
                            <button type="submit" name="add_td">Ajouter le TD</button>
                        </form>
                    </div>
                    <div class="list-section">
                        <h3>Liste des TDs</h3>
                        <table>
                            <tr>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Fichier</th>
                                <th>Date d'ajout</th>
                                <th>Actions</th>
                            </tr>
                            <?php 
                            if ($tds_result->num_rows > 0) {
                                while ($row = $tds_result->fetch_assoc()) { 
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($row['description'], 0, 100)) . (strlen($row['description']) > 100 ? '...' : ''); ?></td>
                                    <td><a href="<?php echo $row['file_path']; ?>" target="_blank">Voir PDF</a></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-td.php?id=<?php echo $row['id']; ?>" class="edit-btn">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin-dashboard.php?delete_td=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce TD?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align:center;'>Aucun TD disponible</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Gestion des Utilisateurs -->
            <div class="card" id="users">
                <div class="card-header">
                    <h2 class="card-title">Gestion des Utilisateurs</h2>
                </div>
                <div class="section-content">
                    <!-- Formulaire d'ajout d'utilisateur -->
                    <div class="form-section">
                        <h3>Ajouter un utilisateur</h3>
                        <form action="" method="post" class="add-user-form">
                            <div class="input-group">
                                <label for="username">Nom d'utilisateur</label>
                                <input type="text" id="username" name="username" placeholder="Nom d'utilisateur" required>
                            </div>
                            <div class="input-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" placeholder="Email" required 
                                       pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" 
                                       title="Veuillez entrer une adresse email valide">
                            </div>
                            <div class="input-group">
                                <label for="password">Mot de passe</label>
                                <input type="password" id="password" name="password" placeholder="Mot de passe" required 
                                       minlength="8" title="Le mot de passe doit contenir au moins 8 caractères">
                            </div>
                            <div class="input-group">
                                <label for="role">Rôle</label>
                                <select id="role" name="role" required>
                                    <option value="user">Utilisateur</option>
                                    <option value="admin">Administrateur</option>
                                </select>
                            </div>
                            <button type="submit" name="add_user" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Ajouter
                            </button>
                        </form>
                    </div>

                    <!-- Liste des utilisateurs -->
                    <div class="list-section">
                        <h3>Liste des utilisateurs</h3>
                        <table>
                            <tr>
                                <th>Nom d'utilisateur</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Actions</th>
                            </tr>
                            <?php 
                            if ($users_result && $users_result->num_rows > 0) {
                                while ($user = $users_result->fetch_assoc()) { 
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td>
                                        <form method="post" action="" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                            <select name="role">
                                                <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Utilisateur</option>
                                                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrateur</option>
                                            </select>
                                            <button type="submit" name="edit_user" class="btn btn-primary">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td><?php echo $user['role'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?></td>
                                    <td>
                                        <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                        <a href="?delete_user=<?php echo $user['id']; ?>" class="btn btn-danger" 
                                           onclick="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center;'>Aucun utilisateur trouvé</td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Profil Admin -->
            <div class="card" id="admin-profile">
                <div class="card-header">
                    <h2>Mon Profil Administrateur</h2>
                </div>
                <div class="card-body">
                    <?php if (isset($status_message)) echo $status_message; ?>

                    <div class="profile-container">
                        <div class="profile-header">
                            <div class="profile-avatar">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="profile-info">
                                <h2><?php echo htmlspecialchars($_SESSION['username']); ?></h2>
                                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                                <p><i class="fas fa-user-tag"></i> <?php echo $_SESSION['role'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?></p>
                                <p><i class="fas fa-calendar-alt"></i> Membre depuis le <?php 
                                    echo isset($_SESSION['created_at']) ? date('d/m/Y', strtotime($_SESSION['created_at'])) : date('d/m/Y'); 
                                ?></p>
                            </div>
                        </div>

                        <div class="profile-forms">
                            <div class="form-section">
                                <h3>Modifier l'email</h3>
                                <form method="POST" class="profile-form">
                                    <div class="form-group">
                                        <label for="email">Nouvel email :</label>
                                        <input type="email" id="email" name="email" required 
                                               placeholder="Entrez votre nouvel email"
                                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                                    </div>
                                    <button type="submit" name="update_email" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Mettre à jour l'email
                                    </button>
                                </form>
                            </div>

                            <div class="form-section">
                                <h3>Modifier le mot de passe</h3>
                                <form method="POST" class="profile-form">
                                    <div class="form-group">
                                        <label for="current_password">Mot de passe actuel :</label>
                                        <input type="password" id="current_password" name="current_password" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="new_password">Nouveau mot de passe :</label>
                                        <input type="password" id="new_password" name="new_password" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password">Confirmer le mot de passe :</label>
                                        <input type="password" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    <button type="submit" name="update_password" class="btn btn-primary">
                                        <i class="fas fa-key"></i> Mettre à jour le mot de passe
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>

<?php
$conn->close();
?>