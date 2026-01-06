<?php
include 'config.php';

// Récupérer tous les ebooks
$ebooks_result = $conn->query("SELECT * FROM ebooks ORDER BY created_at DESC");

// Inclusion du header
include 'header.php';
?>

<main class="main-content">
    <style>
.main-content {
    padding: 40px 20px;
    max-width: 1200px;
    margin: auto;
}

.section-title h1 {
    text-align: center;
    font-size: 2.5rem;
    margin-bottom: 40px;
    color: #333;
}

.pdf-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 30px;
}

.pdf-item {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: transform 0.2s ease;
}

.pdf-item:hover {
    transform: translateY(-5px);
}

.pdf-thumbnail {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 200px;
    background-color: #f9f9f9;
}

.pdf-thumbnail img {
    max-height: 100%;
    max-width: 100%;
    object-fit: contain;
}

.pdf-info {
    padding: 20px;
}

.pdf-title {
    font-size: 1.2rem;
    margin-bottom: 10px;
    color: #1a1a1a;
}

.pdf-description {
    font-size: 0.95rem;
    color: #555;
    margin-bottom: 15px;
    height: 60px;
    overflow: hidden;
}

.pdf-download {
    display: inline-block;
    background: #007bff;
    color: #fff;
    padding: 8px 14px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
    transition: background 0.2s ease;
}

.pdf-download:hover {
    background: #0056b3;
}

.pdf-meta {
    margin-top: 15px;
    font-size: 0.85rem;
    color: #888;
    display: flex;
    justify-content: space-between;
}

</style>

    <div class="section-title">
        <h1>Bibliothèque d'E-books</h1>
    </div>

    <div class="pdf-grid">
        <?php 
        if ($ebooks_result->num_rows > 0) {
            while ($row = $ebooks_result->fetch_assoc()) { 
                // Définir une image par défaut si pas de miniature
                $thumbnail = !empty($row['thumbnail_path']) && file_exists($row['thumbnail_path']) 
                    ? $row['thumbnail_path'] 
                    : "images/default-ebook.png";
        ?>
            <div class="pdf-item">
                <div class="pdf-thumbnail">
                    <img src="<?php echo $thumbnail; ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                </div>
                <div class="pdf-info">
                    <h4 class="pdf-title"><?php echo htmlspecialchars($row['title']); ?></h4>
                    <p class="pdf-description"><?php echo htmlspecialchars($row['description']); ?></p>
                    <a href="<?php echo $row['file_path']; ?>" class="pdf-download" download>Télécharger </a>
                    <div class="pdf-meta">
                        <span><?php echo $row['pages']; ?> pages</span>
                        <span>Ajouté: <?php echo date('d/m/Y', strtotime($row['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        <?php 
            }
        } else {
            echo '<div class="no-books">Aucun e-book n\'est disponible pour le moment.</div>';
        }
        ?>
    </div>
</main>

<?php 
$conn->close();
include 'footer.php'; 
?>
