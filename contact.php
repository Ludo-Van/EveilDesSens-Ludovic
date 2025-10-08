<?php
$pageTitle = "Contact - L'Éveil des Sens";
require_once 'connexionbdd.php';

// Génération token CSRF
if(!isset($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message_envoye = false;
$erreur = '';

// Traitement du formulaire de contact
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyer_message'])) {
    // Vérification token CSRF
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $erreur = "Erreur de sécurité. Veuillez réessayer.";
    } else {
        // Validation et nettoyage des données
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $telephone = trim($_POST['telephone'] ?? '');
        $sujet = trim($_POST['sujet'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $newsletter = isset($_POST['newsletter']) ? 1 : 0;
        $ip_adresse = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];

        // Validation des champs obligatoires
        if(empty($nom) || empty($email) || empty($sujet) || empty($message)) {
            $erreur = "Veuillez remplir tous les champs obligatoires.";
        } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = "Adresse email invalide.";
        } elseif(!isset($_POST['rgpd-consent'])) {
            $erreur = "Vous devez accepter la politique de confidentialité.";
        } else {
            try {
                // Insertion en base de données
                $sql = "INSERT INTO messages (nom, prenom, email, telephone, sujet, message, newsletter, ip_adresse, user_agent) 
                        VALUES (:nom, :prenom, :email, :telephone, :sujet, :message, :newsletter, :ip_adresse, :user_agent)";
                $stmt = $connexion->prepare($sql);
                $result = $stmt->execute([
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'telephone' => $telephone,
                    'sujet' => $sujet,
                    'message' => $message,
                    'newsletter' => $newsletter,
                    'ip_adresse' => $ip_adresse,
                    'user_agent' => $user_agent
                ]);
                
                if ($result) {
                    $message_envoye = true;
                    
                    if (class_exists('EmailService')) {
                        try {
                            $emailService = new EmailService();
                            $message_data = [
                                'nom' => $nom,
                                'prenom' => $prenom,
                                'email' => $email,
                                'telephone' => $telephone,
                                'sujet' => $sujet,
                                'message' => $message
                            ];
                            
                            $emailService->envoyerNotificationEquipe($message_data);
                        } catch (Exception $e) {
                            // Log l'erreur mais ne pas faire échouer l'envoi
                            error_log("Erreur envoi email notification : " . $e->getMessage());
                        }
                    }
                    
                    // Régénération du token CSRF
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }
                
            } catch(PDOException $e) {
                $erreur = "Erreur lors de l'envoi du message. Veuillez réessayer.";
                error_log("Erreur contact : " . $e->getMessage());
            }
        }
    }
}

include 'includes/header.php';
?>

<?php include 'includes/carousel.php'; ?>

<!-- Messages de confirmation/erreur -->
<?php if($message_envoye): ?>
    <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 20px; border-radius: 5px; text-align: center;">
        <h3>Message envoyé avec succès !</h3>
        <p>Nous vous répondrons dans les plus brefs délais.</p>
    </div>
<?php endif; ?>

<?php if(!empty($erreur)): ?>
    <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px; text-align: center;">
        <p><strong>Erreur :</strong> <?php echo htmlspecialchars($erreur); ?></p>
    </div>
<?php endif; ?>

<!-- Informations de Contact -->
<div class="content-section" aria-label="Section de contact avec un formulaire">
    <h2 class="section-title">Nous Contacter</h2>
    
    <div class="grid">
        <div class="card">
            <h3>📍 Adresse</h3>
            <div class="contact-item">
                <div class="contact-icon">🛏️</div>
                <div class="contact-info">
                    <strong>L'Éveil des Sens</strong>
                    <span>15 Avenue de la Gastronomie<br>59600 Maubeuge<br>France</span>
                </div>
            </div>
            <div class="contact-item">
                <div class="contact-icon">🚗</div>
                <div class="contact-info">
                    <strong>Parking</strong>
                    <span>Parking privé gratuit<br>Service voiturier disponible</span>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h3>📞 Téléphone & Email</h3>
            <div class="contact-item">
                <div class="contact-icon">📞</div>
                <div class="contact-info">
                    <strong>+33 3 27 64 85 92</strong>
                    <span>Réservations et renseignements</span>
                </div>
            </div>
            <div class="contact-item">
                <div class="contact-icon">✉️</div>
                <div class="contact-info">
                    <strong>contact@eveil-des-sens.fr</strong>
                    <span>Contact général</span>
                </div>
            </div>
            <div class="contact-item">
                <div class="contact-icon">🍽️</div>
                <div class="contact-info">
                    <strong>reservation@eveil-des-sens.fr</strong>
                    <span>Réservations exclusivement</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Formulaire de Contact -->
