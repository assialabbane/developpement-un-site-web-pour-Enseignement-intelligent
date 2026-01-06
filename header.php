<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Culture Digitale - Apprentissage en ligne</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- CSS -->
    <link rel="stylesheet" href="static/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header amélioré -->
    <header>
        <div class="header-container">
            <a href="digital-culture-website-enhanced.html" class="logo">Culture<span>Digitale</span></a>
            <button class="nav-toggle" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
            <nav class="main-nav">
                <ul>
                    <li><a href="digital-culture-website-enhanced.html" class="active">Accueil</a></li>
                    <li><a href="#resources">Ressources</a></li>
                    <li><a href="cours.php">Cours</a></li>
                    <li class="profile-dropdown">
                        <a href="#" class="profile-link">
                            <div class="profile-icon">
                                <img src="https://www.gravatar.com/avatar/?d=mp" alt="Photo de profil" />
                            </div>
                            <span>Mon Profil</span>
                            <i class="fas fa-chevron-down dropdown-icon"></i>
                        </a>
                        <div class="dropdown-menu">
                            <a href="profile.php"><i class="fas fa-user"></i> Voir mon profil</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                        </div>
                    </li>
                </ul>
            </nav>
        </div>
    </header>
    <main> 