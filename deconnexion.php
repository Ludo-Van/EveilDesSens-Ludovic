<?php
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');

session_start();
require_once 'connexionbdd.php';

$message_deconnexion = '';
$utilisateur_nom = '';

// Vérifier si l'utilisateur était connecté
if(isset($_SESSION["user_id"]) && isset($_SESSION["connecte"])) {
    
    // Récupérer le nom pour le message d'au revoir
    if(isset($_SESSION["prenom"]) && isset($_SESSION["nom"])) {
        $utilisateur_nom = $_SESSION["civilite"] . ' ' . $_SESSION["prenom"] . ' ' . $_SESSION["nom"];
    }
    
    /*
    =======================================
    INVALIDATION SESSION BASE DE DONNEES
    =======================================
    */
    if(isset($_SESSION["session_token"])) {
        try {
            $sql_invalidate = "UPDATE user_sessions SET actif = FALSE WHERE session_token = :token";
            $stmt_invalidate = $connexion->prepare($sql_invalidate);
            $stmt_invalidate->execute(['token' => $_SESSION["session_token"]]);
        } catch(PDOException $e) {
            // Log l'erreur mais continue la déconnexion
            error_log("Erreur invalidation session DB : " . $e->getMessage());
        }
    }
    
    // Log de sécurité
    error_log("Déconnexion utilisateur : " . ($_SESSION["email"] ?? 'inconnu') . " (IP: " . $_SERVER['REMOTE_ADDR'] . ")");
    
    $message_deconnexion = "Vous avez été déconnecté(e) avec succès.";
    
} else {
    $message_deconnexion = "Aucune session active trouvée.";
}

/*
=======================================
NETTOYAGE COMPLET SESSION
=======================================
*/
// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session si il existe
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Détruire la session
session_destroy();

