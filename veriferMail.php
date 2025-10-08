<?php
    session_start();
    require_once 'connexionbdd.php';
    
    $verification_reussie = false;
    $erreur = '';
    $user_data = null;
    $token = '';
    
    // Récupération du token depuis l'URL
    if(isset($_GET['token']) && !empty($_GET['token'])) {
        $token = trim($_GET['token']);
        
        // Validation format token (doit être hexadécimal de 64 caractères)
        if(!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $erreur = "Le lien de vérification est invalide.";
        }
    } else {
        $erreur = "Aucun token de vérification fourni.";
    }
    
    // Traitement de la vérification si token valide
    if(empty($erreur) && !empty($token)) {
        try {
            // Recherche du token en base
            $sql_token = "SELECT * FROM users WHERE token_verification = :token AND actif = TRUE";
            $stmt_token = $connexion->prepare($sql_token);
            $stmt_token->execute(['token' => $token]);
            $user_data = $stmt_token->fetch();
            
            if($user_data) {
                // Vérification si l'email n'est pas déjà vérifié
                if($user_data['email_verifie']) {
                    $erreur = "Cette adresse email a déjà été vérifiée. Vous pouvez vous connecter.";
                } else {
                    // Vérification de l'ancienneté du token (24 heures max)
                    $date_inscription = new DateTime($user_data['date_inscription']);
                    $date_actuelle = new DateTime();
                    $difference = $date_actuelle->getTimestamp() - $date_inscription->getTimestamp();
                    
                    // 24 heures = 86400 secondes
                    if($difference > 86400) {
                        $erreur = "Ce lien de vérification a expiré (valide 24h). Veuillez vous réinscrire.";
                        
                        // Suppression du compte non vérifié expiré
                        $sql_delete = "DELETE FROM users WHERE id = :id";
                        $stmt_delete = $connexion->prepare($sql_delete);
                        $stmt_delete->execute(['id' => $user_data['id']]);
                        
                    } else {
                        // Activation du compte
                        $sql_verify = "UPDATE users SET email_verifie = TRUE, token_verification = NULL WHERE id = :id";
                        $stmt_verify = $connexion->prepare($sql_verify);
                        $result = $stmt_verify->execute(['id' => $user_data['id']]);
                        
                        if($result) {
                            $verification_reussie = true;
                            
                            // Message pour la page de connexion
                            $_SESSION['email_verifie_success'] = true;
                            $_SESSION['user_verifie'] = $user_data['prenom'] . ' ' . $user_data['nom'];
                            
                            // Log de l'événement
                            error_log("Email vérifié avec succès - Utilisateur: " . $user_data['mail'] . " - ID: " . $user_data['id']);
                            
                        } else {
                            $erreur = "Erreur lors de l'activation du compte. Veuillez réessayer.";
                        }
                    }
                }
            } else {
                $erreur = "Ce lien de vérification est invalide ou a déjà été utilisé.";
            }
            
        } catch(PDOException $e) {
            error_log("Erreur vérification email : " . $e->getMessage());
            $erreur = "Erreur technique lors de la vérification. Veuillez réessayer ou nous contacter.";
        }
    }
    
    // Fonction d'envoi d'un nouvel email de vérification
    function renvoyerEmailVerification($email) {
        global $connexion;
        
        try {
            // Générer nouveau token
            $nouveau_token = bin2hex(random_bytes(32));
            
            // Mettre à jour le token en base
            $sql_update = "UPDATE users SET token_verification = :token WHERE mail = :email AND email_verifie = FALSE";
            $stmt_update = $connexion->prepare($sql_update);
            $result = $stmt_update->execute(['token' => $nouveau_token, 'email' => $email]);
            
            if($result) {
                // Récupérer les données utilisateur
                $sql_user = "SELECT * FROM users WHERE mail = :email";
                $stmt_user = $connexion->prepare($sql_user);
                $stmt_user->execute(['email' => $email]);
                $user = $stmt_user->fetch();
                
                if($user) {
                    // Envoyer l'email (reprise de la fonction d'inscription.php)
                    $sujet = "Nouveau lien de vérification - L'Éveil des Sens";
                    $lien_verification = "http://" . $_SERVER['HTTP_HOST'] . "/verifier-email.php?token=" . $nouveau_token;
                    
                    $message = "
                    <html>
                    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                            <h2 style='color: #8B4513; text-align: center;'>Nouveau lien de vérification</h2>
                            
                            <p>Bonjour {$user['prenom']} {$user['nom']},</p>
                            
                            <p>Voici un nouveau lien de vérification pour activer votre compte :</p>
                            
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='$lien_verification' 
                                    style='background-color: #D4AF37; color: white; padding: 12px 25px; 
                                    text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    Vérifier mon adresse email
                                </a>
                            </div>
                            
                            <p>Ce lien expire dans 24 heures.</p>
                            
                            <div style='margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666;'>
                                <p><strong>L'Éveil des Sens</strong><br>
                                15 Avenue de la Gastronomie<br>
                                59600 Maubeuge</p>
                            </div>
                        </div>
                    </body>
                    </html>
                    ";
                    
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: noreply@eveil-des-sens.fr" . "\r\n";
                    
                    return mail($email, $sujet, $message, $headers);
                }
            }
            return false;
        } catch(PDOException $e) {
            error_log("Erreur renvoi email : " . $e->getMessage());
            return false;
        }
    }
    
    // Traitement demande de renvoi d'email
    $email_renvoye = false;
    if(isset($_POST['renvoyer_email']) && !empty($_POST['email'])) {
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        
        if(filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if(renvoyerEmailVerification($email)) {
                $email_renvoye = true;
            } else {
                $erreur .= " Erreur lors de l'envoi du nouvel email.";
            }
        } else {
            $erreur .= " Adresse email invalide.";
        }
    }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./Assets/Css/style.css">
    <link rel="shortcut icon" href="./Assets/img/logo.png" type="image/x-icon">
    <title>Vérification Email - L'Éveil des Sens</title>
    <style>
        .verification-container {
            max-width: 700px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .error {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #d32f2f;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .info-box {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            color: #1976d2;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .warning-box {
            background: #fff3e0;
            border: 1px solid #ff9800;
            color: #e65100;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .success-icon {
            color: #4caf50;
        }
        
        .error-icon {
            color: #f44336;
        }
        
        .btn-primary {
            background: var(--accent-gold);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            transition: background-color 0.3s;
        }
        
        .btn-primary:hover {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
        }
        
        .btn-secondary {
            background: #666;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            transition: background-color 0.3s;
        }
        
        .btn-secondary:hover {
            background: #555;
            color: white;
            text-decoration: none;
        }
        
        .form-group {
            margin: 1rem 0;
            text-align: left;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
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
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-gold);
        }
        
        .redirect-info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-weight: 500;
        }
        
        .user-welcome {
            background: linear-gradient(135deg, var(--accent-gold), #b8860b);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .liens-utiles {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #eee;
        }
        
        .liens-utiles a {
            color: var(--accent-gold);
            text-decoration: none;
            font-weight: 500;
            margin: 0 15px;
        }
        
        .liens-utiles a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .btn-primary,
            .btn-secondary {
                display: block;
                width: 100%;
                margin: 10px 0;
            }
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
        <div class="verification-container">
            
            <?php if($verification_reussie): ?>
                
                <!-- Vérification réussie -->
                <div class="icon success-icon">✓</div>
                <h1 style="color: var(--primary-color); margin-bottom: 1rem;">Email vérifié avec succès</h1>
                
                <div class="user-welcome">
                    <h3>Bienvenue chez L'Éveil des Sens !</h3>
                    <p>Bonjour <strong><?php echo htmlspecialchars($user_data['civilite'] . ' ' . $user_data['prenom'] . ' ' . $user_data['nom']); ?></strong></p>
                    <p>Votre compte est maintenant activé.</p>
                </div>
                
                <div class="success">
                    <h4>Compte activé avec succès</h4>
                    <p>Votre adresse email <strong><?php echo htmlspecialchars($user_data['mail']); ?></strong> a été vérifiée.</p>
                    <p>Vous pouvez maintenant vous connecter et profiter de tous nos services :</p>
                    <ul style="text-align: left; display: inline-block; margin-top: 1rem;">
                        <li>Réservation de tables en ligne</li>
                        <li>Consultation de vos réservations</li>
                        <li>Accès à nos offres exclusives</li>
                        <li>Newsletter personnalisée</li>
                    </ul>
                </div>
                
                <div class="redirect-info">
                    <p><strong>Prêt à découvrir notre univers gastronomique ?</strong></p>
                </div>
                
                <a href="./connexion.php" class="btn-primary">Se connecter maintenant</a>
                <a href="./reservation.html" class="btn-secondary">Faire une réservation</a>
                
            <?php elseif($email_renvoye): ?>
                
                <!-- Email renvoyé -->
                <div class="icon success-icon">📧</div>
                <h1 style="color: var(--primary-color); margin-bottom: 1rem;">Nouvel email envoyé</h1>
                
                <div class="success">
                    <h4>Email de vérification renvoyé</h4>
                    <p>Un nouveau lien de vérification a été envoyé à votre adresse email.</p>
                    <p>Vérifiez votre boîte de réception et vos courriers indésirables.</p>
                </div>
                
                <div class="info-box">
                    <p><strong>Le nouveau lien expire dans 24 heures.</strong></p>
                </div>
                
            <?php else: ?>
                
                <!-- Erreur de vérification -->
                <div class="icon error-icon">✗</div>
                <h1 style="color: var(--primary-color); margin-bottom: 1rem;">Problème de vérification</h1>
                
                <div class="error">
                    <h4>Vérification impossible</h4>
                    <p><?php echo htmlspecialchars($erreur); ?></p>
                </div>
                
                <?php if(strpos($erreur, 'expiré') !== false): ?>
                    
                    <div class="warning-box">
                        <h4>Lien expiré</h4>
                        <p>Les liens de vérification ne sont valides que 24 heures après l'inscription.</p>
                        <p>Vous devrez créer un nouveau compte.</p>
                    </div>
                    
                    <a href="./inscription.php" class="btn-primary">Créer un nouveau compte</a>
                    
                <?php elseif(strpos($erreur, 'déjà été vérifiée') !== false): ?>
                    
                    <div class="info-box">
                        <h4>Compte déjà activé</h4>
                        <p>Votre email a déjà été vérifié. Vous pouvez vous connecter directement.</p>
                    </div>
                    
                    <a href="./connexion.php" class="btn-primary">Se connecter</a>
                    
                <?php else: ?>
                    
                    <div class="warning-box">
                        <h4>Besoin d'aide ?</h4>
                        <p>Si vous avez créé un compte récemment, vous pouvez demander un nouveau lien de vérification.</p>
                    </div>
                    
                    <!-- Formulaire de renvoi d'email -->
                    <form method="POST" action="" style="margin: 2rem 0;">
                        <div class="form-group">
                            <label for="email">Votre adresse email :</label>
                            <input type="email" 
                                    name="email" 
                                    id="email" 
                                    required 
                                    placeholder="votre@email.com"
                                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        
                        <button type="submit" name="renvoyer_email" class="btn-secondary">
                            Renvoyer l'email de vérification
                        </button>
                    </form>
                    
                    <div class="info-box">
                        <p><strong>Autres solutions :</strong></p>
                        <ul style="text-align: left; display: inline-block;">
                            <li>Vérifiez vos courriers indésirables/spam</li>
                            <li>Assurez-vous d'utiliser le bon lien</li>
                            <li>Contactez-nous si le problème persiste</li>
                        </ul>
                    </div>
                    
                <?php endif; ?>
                
            <?php endif; ?>
            
            <!-- Liens utiles -->
            <div class="liens-utiles">
                <a href="./index.html">Retour à l'accueil</a>
                
                <?php if(!$verification_reussie): ?>
                    <a href="./connexion.php">Se connecter</a>
                    <a href="./inscription.php">Créer un compte</a>
                <?php endif; ?>
                
                <a href="./contact.html">Nous contacter</a>
            </div>
            
            <?php if($verification_reussie): ?>
                <div style="margin-top: 3rem; padding: 2rem; background: #f9f9f9; border-radius: 8px;">
                    <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">Prochaines étapes</h4>
                    <p class="sans-serif" style="color: #666;">
                        Maintenant que votre compte est activé, découvrez notre carte exceptionnelle, 
                        réservez votre table pour une expérience gastronomique inoubliable, 
                        et rejoignez notre communauté d'amateurs de haute cuisine française.
                    </p>
                </div>
            <?php endif; ?>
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
        // Mise en évidence du champ email au focus
        document.getElementById('email')?.addEventListener('focus', function() {
            this.style.borderColor = 'var(--accent-gold)';
        });
        
        // Message de confirmation avant renvoi d'email
        document.querySelector('form')?.addEventListener('submit', function(e) {
            if(!confirm('Voulez-vous vraiment renvoyer l\'email de vérification à cette adresse ?')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Auto-focus sur le champ email si présent
        window.addEventListener('load', function() {
            const emailField = document.getElementById('email');
            if(emailField) {
                emailField.focus();
            }
        });
    </script>
</body>
</html>