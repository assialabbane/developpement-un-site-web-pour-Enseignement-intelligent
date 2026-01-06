<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure le fichier de configuration pour la base de données
include('config.php');

// Récupérer les questions depuis la base de données
$query = "SELECT * FROM quiz";
$result = $conn->query($query);
$questions = $result->fetch_all(MYSQLI_ASSOC);

$score = 0;
$total_questions = count($questions);

// Vérifier les réponses de l'utilisateur
foreach ($questions as $index => $question) {
    $user_answer = isset($_POST['q' . $index]) ? $_POST['q' . $index] : null;
    $correct_answer = $question['correct_option'];
    
    if ($user_answer === $correct_answer) {
        $score++;
    }
}

// Calculer le pourcentage et le message
$scorePercent = ($score / $total_questions) * 100;

if ($scorePercent >= 80) {
    $scoreMessage = "Excellent ! Vous maîtrisez le sujet !";
    $scoreClass = "score-excellent";
} elseif ($scorePercent >= 60) {
    $scoreMessage = "Bien ! Vous avez de bonnes connaissances.";
    $scoreClass = "score-good";
} elseif ($scorePercent >= 40) {
    $scoreMessage = "Pas mal. Il y a encore de la place pour améliorer vos connaissances.";
    $scoreClass = "score-average";
} else {
    $scoreMessage = "Continuez à apprendre ! Consultez nos cours pour approfondir vos connaissances.";
    $scoreClass = "score-needs-work";
}

// Sauvegarder le score dans la base de données si l'utilisateur est connecté
if (isset($_SESSION['user_id'])) {
    try {
        // Préparation de la requête
        $stmt = $conn->prepare("INSERT INTO quiz_results (user_id, score, date_quiz) VALUES (?, ?, NOW())");
        if ($stmt === false) {
            throw new Exception("Erreur de préparation de la requête : " . $conn->error);
        }
        
        // Liaison des paramètres et exécution
        if (!$stmt->bind_param("ii", $_SESSION['user_id'], $score)) {
            throw new Exception("Erreur de liaison des paramètres : " . $stmt->error);
        }
        
        // Exécution de la requête
        if (!$stmt->execute()) {
            throw new Exception("Erreur d'exécution de la requête : " . $stmt->error);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        // Log l'erreur pour le débogage
        error_log("Erreur lors de l'enregistrement du résultat du quiz : " . $e->getMessage());
    }
} else {
    // Si l'utilisateur n'est pas connecté, on le redirige vers la page de connexion
    header("Location: login.html");
    exit();
        }
        
include('header.php');
?>

<div class="banner quiz-results-banner">
    <h1>Résultats du Quiz</h1>
</div>

<div class="main-content">
    <div class="results-container">
        <div class="score-summary">
            <div class="score-card <?php echo $scoreClass; ?>">
                <div class="score-number"><?php echo $score . '/' . $total_questions; ?></div>
                <div class="score-percent"><?php echo round($scorePercent) . '%'; ?></div>
            </div>
            <div class="score-message <?php echo $scoreClass; ?>">
                <?php echo $scoreMessage; ?>
            </div>
        </div>
        
        <div class="buttons-container">
            <a href="quiz.php" class="btn btn-primary">Reprendre le quiz</a>
            <a href="cours.php" class="btn btn-secondary">Explorer nos cours</a>
        </div>
    </div>
</div>

<style>
.quiz-results-banner {
    background-color: #f8f9fa;
    padding: 2rem 0;
            text-align: center;
    margin-bottom: 2rem;
        }
        
        .results-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 2rem;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .score-summary {
            text-align: center;
    margin-bottom: 2rem;
        }
        
        .score-card {
    display: inline-block;
    padding: 2rem;
    border-radius: 50%;
    width: 150px;
    height: 150px;
    margin-bottom: 1rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.score-number {
    font-size: 2rem;
            font-weight: bold;
    margin-bottom: 0.5rem;
}

.score-percent {
    font-size: 1.5rem;
        }
        
        .score-message {
            font-size: 1.2rem;
    margin: 1rem 0;
        }
        
        .score-excellent {
    background-color: #28a745;
    color: white;
        }
        
        .score-good {
    background-color: #17a2b8;
    color: white;
        }
        
        .score-average {
    background-color: #ffc107;
    color: #343a40;
        }
        
        .score-needs-work {
            background-color: #dc3545;
            color: white;
        }
        
        .buttons-container {
            display: flex;
            justify-content: center;
    gap: 1rem;
    margin-top: 2rem;
        }
        
.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
        }
        
.btn-primary {
    background-color: #007bff;
    color: white;
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
        }
        
.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
        }
        
        @media (max-width: 768px) {
    .results-container {
        padding: 1rem;
    }
    
    .score-card {
        width: 120px;
        height: 120px;
        padding: 1.5rem;
    }
    
    .score-number {
        font-size: 1.5rem;
            }
            
    .score-percent {
        font-size: 1.2rem;
            }
            
            .buttons-container {
                flex-direction: column;
        align-items: center;
            }
            
    .btn {
        width: 100%;
        text-align: center;
        margin-bottom: 0.5rem;
            }
        }
    </style>

<?php include('footer.php'); ?>