// Nettoyer les cookies de "se souvenir de moi" si ils existent
if(isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Headers de sécurité pour empêcher la mise en cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Redirection automatique après quelques secondes
$redirect_url = $_GET['redirect'] ?? './index.php';
$redirect_delay = 3; // secondes

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./Assets/Css/style.css">
    <link rel="shortcut icon" href="./Assets/img/logo.png" type="image/x-icon">
    <title>Déconnexion - L'Éveil des Sens</title>
    <meta http-equiv="refresh" content="<?php echo $redirect_delay; ?>;url=<?php echo htmlspecialchars($redirect_url); ?>">
    <style>
        .deconnexion-container {
            max-width: 600px;
            margin: 4rem auto;
            padding: 3rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .icon-deconnexion {
            font-size: 4rem;
            color: var(--accent-gold);
            margin-bottom: 2rem;
        }
        
        .message-principal {
            color: var(--primary-color);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .message-utilisateur {
            color: var(--text-dark);
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }
        
        .message-info {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
        }
        
        .redirect-info {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            color: #1976d2;
            padding: 1rem;
            border-radius: 8px;
            margin: 2rem 0;
            font-size: 0.95rem;
        }
        
        .actions-rapides {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }
        
        .btn-action {
            display: inline-block;
            padding: 12px 20px;
            background: var(--accent-gold);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.3s;
            text-align: center;
        }
        
        .btn-action:hover {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
        }
        
        .btn-secondary {
            background: #666;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #555;
            color: white;
        }
        
        .compteur {
            font-size: 2rem;
            font-weight: bold;
            color: var(--accent-gold);
            margin: 0 0.5rem;
        }
        
        .securite-info {
            background: #fff3e0;
            border: 1px solid #ff9800;
            padding: 1rem;
            border-radius: 8px;
            margin: 2rem 0;
            font-size: 0.9rem;
            color: #e65100;
        }
        
        .remerciements {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-gold));
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin: 2rem 0;
        }
        
        @media (max-width: 768px) {
            .deconnexion-container {
                margin: 2rem auto;
                padding: 2rem 1rem;
            }
            
            .actions-rapides {
                grid-template-columns: 1fr;
            }
            
            .message-principal {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav aria-label="Navigation principale">
            <a href="index.php" class="logo">
                <img src="./Assets/img/logo.png" alt="Logo L'Éveil des Sens" class="logo-icon">
                <h1>L'ÉVEIL DES SENS</h1>
            </a>
            <ul class="nav-menu">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="restaurant.php">Le Restaurant</a></li>
                <li><a href="carte.php">La Carte & Menus</a></li>
                <li><a href="galerie.php">Galerie</a></li>
                <li><a href="reservation.php">Réservation</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="deconnexion-container">
            
            <div class="icon-deconnexion">👋</div>
            
            <h1 class="message-principal">Au revoir et merci !</h1>
            
            <?php if(!empty($utilisateur_nom)): ?>
                <p class="message-utilisateur">
                    À bientôt <strong><?php echo htmlspecialchars($utilisateur_nom); ?></strong> !
                </p>
            <?php endif; ?>
            
            <div class="message-info">
                <strong><?php echo htmlspecialchars($message_deconnexion); ?></strong>
                <br><br>
                Votre session a été fermée en toute sécurité et vos données sont protégées.
            </div>
            
            <?php if(!empty($utilisateur_nom)): ?>
                <div class="remerciements">
                    <h3 style="margin-top: 0;">Merci de votre confiance</h3>
                    <p>Nous espérons vous revoir bientôt chez L'Éveil des Sens pour une nouvelle expérience gastronomique d'exception.</p>
                </div>
            <?php endif; ?>
            
            <div class="redirect-info">
                <strong>Redirection automatique dans <span class="compteur" id="compteur"><?php echo $redirect_delay; ?></span> secondes...</strong>
                <br>
                <small>Vers : <?php echo $redirect_url === './index.php' ? 'Page d\'accueil' : htmlspecialchars($redirect_url); ?></small>
            </div>
            
            <div class="actions-rapides">
                <a href="./index.php" class="btn-action">
                    🏠 Accueil
                </a>
                
                <a href="./connexion.php" class="btn-action">
                    🔐 Se reconnecter
                </a>
                
                <a href="./carte.php" class="btn-secondary">
                    📋 Voir la carte
                </a>
                
                <a href="./reservation.php" class="btn-secondary">
                    🍽️ Réserver
                </a>
            </div>
            
            <div class="securite-info">
                <strong>💡 Conseil de sécurité :</strong><br>
                Pour votre protection, fermez votre navigateur si vous êtes sur un ordinateur partagé.
                Toutes vos données personnelles ont été effacées de cette session.
            </div>
            
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-main">
                <div class="footer-left">
                    <h4>L'Éveil des Sens</h4>
                    <p>15 Avenue de la Gastronomie</p>
                    <p>59600 Maubeuge</p>
                    <p>+33 3 27 64 85 92</p>
                </div>
                
                <div class="footer-center">
                    <h4>Horaires</h4>
                    <p>Du mardi au samedi</p>
                    <p>12h00-14h00 | 19h00-22h00</p>
                    <p>Fermé dimanche et lundi</p>
                </div>
                
                <div class="footer-right">
                    <h4>Suivez-nous</h4>
                    <p>Restez connecté pour nos actualités et événements spéciaux</p>
                </div>
            </div>
            
            <div style="text-align: center; padding-top: 1rem; border-top: 1px solid #eee; color: #666;">
                <p>&copy; Van Craeyenest ludovic SJT-2025, tous droits réservés.</p>
            </div>
        </div>
    </footer>
    
    <script>
        // Compteur de redirection
        let compteur = <?php echo $redirect_delay; ?>;
        const compteurElement = document.getElementById('compteur');
        const redirectUrl = '<?php echo addslashes($redirect_url); ?>';
        
        const interval = setInterval(function() {
            compteur--;
            compteurElement.textContent = compteur;
            
            if(compteur <= 0) {
                clearInterval(interval);
                compteurElement.textContent = '0';
                window.location.href = redirectUrl;
            }
        }, 1000);
        
        // Permettre d'annuler la redirection
        let redirectCancelled = false;
        
        document.addEventListener('click', function(e) {
            if(e.target.tagName === 'A') {
                redirectCancelled = true;
                clearInterval(interval);
            }
        });
        
        document.addEventListener('keypress', function(e) {
            if(e.key === 'Escape' || e.key === ' ') {
                redirectCancelled = true;
                clearInterval(interval);
                document.querySelector('.redirect-info').innerHTML = 
                    '<strong>Redirection annulée</strong><br><small>Vous pouvez rester sur cette page</small>';
            }
        });
        
        // Message d'information sur l'annulation
        setTimeout(function() {
            if(!redirectCancelled) {
                const infoDiv = document.createElement('div');
                infoDiv.style.cssText = 'position: fixed; bottom: 20px; right: 20px; background: rgba(0,0,0,0.8); color: white; padding: 10px; border-radius: 5px; font-size: 0.8rem; z-index: 1000;';
                infoDiv.innerHTML = 'Appuyez sur [Espace] ou [Échap] pour annuler la redirection';
                document.body.appendChild(infoDiv);
                
                setTimeout(function() {
                    if(document.body.contains(infoDiv)) {
                        document.body.removeChild(infoDiv);
                    }
                }, 2000);
            }
        }, 1000);
        
        // Nettoyage localStorage si nécessaire
        try {
            localStorage.removeItem('user_session');
            localStorage.removeItem('user_preferences');
            sessionStorage.clear();
        } catch(e) {
            // Ignorer les erreurs de localStorage
        }
        
        // Empêcher le retour en arrière vers des pages protégées
        history.pushState(null, null, window.location.href);
        window.addEventListener('popstate', function() {
            history.pushState(null, null, window.location.href);
        });
        
        // Message de confirmation si l'utilisateur essaie de quitter
        window.addEventListener('beforeunload', function(e) {
            if(!redirectCancelled && compteur > 0) {
                e.preventDefault();
                e.returnValue = 'La redirection automatique est en cours. Êtes-vous sûr de vouloir quitter cette page ?';
                return e.returnValue;
            }
        });
        
        // Animation de fade-in au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.deconnexion-container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(20px)';
            
            setTimeout(function() {
                container.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>