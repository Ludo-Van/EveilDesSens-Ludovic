<?php
$pageTitle = "Inscription - L'Éveil des Sens";

session_start();
require_once 'connexionbdd.php';
require_once 'user.php';
require_once 'includes/security.php';
require_once 'config/config.php';

// Inclure le service d'email
require_once 'services/EmailService.php';

// Redirection si déjà connecté
if(isset($_SESSION["user_id"])) {
    header("Location: ./profil.php");
    exit;
}

// Initialisation des variables
$userManager = new UserManager($connexion);
$erreurs = [];
$succes = false;
$form_data = [];

// Génération token CSRF
if(!isset($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Traitement du formulaire
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Vérification token CSRF
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $erreurs[] = "Erreur de sécurité. Veuillez réessayer.";
    } 
    // Vérification brute force
    elseif($userManager->verifierBlocageIP($_SERVER['REMOTE_ADDR'])) {
        $erreurs[] = "Trop de tentatives. Veuillez patienter 1 heure.";
    }
    else {
        
        // Récupération et nettoyage des données
        $form_data = [
            'civilite' => trim($_POST['civilite'] ?? ''),
            'prenom' => Security::cleanInput($_POST['prenom'] ?? ''),
            'nom' => Security::cleanInput($_POST['nom'] ?? ''),
            'email' => Security::cleanInput($_POST['email'] ?? '', 'email'),
            'telephone' => Security::cleanInput($_POST['telephone'] ?? ''),
            'adresse' => Security::cleanInput($_POST['adresse'] ?? ''),
            'code_postal' => Security::cleanInput($_POST['code_postal'] ?? ''),
            'ville' => Security::cleanInput($_POST['ville'] ?? ''),
            'pays' => Security::cleanInput($_POST['pays'] ?? 'France'),
            'mot_de_passe' => $_POST['mot_de_passe'] ?? '',
            'confirmer_mdp' => $_POST['confirmer_mot_de_passe'] ?? '',
            'newsletter' => isset($_POST['newsletter']),
            'conditions' => isset($_POST['conditions'])
        ];
        
        // Validations
        if(!UserValidator::validerCivilite($form_data['civilite'])) {
            $erreurs[] = "Veuillez sélectionner une civilité.";
        }
        
        if(!UserValidator::validerNom($form_data['prenom'])) {
            $erreurs[] = "Le prénom doit contenir au moins 2 caractères.";
        }
        
        if(!UserValidator::validerNom($form_data['nom'])) {
            $erreurs[] = "Le nom doit contenir au moins 2 caractères.";
        }
        
        if(!UserValidator::validerEmail($form_data['email'])) {
            $erreurs[] = "Format d'email invalide.";
        }
        
        if(!empty($form_data['telephone']) && !UserValidator::validerTelephone($form_data['telephone'])) {
            $erreurs[] = "Format de téléphone invalide.";
        }
        
        if(!empty($form_data['code_postal']) && !UserValidator::validerCodePostal($form_data['code_postal'])) {
            $erreurs[] = "Code postal invalide (5 chiffres requis).";
        }
        
        if(!UserValidator::validerMotDePasse($form_data['mot_de_passe'])) {
            $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.";
        }
        
        if($form_data['mot_de_passe'] !== $form_data['confirmer_mdp']) {
            $erreurs[] = "Les mots de passe ne correspondent pas.";
        }
        
        if(!$form_data['conditions']) {
            $erreurs[] = "Vous devez accepter les conditions générales.";
        }
        
        // Vérification unicité email
        if(empty($erreurs) && $userManager->emailExiste($form_data['email'])) {
            $erreurs[] = "Cette adresse email est déjà utilisée.";
        }
        
        // Création du compte si pas d'erreurs
        if(empty($erreurs)) {
            // Sauvegarder l'email pour les logs avant toute manipulation
            $email_pour_logs = $form_data['email'];
            
            try {
                $result = $userManager->creerUtilisateur($form_data);
                
                if($result['success']) {
                    // Initialiser le service d'email
                    $emailService = new EmailService($connexion);
                    
                    // Préparer les données pour l'email de vérification
                    $user_data = [
                        'email' => $form_data['email'],
                        'prenom' => $form_data['prenom'],
                        'nom' => $form_data['nom'],
                        'token' => $result['token_verification']
                    ];
                    
                    // Envoyer l'email de vérification avec EmailService
                    $email_result = $emailService->envoyerVerificationEmail($user_data);
                    
                    if($email_result['success']) {
                        $succes = true;
                        $form_data = []; // Vider le formulaire
                        
                        // Log général
                        if (function_exists('logError')) {
                            logError("Nouvelle inscription réussie - Email: " . $email_pour_logs . " (IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'inconnu') . ")", 'inscriptions.log', 'INFO');
                        } else {
                            // Fallback si logError n'existe pas
                            error_log("Nouvelle inscription réussie - Email: " . $email_pour_logs);
                        }
                        
                    } else {
                        // L'utilisateur est créé mais l'email a échoué
                        $erreurs[] = "Compte créé mais erreur d'envoi de l'email de vérification : " . $email_result['message'];
                        if (function_exists('logError')) {
                            logError("Erreur envoi email vérification - Email: " . $email_pour_logs . " - " . $email_result['message'], 'email_errors.log', 'WARNING');
                        }
                    }
                } else {
                    $erreurs[] = $result['message'];
                }
                
            } catch(Exception $e) {
                if (function_exists('logError')) {
                    logError("Erreur inscription : " . $e->getMessage(), 'inscriptions.log', 'ERROR');
                } else {
                    error_log("Erreur inscription : " . $e->getMessage());
                }
                $erreurs[] = "Erreur technique lors de l'inscription. Veuillez réessayer.";
            }
        }
    }
    
    // Enregistrer tentative (succès/échec)
    $userManager->enregistrerTentativeConnexion(
        $_SERVER['REMOTE_ADDR'], 
        $form_data['email'] ?? 'non-fourni', 
        empty($erreurs)
    );
    
    // Régénération token CSRF
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

include 'includes/header.php';
?>

    <main>
        <div class="form-container">
            <h1 style="text-align: center; color: var(--accent-gold); margin-bottom: 2rem;">Créer votre compte</h1>
            
            <?php if($succes): ?>
                <div class="success">
                    <h3>✅ Inscription réussie !</h3>
                    <p>Votre compte a été créé avec succès. Un email de vérification vous a été envoyé.</p>
                    <p><strong>Vérifiez votre boîte de réception et vos courriers indésirables.</strong></p>
                    <p>Vous devrez confirmer votre adresse email avant de pouvoir vous connecter.</p>
                    <div style="margin-top: 1rem;">
                        <a href="./connexion.php" style="color: var(--accent-gold); font-weight: 600;">Se connecter après vérification</a>
                    </div>
                </div>
            <?php else: ?>
                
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
                
                <!-- Affichage d'informations sur la configuration email en mode debug -->
                <?php if(defined('DEBUG_MODE') && DEBUG_MODE): ?>
                    <div style="background: #e3f2fd; border: 1px solid #2196f3; padding: 15px; margin: 20px 0; border-radius: 5px; font-size: 0.9em;">
                        <strong>Mode développement - Info EmailService :</strong><br>
                        <?php 
                        try {
                            $testEmailService = new EmailService($connexion);
                            $testConfig = $testEmailService->testerConfiguration();
                            if($testConfig['success']) {
                                echo "✅ Configuration SMTP : OK<br>";
                                echo "Host: " . htmlspecialchars($testConfig['details']['host'] ?? 'Non défini') . "<br>";
                                echo "Port: " . htmlspecialchars($testConfig['details']['port'] ?? 'Non défini') . "<br>";
                            } else {
                                echo "❌ Configuration SMTP : " . htmlspecialchars($testConfig['message']) . "<br>";
                            }
                        } catch(Exception $e) {
                            echo "❌ Erreur EmailService : " . htmlspecialchars($e->getMessage());
                        }
                        ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <!-- Informations personnelles -->
                    <fieldset style="border: 2px solid var(--accent-gold); border-radius: 10px; padding: 1.5rem; margin-bottom: 2rem;">
                        <legend style="color: var(--accent-gold); font-weight: 600; padding: 0 1rem;">Informations personnelles</legend>
                        
                        <div class="form-group">
                            <label for="civilite">Civilité <span class="required">*</span></label>
                            <select name="civilite" id="civilite" required>
                                <option value="">Choisir</option>
                                <option value="M." <?php echo ($form_data['civilite'] ?? '') === 'M.' ? 'selected' : ''; ?>>Monsieur</option>
                                <option value="Mme" <?php echo ($form_data['civilite'] ?? '') === 'Mme' ? 'selected' : ''; ?>>Madame</option>
                                <option value="Mlle" <?php echo ($form_data['civilite'] ?? '') === 'Mlle' ? 'selected' : ''; ?>>Mademoiselle</option>
                            </select>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="prenom">Prénom <span class="required">*</span></label>
                                <input type="text" name="prenom" id="prenom" required 
                                        placeholder="Votre prénom" 
                                        value="<?php echo htmlspecialchars($form_data['prenom'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                        maxlength="100">
                            </div>
                            
                            <div class="form-group">
                                <label for="nom">Nom <span class="required">*</span></label>
                                <input type="text" name="nom" id="nom" required 
                                        placeholder="Votre nom de famille" 
                                        value="<?php echo htmlspecialchars($form_data['nom'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                        maxlength="100">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Adresse email <span class="required">*</span></label>
                            <input type="email" name="email" id="email" required 
                                    placeholder="votre@email.com" 
                                    value="<?php echo htmlspecialchars($form_data['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    maxlength="191">
                        </div>
                        
                        <div class="form-group">
                            <label for="telephone">Téléphone</label>
                            <input type="tel" name="telephone" id="telephone" 
                                    placeholder="+33 X XX XX XX XX" 
                                    value="<?php echo htmlspecialchars($form_data['telephone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    maxlength="20">
                        </div>
                    </fieldset>
                    
                    <!-- Adresse (optionnelle pour le devoir) -->
                    <fieldset style="border: 2px solid var(--accent-gold); border-radius: 10px; padding: 1.5rem; margin-bottom: 2rem;">
                        <legend style="color: var(--accent-gold); font-weight: 600; padding: 0 1rem;">Adresse (optionnelle)</legend>
                        
                        <div class="form-group">
                            <label for="adresse">Adresse</label>
                            <input type="text" name="adresse" id="adresse" 
                                    placeholder="Numéro et nom de rue" 
                                    value="<?php echo htmlspecialchars($form_data['adresse'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    maxlength="255">
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="code_postal">Code postal</label>
                                <input type="text" name="code_postal" id="code_postal" 
                                        placeholder="59000" 
                                        value="<?php echo htmlspecialchars($form_data['code_postal'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                        maxlength="5" pattern="[0-9]{5}">
                            </div>
                            
                            <div class="form-group">
                                <label for="ville">Ville</label>
                                <input type="text" name="ville" id="ville" 
                                        placeholder="Votre ville" 
                                        value="<?php echo htmlspecialchars($form_data['ville'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                        maxlength="100">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="pays">Pays</label>
                            <select name="pays" id="pays">
                                <option value="France" <?php echo ($form_data['pays'] ?? 'France') === 'France' ? 'selected' : ''; ?>>France</option>
                                <option value="Belgique" <?php echo ($form_data['pays'] ?? '') === 'Belgique' ? 'selected' : ''; ?>>Belgique</option>
                                <option value="Suisse" <?php echo ($form_data['pays'] ?? '') === 'Suisse' ? 'selected' : ''; ?>>Suisse</option>
                                <option value="Canada" <?php echo ($form_data['pays'] ?? '') === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                <option value="Autre" <?php echo ($form_data['pays'] ?? '') === 'Autre' ? 'selected' : ''; ?>>Autre</option>
                            </select>
                        </div>
                    </fieldset>
                    
                    <!-- Mot de passe -->
                    <fieldset style="border: 2px solid var(--accent-gold); border-radius: 10px; padding: 1.5rem; margin-bottom: 2rem;">
                        <legend style="color: var(--accent-gold); font-weight: 600; padding: 0 1rem;">Mot de passe</legend>
                        
                        <div class="form-group">
                            <label for="mot_de_passe">Mot de passe <span class="required">*</span></label>
                            <input type="password" name="mot_de_passe" id="mot_de_passe" required 
                                    placeholder="Votre mot de passe sécurisé"
                                    minlength="8">
                            <div class="password-requirements">
                                Minimum 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmer_mot_de_passe">Confirmer le mot de passe <span class="required">*</span></label>
                            <input type="password" name="confirmer_mot_de_passe" id="confirmer_mot_de_passe" required 
                                    placeholder="Confirmez votre mot de passe">
                        </div>
                    </fieldset>
                    
                    <!-- Options et conditions -->
                    <fieldset style="border: 2px solid var(--accent-gold); border-radius: 10px; padding: 1.5rem; margin-bottom: 2rem;">
                        <legend style="color: var(--accent-gold); font-weight: 600; padding: 0 1rem;">Options et conditions</legend>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="newsletter" name="newsletter" <?php echo ($form_data['newsletter'] ?? false) ? 'checked' : ''; ?>>
                            <label for="newsletter">
                                Je souhaite recevoir la newsletter avec les actualités du restaurant et les événements spéciaux
                            </label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="conditions" name="conditions" required>
                            <label for="conditions">
                                J'accepte les <a href="cgu.php" target="_blank" style="color: var(--accent-gold);">conditions générales d'utilisation</a> 
                                et la <a href="pdconf.php" target="_blank" style="color: var(--accent-gold);">politique de confidentialité</a> 
                                <span class="required">*</span>
                            </label>
                        </div>
                    </fieldset>
                    
                    <button type="submit" class="btn-inscription">
                        Créer mon compte
                    </button>
                </form>
                
            <?php endif; ?>
            
            <div class="liens-utiles">
                <p>Vous avez déjà un compte ?</p>
                <a href="./connexion.php">Se connecter</a>
                |
                <a href="./index.php">Retour à l'accueil</a>
            </div>
        </div>
    </main>

<style>
.form-container {
    max-width: 800px;
    margin: 2rem auto;
    padding: 2rem;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--text-dark, #2c3e50);
}

.required {
    color: #e74c3c;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--accent-gold, #d4af37);
}

.password-requirements {
    font-size: 0.85rem;
    color: #666;
    margin-top: 0.5rem;
    font-style: italic;
}

.checkbox-group {
    display: flex;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.checkbox-group input[type="checkbox"] {
    width: auto;
    margin-right: 0.5rem;
    margin-top: 0.25rem;
    flex-shrink: 0;
}

.checkbox-group label {
    margin-bottom: 0;
    font-weight: normal;
    line-height: 1.4;
}

.btn-inscription {
    width: 100%;
    padding: 1rem;
    background: linear-gradient(135deg, var(--accent-gold, #d4af37), #f4e4bc);
    color: #2c3e50;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.btn-inscription:hover {
    transform: translateY(-2px);
}

.success {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.error {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.liens-utiles {
    text-align: center;
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 1px solid #ddd;
}

.liens-utiles a {
    color: var(--accent-gold, #d4af37);
    text-decoration: none;
    font-weight: 600;
    margin: 0 0.5rem;
}

.liens-utiles a:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .form-container {
        margin: 1rem;
        padding: 1.5rem;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    fieldset {
        padding: 1rem !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>