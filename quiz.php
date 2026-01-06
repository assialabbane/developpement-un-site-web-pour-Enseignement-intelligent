<?php
// Connexion à la base de données
include('config.php'); // Assure-toi que ce fichier contient les détails de la connexion à la base de données

// Récupérer les questions depuis la base de données
$query = "SELECT * FROM quiz";
$result = $conn->query($query);
$questions = $result->fetch_all(MYSQLI_ASSOC);
?>

<?php include('header.php'); ?>

<div class="main-content">
    <div class="quiz-container">
        <form action="process_quiz.php" method="POST">
            <?php foreach ($questions as $index => $question): ?>
                <div class="question">
                    <p><?php echo ($index + 1) . ". " . $question['question']; ?></p>
                    <div class="options">
                        <div class="option">
                            <input type="radio" name="q<?php echo $index; ?>" value="a" id="q<?php echo $index; ?>a" required>
                            <label for="q<?php echo $index; ?>a"><?php echo $question['option_a']; ?></label>
                        </div>
                        <div class="option">
                            <input type="radio" name="q<?php echo $index; ?>" value="b" id="q<?php echo $index; ?>b">
                            <label for="q<?php echo $index; ?>b"><?php echo $question['option_b']; ?></label>
                        </div>
                        <div class="option">
                            <input type="radio" name="q<?php echo $index; ?>" value="c" id="q<?php echo $index; ?>c">
                            <label for="q<?php echo $index; ?>c"><?php echo $question['option_c']; ?></label>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="btn">Valider mes réponses</button>
        </form>
    </div>
</div>

<?php include('footer.php'); ?>
