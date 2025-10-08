<?php
session_start();
require_once 'connexionbdd.php';
require_once 'config/config.php';
require_once 'includes/security.php';

// Inclure le service d'email
require_once 'services/EmailService.php';

// Fonction pour obtenir l'IP réelle (fallback si elle n'existe pas)
if (!function_exists('getRealIpAddr')) {
    function getRealIpAddr() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        }
    }
}

// Redirection si déjà connecté
if(isset($_SESSION["user_id"]) && isset($_SESSION["connecte"])){
    if($_SESSION["role"] == 'admin'){
        header("Location: ./admin/dashboard.php");
    } else {
        header("Location: ./profil.php");
    }
    exit;
}

// Génération token CSRF
if(!isset($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$erreurs = [];
$succes = false;
$email_envoye = false;
$reset_reussi = false;
$etape = 'demande'; // 'demande' ou 'reset'

// Vérifier si on est en mode réinitialisation (token dans URL)
if(isset($_GET['token']) && !empty($_GET['token'])) {
    $etape = 'reset';
    $token_url = Security::cleanInput($_GET['token']);
    
    // Vérifier la validité du token
    try {
        // Utiliser le nom de table cohérent avec le reste du système
        $table_users = 'users'; // Ou 'utilisateurs' selon votre base
        
        $sql_token = "SELECT * FROM $table_users WHERE token_reset_mdp = :token AND token_reset_expiration > NOW() AND actif = TRUE";
        $stmt_token = $connexion->prepare($sql_token);
        $stmt_token->execute(['token' => $token_url]);
        $user_token = $stmt_token->fetch();
        
        if(!$user_token) {
            $erreurs[] = "Ce lien de réinitialisation est invalide ou a expiré.";
            $etape = 'demande';
            
            // Log simple de tentative d'accès avec token invalide
            if (function_exists('logError')) {
                logError('Tentative accès token reset invalide - Token: ' . $token_url . ', IP: ' . getRealIpAddr(), 'security.log', 'WARNING');
            } else {
                error_log('Tentative accès token reset invalide - Token: ' . $token_url . ', IP: ' . getRealIpAddr());
            }
        }
    } catch(PDOException $e) {
        if (function_exists('logError')) {
            logError("Erreur vérification token : " . $e->getMessage(), 'password_reset.log', 'ERROR');
        } else {
            error_log("Erreur vérification token : " . $e->getMessage());
        }
        $erreurs[] = "Erreur technique. Veuillez réessayer.";
        $etape = 'demande';
    }
}

// Fonction de validation mot de passe (plus robuste)
function validerMotDePasse($mdp) {
    // Au moins 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $mdp);
}

// Traitement du formulaire
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Vérification token CSRF
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $erreurs[] = "Erreur de sécurité. Veuillez réessayer.";
        if (function_exists('logError')) {
            logError('Tentative CSRF reset password - IP: ' . getRealIpAddr(), 'security.log', 'WARNING');
        } else {
            error_log('Tentative CSRF reset password - IP: ' . getRealIpAddr());
        }
    } else {
        
        // Traitement demande de réinitialisation
        if(isset($_POST['demande_reset'])) {
            $email = Security::cleanInput($_POST['email'] ?? '', 'email');
            
            if(empty($email)) {
                $erreurs[] = "L'adresse email est obligatoire.";
            } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = "Format d'email invalide.";
            } else {
                try {
                    // Recherche de l'utilisateur
                    $table_users = 'users'; // Adaptez selon votre base
                    $sql_user = "SELECT * FROM $table_users WHERE mail = :email AND actif = TRUE";
                    $stmt_user = $connexion->prepare($sql_user);
                    $stmt_user->execute(['email' => $email]);
                    $user = $stmt_user->fetch();
                    
                    if($user) {
                        // Vérification des tentatives récentes (protection contre spam)
                        $sql_recent = "SELECT COUNT(*) FROM $table_users WHERE mail = :email AND token_reset_expiration > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
                        $stmt_recent = $connexion->prepare($sql_recent);
                        $stmt_recent->execute(['email' => $email]);
                        
                        if($stmt_recent->fetchColumn() > 0) {
                            $erreurs[] = "Une demande de réinitialisation a déjà été envoyée récemment. Veuillez patienter 5 minutes.";
                            
                            // Log de tentative trop fréquente
                            if (function_exists('logError')) {
                                logError("Tentative reset trop fréquente - Email: $email, IP: " . getRealIpAddr(), 'password_reset.log', 'WARNING');
                            }
                        } else {
                            // Génération du token de réinitialisation
                            $reset_token = bin2hex(random_bytes(32));
                            
                            // Enregistrement du token avec expiration 1 heure
                            $sql_update = "UPDATE $table_users SET token_reset_mdp = :token, token_reset_expiration = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE mail = :email";
                            $stmt_update = $connexion->prepare($sql_update);
                            $result = $stmt_update->execute([
                                'token' => $reset_token,
                                'email' => $email
                            ]);
                            
                            if($result) {
                                // Utiliser EmailService au lieu de la fonction basique
                                $emailService = new EmailService($connexion);
                                
                                // Préparer les données pour EmailService
                                $user_data = [
                                    'email' => $email,
                                    'prenom' => $user['prenom'],
                                    'nom' => $user['nom'],
                                    'token' => $reset_token
                                ];
                                
                                // Envoyer l'email via EmailService
                                $email_result = $emailService->envoyerResetPassword($user_data);
                                
                                if($email_result['success']) {
                                    $email_envoye = true;
                                    $succes = true;
                                    
                                    // Log du succès
                                    if (function_exists('logError')) {
                                        logError("Reset password demandé avec succès - Email: $email, IP: " . getRealIpAddr(), 'password_reset.log', 'INFO');
                                    }
                                } else {
                                    $erreurs[] = "Erreur lors de l'envoi de l'email : " . $email_result['message'];
                                    if (function_exists('logError')) {
                                        logError("Erreur envoi email reset - Email: $email, Erreur: " . $email_result['message'], 'password_reset.log', 'ERROR');
                                    }
                                }
                            } else {
                                $erreurs[] = "Erreur technique lors de l'enregistrement de la demande.";
                            }
                        }
                    } else {
                        // Ne pas révéler si l'email existe ou non (sécurité)
                        // Mais simuler le succès pour ne pas révéler l'existence du compte
                        $email_envoye = true;
                        $succes = true;
                        
                        // Log de tentative avec email inexistant
                        if (function_exists('logError')) {
                            logError("Tentative reset avec email inexistant - Email: $email, IP: " . getRealIpAddr(), 'password_reset.log', 'INFO');
                        }
                    }
                } catch(Exception $e) {
                    if (function_exists('logError')) {
                        logError("Erreur demande reset : " . $e->getMessage(), 'password_reset.log', 'ERROR');
                    } else {
                        error_log("Erreur demande reset : " . $e->getMessage());
                    }
                    $erreurs[] = "Erreur technique. Veuillez réessayer.";
                }
            }
        }
        
        // Traitement nouveau mot de passe
        elseif(isset($_POST['nouveau_mdp']) && $etape === 'reset') {
            $nouveau_mdp = $_POST['nouveau_mot_de_passe'] ?? '';
            $confirmer_mdp = $_POST['confirmer_mot_de_passe'] ?? '';
            $token_form = Security::cleanInput($_POST['token'] ?? '');
            
            if(empty($nouveau_mdp)) {
                $erreurs[] = "Le nouveau mot de passe est obligatoire.";
            } elseif(!validerMotDePasse($nouveau_mdp)) {
                $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.";
            } elseif($nouveau_mdp !== $confirmer_mdp) {
                $erreurs[] = "Les mots de passe ne correspondent pas.";
            } elseif($token_form !== $token_url) {
                $erreurs[] = "Token invalide.";
                if (function_exists('logError')) {
                    logError("Token reset mismatch - Expected: $token_url, Got: $token_form", 'security.log', 'WARNING');
                }
            } else {
                try {
                    // Vérification finale du token
                    $table_users = 'users'; // Adaptez selon votre base
                    $sql_verify = "SELECT * FROM $table_users WHERE token_reset_mdp = :token AND token_reset_expiration > NOW() AND actif = TRUE";
                    $stmt_verify = $connexion->prepare($sql_verify);
                    $stmt_verify->execute(['token' => $token_form]);
                    $user_verify = $stmt_verify->fetch();
                    
                    if($user_verify) {
                        // Commencer une transaction pour sécuriser l'opération
                        $connexion->beginTransaction();
                        
                        try {
                            // Mise à jour du mot de passe
                            $mdp_hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                            $sql_update_mdp = "UPDATE $table_users SET mdp = :mdp, token_reset_mdp = NULL, token_reset_expiration = NULL, date_modification = NOW() WHERE id = :id";
                            $stmt_update_mdp = $connexion->prepare($sql_update_mdp);
                            $result_mdp = $stmt_update_mdp->execute([
                                'mdp' => $mdp_hash,
                                'id' => $user_verify['id']
                            ]);
                            
                            if($result_mdp) {
                                $connexion->commit();
                                $reset_reussi = true;
                                $_SESSION['reset_success'] = true;
                                
                                // Log du succès
                                if (function_exists('logError')) {
                                    logError("Mot de passe réinitialisé avec succès - User ID: " . $user_verify['id'] . ", Email: " . $user_verify['mail'], 'password_reset.log', 'INFO');
                                }
                                
                                // Redirection vers connexion après 3 secondes
                                header("refresh:3;url=connexion.php");
                            } else {
                                $connexion->rollBack();
                                $erreurs[] = "Erreur lors de la mise à jour du mot de passe.";
                            }
                        } catch(Exception $e) {
                            $connexion->rollBack();
                            throw $e;
                        }
                    } else {
                        $erreurs[] = "Ce lien de réinitialisation est invalide ou a expiré.";
                        $etape = 'demande';
                        
                        // Log de token expiré/invalide
                        if (function_exists('logError')) {
                            logError('Tentative utilisation token reset expiré/invalide - Token: ' . $token_form, 'security.log', 'WARNING');
                        }
                    }
                } catch(Exception $e) {
                    if (function_exists('logError')) {
                        logError("Erreur reset password : " . $e->getMessage(), 'password_reset.log', 'ERROR');
                    } else {
                        error_log("Erreur reset password : " . $e->getMessage());
                    }
                    $erreurs[] = "Erreur technique. Veuillez réessayer.";
                }
            }
        }
    }
    
    // Régénération token CSRF
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./Assets/Css/style.css">
    <link rel="shortcut icon" href="./Assets/img/logo.png" type="image/x-icon">
    <title><?php echo $etape === 'reset' ? 'Nouveau mot de passe' : 'Mot de passe oublié'; ?> - L'Éveil des Sens</title>
    <style>
        .reset-container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .reset-form {
            width: 100%;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-gold);
        }
        
        .btn-reset {
            width: 100%;
            padding: 15px;
            background: var(--accent-gold);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn-reset:hover {
            background: var(--primary-color);
        }
        
        .error {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #d32f2f;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        
        .error ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .success {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }
        
        .info-box {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            color: #1976d2;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .liens-utiles {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .liens-utiles a {
            color: var(--accent-gold);
            text-decoration: none;
            font-weight: 500;
        }
        
        .liens-utiles a:hover {
            text-decoration: underline;
        }
        
        .required {
            color: #d32f2f;
        }
        
        .password-requirements {
            font-size: 0.9rem;
            color: #666;
            margin-top: 5px;
        }
        
        .redirect-info {
            background: #fff3e0;
            border: 1px solid #ff9800;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }

        .debug-info {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 0.9em;
            color: #1976d2;
        }
    </style>
</head>
<body>
    <header>
        <nav aria-label="Navigation principale">
            <a href="index.html" class="logo">
                <img src="./Assets/img/logo.png" alt="Logo L'Éveil des Sens" class="logo-icon">
                <h1>L'ÉVEIL DES SENS</h1>
            </a>
            <ul class="nav-menu">
                <li><a href="index.html">Accueil</a></li>
                <li><a href="restaurant.html">Le Restaurant</a></li>
                <li><a href="carte.html">La Carte & Menus</a></li>
                <li><a href="galerie.html">Galerie</a></li>
                <li><a href="reservation.html">Réservation</a></li>
                <li><a href="contact.html">Contact</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="reset-container">
            
            <!-- Debug info en mode développement -->
            <?php if(defined('DEBUG_MODE') && DEBUG_MODE && isset($emailService)): ?>
                <div class="debug-info">
                    <strong>Mode développement :</strong><br>
                    Service d'email : EmailService actif<br>
                    <?php 
                    try {
                        $testConfig = $emailService->testerConfiguration();
                        echo "Configuration SMTP : " . ($testConfig['success'] ? "✅ OK" : "❌ " . $testConfig['message']);
                    } catch(Exception $e) {
                        echo "Test config : ❌ " . htmlspecialchars($e->getMessage());
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if($reset_reussi): ?>
                
                <h1 style="text-align: center; color: var(--primary-color); margin-bottom: 2rem;">Mot de passe réinitialisé</h1>
                
                <div class="success">
                    <h3>Succès !</h3>
                    <p>Votre mot de passe a été réinitialisé avec succès.</p>
                </div>
                
                <div class="redirect-info">
                    <p><strong>Redirection automatique vers la page de connexion dans 3 secondes...</strong></p>
                    <p><a href="connexion.php">Cliquez ici si la redirection ne fonctionne pas</a></p>
                </div>
                
            <?php elseif($etape === 'reset' && !empty($user_token)): ?>
                
                <h1 style="text-align: center; color: var(--primary-color); margin-bottom: 2rem;">Nouveau mot de passe</h1>
                
                <div class="info-box">
                    <p><strong>Bonjour <?php echo htmlspecialchars($user_token['prenom'] . ' ' . $user_token['nom'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
                    <p>Veuillez choisir votre nouveau mot de passe sécurisé.</p>
                </div>
                
                <?php if(!empty($erreurs)): ?>
                    <div class="error">
                        <strong>Erreurs détectées :</strong>
                        <ul>
                            <?php foreach($erreurs as $erreur): ?>
                                <li><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form class="reset-form" method="POST" action="">
                    <div class="form-group">
                        <label for="nouveau_mot_de_passe">Nouveau mot de passe <span class="required">*</span></label>
                        <input type="password" 
                                name="nouveau_mot_de_passe" 
                                id="nouveau_mot_de_passe" 
                                required 
                                placeholder="Votre nouveau mot de passe"
                                minlength="8">
                        <div class="password-requirements">
                            Minimum 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmer_mot_de_passe">Confirmer le nouveau mot de passe <span class="required">*</span></label>
                        <input type="password" 
                                name="confirmer_mot_de_passe" 
                                id="confirmer_mot_de_passe" 
                                required 
                                placeholder="Confirmez votre nouveau mot de passe"
                                minlength="8">
                    </div>
                    
                    <!-- Tokens cachés -->
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token_url, ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <button type="submit" name="nouveau_mdp" class="btn-reset">
                        Mettre à jour le mot de passe
                    </button>
                </form>
                
            <?php else: ?>
                
                <h1 style="text-align: center; color: var(--primary-color); margin-bottom: 2rem;">Mot de passe oublié</h1>
                
                <?php if($succes && $email_envoye): ?>
                    
                    <div class="success">
                        <h3>Email envoyé !</h3>
                        <p>Si cette adresse email correspond à un compte existant, vous recevrez un email avec les instructions pour réinitialiser votre mot de passe.</p>
                        <p><strong>Vérifiez également votre dossier spam/courriers indésirables.</strong></p>
                    </div>
                    
                    <div class="info-box">
                        <p><strong>Le lien expire dans 1 heure.</strong></p>
                        <p>Si vous ne recevez pas l'email, vous pouvez refaire une demande dans 5 minutes.</p>
                    </div>
                    
                <?php else: ?>
                    
                    <div class="info-box">
                        <p>Entrez votre adresse email pour recevoir un lien de réinitialisation de votre mot de passe.</p>
                    </div>
                    
                    <?php if(!empty($erreurs)): ?>
                        <div class="error">
                            <strong>Erreurs détectées :</strong>
                            <ul>
                                <?php foreach($erreurs as $erreur): ?>
                                    <li><?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form class="reset-form" method="POST" action="">
                        <div class="form-group">
                            <label for="email">Votre adresse email <span class="required">*</span></label>
                            <input type="email" 
                                    name="email" 
                                    id="email" 
                                    required 
                                    placeholder="votre@email.com"
                                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        
                        <!-- Token CSRF -->
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        
                        <button type="submit" name="demande_reset" class="btn-reset">
                            Envoyer le lien de réinitialisation
                        </button>
                    </form>
                    
                <?php endif; ?>
                
            <?php endif; ?>
            
            <div class="liens-utiles">
                <p>Vous vous souvenez de votre mot de passe ?</p>
                <a href="./connexion.php">Retour à la connexion</a>
            </div>
            
            <div class="liens-utiles" style="margin-top: 1rem;">
                <a href="./index.html">← Retour à l'accueil</a>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-main">
                <div class="footer-left">
                    <h4>Plan du site</h4>
                    <a href="index.html">Accueil</a>
                    <a href="restaurant.html">Le Restaurant</a>
                    <a href="carte.html">La Carte & Menus</a>
                    <a href="galerie.html">Galerie</a>
                    <a href="reservation.html">Réservation</a>
                    <a href="contact.html">Contact</a>
                </div>
                
                <div class="footer-center">
                    <p class="copyright sans-serif">&copy; Van Craeyenest ludovic SJT-2025, tous droits réservés.</p>
                </div>
                
                <div class="footer-right">
                    <h4>RGPD</h4>
                    <a href="pdcookies.html">Politique des cookies</a>
                    <a href="pdconf.html">Politique de confidentialité</a>
                    <a href="cgu.html">CGU</a>
                    <a href="mentions.html">Mentions légales</a>
                    <a href="accessibilite.html">Accessibilité</a>
                </div>
            </div>
        </div>
    </footer>
    
    <script>
        // Validation en temps réel du mot de passe
        document.getElementById('nouveau_mot_de_passe')?.addEventListener('input', function() {
            const password = this.value;
            const requirements = document.querySelector('.password-requirements');
            
            const hasMinLength = password.length >= 8;
            const hasUpperCase = /[A-Z]/.test(password);
            const hasLowerCase = /[a-z]/.test(password);
            const hasNumber = /\d/.test(password);
            const hasSpecial = /[@$!%*?&]/.test(password);
            
            if(hasMinLength && hasUpperCase && hasLowerCase && hasNumber && hasSpecial) {
                requirements.style.color = '#4caf50';
                requirements.textContent = '✓ Mot de passe sécurisé';
            } else {
                requirements.style.color = '#666';
                requirements.textContent = 'Minimum 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial';
            }
        });
        
        // Vérification de la correspondance des mots de passe
        document.getElementById('confirmer_mot_de_passe')?.addEventListener('input', function() {
            const password = document.getElementById('nouveau_mot_de_passe').value;
            const confirmPassword = this.value;
            
            if(confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Les mots de passe ne correspondent pas');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>