<div class="content-section" aria-label="Section du formulaire de contact">
    <div class="card" style="max-width: 800px; margin: 0 auto;">
        <h3 style="text-align: center; margin-bottom: 2rem;">📝 Formulaire de Contact</h3>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="grid">
                <div class="form-group">
                    <label for="contact-nom">Nom <span class="required">*</span></label>
                    <input type="text" id="contact-nom" name="nom" required placeholder="Votre nom" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="contact-prenom">Prénom</label>
                    <input type="text" id="contact-prenom" name="prenom" placeholder="Votre prénom" value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="grid">
                <div class="form-group">
                    <label for="contact-email">Email <span class="required">*</span></label>
                    <input type="email" id="contact-email" name="email" required placeholder="votre@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="contact-telephone">Téléphone</label>
                    <input type="tel" id="contact-telephone" name="telephone" placeholder="+33 X XX XX XX XX" value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="contact-sujet">Sujet <span class="required">*</span></label>
                <select id="contact-sujet" name="sujet" required>
                    <option value="">Choisir un sujet</option>
                    <option value="reservation" <?php echo (($_POST['sujet'] ?? '') === 'reservation') ? 'selected' : ''; ?>>Réservation</option>
                    <option value="information" <?php echo (($_POST['sujet'] ?? '') === 'information') ? 'selected' : ''; ?>>Demande d'information</option>
                    <option value="evenement" <?php echo (($_POST['sujet'] ?? '') === 'evenement') ? 'selected' : ''; ?>>Organisation d'événement privé</option>
                    <option value="presse" <?php echo (($_POST['sujet'] ?? '') === 'presse') ? 'selected' : ''; ?>>Demande presse / média</option>
                    <option value="partenariat" <?php echo (($_POST['sujet'] ?? '') === 'partenariat') ? 'selected' : ''; ?>>Proposition de partenariat</option>
                    <option value="reclamation" <?php echo (($_POST['sujet'] ?? '') === 'reclamation') ? 'selected' : ''; ?>>Réclamation / Suggestion</option>
                    <option value="carriere" <?php echo (($_POST['sujet'] ?? '') === 'carriere') ? 'selected' : ''; ?>>Candidature spontanée</option>
                    <option value="autre" <?php echo (($_POST['sujet'] ?? '') === 'autre') ? 'selected' : ''; ?>>Autre demande</option>
                </select>
            </div>

            <div class="form-group">
                <label for="contact-message">Message <span class="required">*</span></label>
                <textarea id="contact-message" name="message" rows="6" required placeholder="Votre message détaillé..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="newsletter" name="newsletter" <?php echo isset($_POST['newsletter']) ? 'checked' : ''; ?>>
                <label for="newsletter">Je souhaite recevoir la newsletter avec les actualités du restaurant et les événements spéciaux</label>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="rgpd-consent" name="rgpd-consent" required>
                <label for="rgpd-consent">
                    J'accepte que mes données soient utilisées pour répondre à ma demande 
                    conformément à la <a href="pdconf.php" style="color: var(--accent-gold);">politique de confidentialité</a> <span class="required">*</span>
                </label>
            </div>

            <button type="submit" name="envoyer_message" class="cta-button" style="width: 100%; margin-top: 2rem; font-size: 1.1rem;">
                📧 Envoyer le message
            </button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>