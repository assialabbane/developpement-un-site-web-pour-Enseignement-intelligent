<?php
// Assure-toi que ce fichier contient la connexion MySQL
include 'config.php';

// Récupérer tous les cours
$query = $conn->query("SELECT * FROM courses ORDER BY created_at DESC");
$courses = [];
while ($row = $query->fetch_assoc()) {
    $courses[] = $row;
}

// Inclusion du header
include 'header.php';
?>

<style>
    .courses-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
        padding: 20px 0;
    }
    
    .course-card {
        background-color: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .course-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 20px rgba(0, 0, 0, 0.15);
    }
    
    .course-image {
        width: 100%;
        height: 180px;
        object-fit: cover;
        border-bottom: 1px solid var(--border-color);
    }
    
    .course-content {
        padding: 25px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    
    .course-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-color);
        margin-bottom: 12px;
    }
    
    .course-description {
        color: #666;
        margin-bottom: 20px;
        flex-grow: 1;
    }
    
    @media (max-width: 768px) {
        .courses-grid {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        }
    }
    
    @media (max-width: 480px) {
        .course-card {
            width: 100%;
        }
    }
</style>

<main class="main-content">
    <div class="section-title">
        <h1>Tous les cours disponibles</h1>
    </div>

    <div class="courses-grid">
        <?php foreach ($courses as $course): ?>
            <div class="course-card">
                <?php if (!empty($course['image_path'])): ?>
                    <img src="<?php echo htmlspecialchars($course['image_path']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" class="course-image">
                <?php endif; ?>
                <div class="course-content">
                    <h2 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h2>
                    <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                    <a href="view-course.php?id=<?php echo $course['id']; ?>" class="btn">
                        Accéder au cours
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<?php
$conn->close();
include 'footer.php';
?>