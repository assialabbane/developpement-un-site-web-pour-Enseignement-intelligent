<?php
include 'modules/header.php';

// Récupérer les statistiques
$stats = [
    'users' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'courses' => $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'],
    'videos' => $conn->query("SELECT COUNT(*) as count FROM videos")->fetch_assoc()['count'],
    'quiz_results' => $conn->query("SELECT COUNT(*) as count FROM quiz_results")->fetch_assoc()['count'],
    'ebooks' => $conn->query("SELECT COUNT(*) as count FROM ebooks")->fetch_assoc()['count'],
    'tds' => $conn->query("SELECT COUNT(*) as count FROM tds")->fetch_assoc()['count']
];

// Récupérer les derniers résultats de quiz
$recent_results = $conn->query("
    SELECT qr.*, u.username, u.email 
    FROM quiz_results qr 
    JOIN users u ON qr.user_id = u.id 
    ORDER BY qr.date_quiz DESC 
    LIMIT 5
");

// Récupérer les derniers utilisateurs inscrits
$recent_users = $conn->query("
    SELECT username, email, role, created_at 
    FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>

<main class="main-content">
    <div class="header">
        <h1>Tableau de bord</h1>
        <div class="user-welcome">
            <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="stat-info">
                <h3>Utilisateurs</h3>
                <p><?php echo $stats['users']; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-book"></i>
            <div class="stat-info">
                <h3>Cours</h3>
                <p><?php echo $stats['courses']; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-video"></i>
            <div class="stat-info">
                <h3>Vidéos</h3>
                <p><?php echo $stats['videos']; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-chart-bar"></i>
            <div class="stat-info">
                <h3>Quiz complétés</h3>
                <p><?php echo $stats['quiz_results']; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-file-pdf"></i>
            <div class="stat-info">
                <h3>E-books</h3>
                <p><?php echo $stats['ebooks']; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-tasks"></i>
            <div class="stat-info">
                <h3>TDs</h3>
                <p><?php echo $stats['tds']; ?></p>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <!-- Derniers résultats de quiz -->
        <div class="card">
            <div class="card-header">
                <h2>Derniers résultats de quiz</h2>
                <a href="quiz-results.php" class="btn btn-primary btn-sm">Voir tout</a>
            </div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Score</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($result = $recent_results->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($result['username']); ?></td>
                            <td><?php echo $result['score']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($result['date_quiz'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Derniers utilisateurs -->
        <div class="card">
            <div class="card-header">
                <h2>Derniers utilisateurs inscrits</h2>
                <a href="users.php" class="btn btn-primary btn-sm">Voir tout</a>
            </div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Date d'inscription</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $recent_users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo $user['role'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background-color: white;
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-card i {
    font-size: 2rem;
    color: var(--primary);
}

.stat-info h3 {
    margin: 0;
    font-size: 0.9rem;
    color: var(--gray-500);
}

.stat-info p {
    margin: 0;
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--dark);
}

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 1.5rem;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.9rem;
}

.user-welcome {
    color: var(--gray-700);
    font-size: 1.1rem;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'modules/footer.php'; ?> 