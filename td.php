<?php
include 'config.php';

// Récupérer tous les TDs
$query = $conn->query("SELECT * FROM tds ORDER BY created_at DESC");
$tds = [];
while ($row = $query->fetch_assoc()) {
    $tds[] = $row;
}

// Inclusion du header
include 'header.php';
?>

<main class="main-content">
    <div class="section-title">
        <h1>Travaux Dirigés (TDs)</h1>
    </div>

    <div class="td-grid">
        <?php foreach ($tds as $td): ?>
            <div class="td-card">
                <div class="td-content">
                    <h2 class="td-title"><?php echo htmlspecialchars($td['title']); ?></h2>
                    <p class="td-description"><?php echo htmlspecialchars($td['description']); ?></p>
                    <a href="<?php echo $td['file_path']; ?>" class="btn" target="_blank">
                        Accéder au TD
                    </a>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($tds)): ?>
            <div class="no-content">
                <p>Aucun TD n'est disponible pour le moment.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .td-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
        padding: 20px 0;
    }
    
    .td-card {
        background-color: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        height: 100%;
    }
    
    .td-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 20px rgba(0, 0, 0, 0.15);
    }
    
    .td-content {
        padding: 25px;
    }
    
    .td-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-color);
        margin-bottom: 12px;
    }
    
    .td-description {
        color: #666;
        margin-bottom: 20px;
    }
    
    .no-content {
        text-align: center;
        padding: 50px;
        background-color: var(--card-bg);
        border-radius: 12px;
        grid-column: 1 / -1;
    }
</style>

<?php
$conn->close();
include 'footer.php';
?>
