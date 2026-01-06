<?php
include 'config.php';

// Récupérer les vidéos depuis la base de données
$video_result = $conn->query("SELECT * FROM videos");

// Inclusion du header
include 'header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="section-title">
            <h2>Liste des Vidéos</h2>
        </div>

        <div class="video-grid">
            <?php
            if ($video_result->num_rows > 0) {
                while ($row = $video_result->fetch_assoc()) {
                    $url = $row['url'];
                    echo "<div class='video-card'>";
                    echo "<div class='video-content'>";
                    // Extraire l'ID de la vidéo YouTube à partir de l'URL
                    if (preg_match('/(?:youtube\\.com\/watch\\?v=|youtu\\.be\/)([^\\&\\?\/]+)/', $url, $matches)) {
                        $youtube_id = $matches[1];
                        echo "<div class='video-container'>";
                        echo "<iframe width='300' height='169' src='https://www.youtube.com/embed/" . htmlspecialchars($youtube_id) . "' frameborder='0' allowfullscreen></iframe>";
                        echo "</div>";
                    } else {
                        echo "<a href='" . htmlspecialchars($url) . "' class='btn' target='_blank'>Voir la vidéo</a>";
                    }
                    echo "<h2 class='video-title'>" . htmlspecialchars($row['title']) . "</h2>";
                    echo "</div>";
                    echo "</div>";
                }
            } else {
                echo "<div class='no-content'><p>Aucune vidéo disponible.</p></div>";
            }
            ?>
        </div>
    </div>
</div>

<?php
$conn->close();
include 'footer.php';
?>
