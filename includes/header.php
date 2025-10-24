
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./Assets/Css/style.css">
    <title><?php echo isset($pageTitle) ? $pageTitle : "L'Éveil des sens"; ?></title>
</head>
<body>
    <!-- Header fixe -->
    <header>
        <nav aria-label="Navigation principale">
            <a href="index.php" class="logo">
                <img src="./Assets/img/logo.png" alt="Logo L'Éveil des Sens" class="logo-icon" aria-label="Logo">
                <h1>L'ÉVEIL DES SENS</h1>
            </a>
            <ul class="nav-menu" id="navMenu" aria-label="Menu de navigation principal">
                <li><a href="index.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'class="active"' : ''; ?> aria-label="Accueil">Accueil</a></li>
                <li><a href="restaurant.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'restaurant.php') ? 'class="active"' : ''; ?> aria-label="Le Restaurant">Le Restaurant</a></li>
                <li class="dropdown">
                    <a href="carte.php" <?php echo (in_array(basename($_SERVER['PHP_SELF']), ['carte.php', 'menus.php', 'alacarte.php', 'boissons.php', 'desserts.php'])) ? 'class="active"' : ''; ?> aria-label="La Carte & Menus">La Carte & Menus</a>
                    <div class="dropdown-content">
                        <a href="menus.php" aria-label="Menus">Menus</a>
                        <a href="alacarte.php" aria-label="À la Carte">À la Carte</a>
                        <a href="boissons.php" aria-label="Boissons">Boissons</a>
                        <a href="desserts.php" aria-label="Desserts">Desserts</a>
                    </div>
                </li>
                <li><a href="galerie.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'galerie.php') ? 'class="active"' : ''; ?> aria-label="Galerie">Galerie</a></li>
                <li><a href="portfolio.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'portfolio.php') ? 'class="active"' : ''; ?> aria-label="Portfolio">Portfolio</a></li>
                <li><a href="reservation.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'reservation.php') ? 'class="active"' : ''; ?> aria-label="Réservation">Réservation</a></li>
                <li><a href="contact.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'class="active"' : ''; ?> aria-label="Contact">Contact</a></li>
                <?php if(isset($_SESSION["connecte"]) && $_SESSION["connecte"]): ?>
                    <li><a href="profils.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'profils.php') ? 'class="active"' : ''; ?> aria-label="Mon Profil">Mon Profil</a></li>
                    <li><a href="deconnexion.php" aria-label="Déconnexion">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="connexion.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'connexion.php') ? 'class="active"' : ''; ?> aria-label="Connexion">Connexion</a></li>
                    <li><a href="inscription.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'inscription.php') ? 'class="active"' : ''; ?> aria-label="Inscription">Inscription</a></li>
                <?php endif; ?>
            </ul>
            <button class="mobile-menu-toggle" id="mobileToggle">☰</button>
        </nav>
    </header>