<?php
$pageTitle = "Connexion - L'Éveil des Sens";
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');

session_start();
require_once 'connexionbdd.php';
require_once 'user.php';
require_once 'includes/security.php';

// Redirection si déjà connecté
if(isset($_SESSION["user_id"]) && isset($_SESSION["connecte"])) {
    if($_SESSION["role"] == 'admin') {
        header("Location: ./admin.php");
    } else {
        header("Location: ./profils.php");
    }
    exit;
}

// Initialisation des variables
$userManager = new UserManager($connexion);
$erreurs = [];
$email_value = '';
$message_success = '';

// Génération token CSRF
if(!isset($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Message de succès après vérification email
if(isset($_SESSION['email_verifie_success'])) {
    $message_success = "Email vérifié avec succès ! Vous pouvez maintenant vous connecter.";
    if(isset($_SESSION['user_verifie'])) {
        $message_success .= " Bienvenue " . htmlspecialchars($_SESSION['user_verifie']) . " !";
        unset($_SESSION['user_verifie']);
    }
    unset($_SESSION['email_verifie_success']);
}

// Message après réinitialisation mot de passe
if(isset($_SESSION['reset_success'])) {
    $message_success = "Mot de passe modifié avec succès ! Vous pouvez vous connecter avec votre nouveau mot de passe.";
    unset($_SESSION['reset_success']);
}

// Traitement du formulaire de connexion
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Vérification token CSRF
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $erreurs[] = "Erreur de sécurité. Veuillez réessayer.";
    }
    // Vérification brute force
    elseif($userManager->verifierBlocageIP($_SERVER['REMOTE_ADDR'])) {
        $erreurs[] = "Trop de tentatives de connexion. Veuillez patienter 1 heure avant de réessayer.";
    }
    else {
        
        // Récupération et nettoyage des données
        $email = Security::cleanInput($_POST['email'] ?? '', 'email');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        $se_souvenir = isset($_POST['se_souvenir']);
        
        $email_value = $email; // Pour garder la valeur dans le formulaire
        
        // Validations de base
        if(empty($email)) {
            $erreurs[] = "L'adresse email est obligatoire.";
        } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "Format d'email invalide.";
        }
        
        if(empty($mot_de_passe)) {
            $erreurs[] = "Le mot de passe est obligatoire.";
        }
        
        // Tentative d'authentification si pas d'erreurs
        if(empty($erreurs)) {
            $result = $userManager->authentifier($email, $mot_de_passe);
            
            if($result['success']) {
                $user = $result['user'];
                
                // Créer une session sécurisée
                $session_result = $userManager->creerSession(
                    $user['id'],
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                );
                
                if($session_result['success']) {
                    // Configuration session PHP
                    session_regenerate_id(true);
                    
                    // Variables de session
                    $_SESSION["user_id"] = $user['id'];
                    $_SESSION["connecte"] = true;
                    $_SESSION["civilite"] = $user['civilite'];
                    $_SESSION["prenom"] = $user['prenom'];
                    $_SESSION["nom"] = $user['nom'];
                    $_SESSION["email"] = $user['mail'];
                    $_SESSION["role"] = $user['role'];
                    $_SESSION["session_token"] = $session_result['token'];
                    
                    // Configuration durée session
                    if($se_souvenir) {
                        // Session de 30 jours
                        ini_set('session.gc_maxlifetime', 30 * 24 * 3600);
                        session_set_cookie_params(30 * 24 * 3600);
                    } else {
                        // Session navigateur
                        ini_set('session.gc_maxlifetime', 3600);
                        session_set_cookie_params(0);
                    }
                    
                    // Enregistrer succès
                    $userManager->enregistrerTentativeConnexion($_SERVER['REMOTE_ADDR'], $email, true);
                    
                    // Log de sécurité
                    error_log("Connexion réussie - Utilisateur: " . $email . " (IP: " . $_SERVER['REMOTE_ADDR'] . ")");
                    
                    // Redirection selon le rôle
                    if($user['role'] === 'admin') {
                        header("Location: ./admin.php");
                    } else {
                        // Redirection vers la page demandée ou profil
                        $redirect = $_GET['redirect'] ?? './profil.php';
                        header("Location: " . $redirect);
                    }
                    exit;
                } else {
                    $erreurs[] = "Erreur lors de la création de la session.";
                }
                
            } else {
                $erreurs[] = $result['message'];
                
                // Enregistrer échec
                $userManager->enregistrerTentativeConnexion($_SERVER['REMOTE_ADDR'], $email, false);
            }
        }
    }
    
    // Régénération token CSRF
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

include 'includes/header.php';
?>

    <main>
        <div class="connexion-container" style="max-width: 800px; margin: 50px auto;">
            <h1 style="text-align: center; color: var(--accent-gold); margin-bottom: 2rem;">Se connecter</h1>
            
            <?php if(!empty($message_success)): ?>
                <div class="success">
                    <?php echo htmlspecialchars($message_success); ?>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($erreurs)): ?>
                <div class="error">
                    <strong>Erreurs de connexion :</strong>
                    <ul style="margin: 0.5rem 0 0 0; padding-left: 1.5rem;">
                        <?php foreach($erreurs as $erreur): ?>
                            <li><?php echo htmlspecialchars($erreur); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <strong>Connexion sécurisée :</strong> Vos données sont protégées par chiffrement SSL et authentification renforcée.
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-group">
                    <label for="email">Adresse email <span class="required">*</span></label>
                    <input type="email" 
                            name="email" 
                            id="email" 
                            required 
                            placeholder="votre@email.com"
                            value="<?php echo htmlspecialchars($email_value); ?>"
                            autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe <span class="required">*</span></label>
                    <input type="password" 
                            name="mot_de_passe" 
                            id="mot_de_passe" 
                            required 
                            placeholder="Votre mot de passe"
                            autocomplete="current-password">
                    <div class="forgot-password">
                        <a href="./mdpOublie.php">Mot de passe oublié ?</a>
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="se_souvenir" name="se_souvenir">
                    <label for="se_souvenir">Se souvenir de moi (30 jours)</label>
                </div>
                
                <button type="submit" class="btn-connexion" id="btn-submit">
                    Se connecter
                </button>
            </form>
            
            <!-- Comptes de démonstration -->
            <div class="demo-accounts">
                <h4>Comptes de démonstration :</h4>
                <div style="display: grid; gap: 10px;">
                    <div>
                        <strong>Admin :</strong> admin@eveil-des-sens.fr<br>
                        <strong>Mot de passe :</strong> AdminEveil2024!
                    </div>
                    <div>
                        <strong>Utilisateur :</strong> demo@eveil-des-sens.fr<br>
                        <strong>Mot de passe :</strong> DemoUser2024!
                    </div>
                </div>
            </div>
            
            <div class="liens-utiles">
                <p>Vous n'avez pas encore de compte ?</p>
                <a href="./inscription.php">Créer un compte</a>
                |
                <a href="./mdpOublie.php">Mot de passe oublié</a>
                |
                <a href="./index.php">Retour à l'accueil</a>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>