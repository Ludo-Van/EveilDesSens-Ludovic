<?php
$pageTitle = "Réservation - L'Éveil des Sens";

// Démarrer la session sécurisée
session_start();

// Inclure les fichiers nécessaires
require_once 'connexionbdd.php';
require_once 'config/config.php';

// VÉRIFICATION DE CONNEXION OBLIGATOIRE
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["connecte"])) {
    // Rediriger vers la page de connexion avec un paramètre de redirection
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ./connexion.php?redirect=" . $current_url);
    exit;
}

// Vérifier si les services existent, sinon utiliser les classes intégrées
$useIntegratedServices = false;
if (!file_exists('services/EmailService.php') || !file_exists('services/CreneauManager.php')) {
    $useIntegratedServices = true;
}

// Inclure les services si disponibles
if (!$useIntegratedServices) {
    require_once 'services/EmailService.php';
    require_once 'services/CreneauManager.php';
}

// Fonctions utilitaires spécifiques à cette page
if (!function_exists('validateCSRF')) {
    function validateCSRF($token) {
        return isset($_SESSION["csrf_token"]) && hash_equals($_SESSION["csrf_token"], $token);
    }
}

if (!function_exists('regenerateCSRF')) {
    function regenerateCSRF() {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
}

// Génération token CSRF
if(!isset($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$reservation_confirmee = false;
$erreur = '';
$erreur_email = '';

/**
 * Gestionnaire de créneaux pour les réservations (version intégrée si service pas disponible)
 */
if ($useIntegratedServices && !class_exists('CreneauManager')) {
    class CreneauManager {
        private $connexion;
        
        // Configuration des créneaux par jour
        private $capacites = [
            'lundi' => 0,      // Fermé
            'mardi' => 40,     // 40 couverts
            'mercredi' => 40,
            'jeudi' => 40,
            'vendredi' => 50,  // Plus de capacité le weekend
            'samedi' => 50,
            'dimanche' => 0    // Fermé
        ];
        
        // Créneaux disponibles
        private $creneaux_disponibles = [
            '19:00', '19:30', '20:00', '20:30', '21:00', '21:30'
        ];
        
        public function __construct($connexion) {
            $this->connexion = $connexion;
        }
        
        /**
         * Vérifier la disponibilité d'un créneau
         */
        public function verifierDisponibilite($date, $heure, $nb_personnes) {
            try {
                // Vérifier si le restaurant est ouvert ce jour
                $jour_semaine = $this->getJourSemaine($date);
                if ($this->capacites[$jour_semaine] == 0) {
                    return [
                        'disponible' => false,
                        'message' => 'Le restaurant est fermé ce jour-là.'
                    ];
                }
                
                // Vérifier si l'heure est dans les créneaux autorisés
                if (!in_array($heure, $this->creneaux_disponibles)) {
                    return [
                        'disponible' => false,
                        'message' => 'Créneau horaire non disponible.'
                    ];
                }
                
                // Calculer l'occupation actuelle
                $occupation_actuelle = $this->getOccupationCreneau($date, $heure);
                $capacite_max = $this->capacites[$jour_semaine];
                
                if (($occupation_actuelle + $nb_personnes) > $capacite_max) {
                    return [
                        'disponible' => false,
                        'message' => 'Plus de place disponible pour ce créneau.',
                        'places_restantes' => max(0, $capacite_max - $occupation_actuelle)
                    ];
                }
                
                return [
                    'disponible' => true,
                    'places_restantes' => $capacite_max - $occupation_actuelle - $nb_personnes
                ];
                
            } catch (Exception $e) {
                error_log("Erreur vérification disponibilité: " . $e->getMessage());
                return [
                    'disponible' => false,
                    'message' => 'Erreur technique lors de la vérification.'
                ];
            }
        }
        
        /**
         * Vérifier et effectuer une réservation
         */
        public function verifierEtReserver($date, $heure, $nb_personnes, $donnees_reservation) {
            try {
                // Commencer une transaction
                $this->connexion->beginTransaction();
                
                // Vérifier la disponibilité
                $verification = $this->verifierDisponibilite($date, $heure, $nb_personnes);
                
                if (!$verification['disponible']) {
                    $this->connexion->rollBack();
                    return [
                        'success' => false,
                        'message' => $verification['message']
                    ];
                }
                
                // Effectuer la réservation
                $token_annulation = bin2hex(random_bytes(16));
                
                $sql = "INSERT INTO reservations (nom, prenom, email, telephone, date_reservation, heure_reservation, 
                        nombre_personnes, occasion, menu_preference, remarques, user_id, token_annulation, statut, date_creation) 
                        VALUES (:nom, :prenom, :email, :telephone, :date_reservation, :heure_reservation, 
                        :nombre_personnes, :occasion, :menu_preference, :remarques, :user_id, :token_annulation, 'en_attente', NOW())";
                
                $stmt = $this->connexion->prepare($sql);
                $result = $stmt->execute([
                    'nom' => $donnees_reservation['nom'],
                    'prenom' => $donnees_reservation['prenom'],
                    'email' => $donnees_reservation['email'],
                    'telephone' => $donnees_reservation['telephone'],
                    'date_reservation' => $date,
                    'heure_reservation' => $heure,
                    'nombre_personnes' => $nb_personnes,
                    'occasion' => $donnees_reservation['occasion'],
                    'menu_preference' => $donnees_reservation['menu_preference'],
                    'remarques' => $donnees_reservation['remarques'],
                    'user_id' => $donnees_reservation['user_id'],
                    'token_annulation' => $token_annulation
                ]);
                
                if ($result) {
                    $reservation_id = $this->connexion->lastInsertId();
                    $this->connexion->commit();
                    
                    return [
                        'success' => true,
                        'reservation_id' => $reservation_id,
                        'token_annulation' => $token_annulation
                    ];
                } else {
                    $this->connexion->rollBack();
                    return [
                        'success' => false,
                        'message' => 'Erreur lors de l\'enregistrement de la réservation.'
                    ];
                }
                
            } catch (Exception $e) {
                $this->connexion->rollBack();
                error_log("Erreur réservation: " . $e->getMessage());
                return [
                    'success' => false,
                    'message' => 'Erreur technique lors de la réservation.'
                ];
            }
        }
        
        /**
         * Obtenir l'occupation d'un créneau spécifique
         */
        private function getOccupationCreneau($date, $heure) {
            $sql = "SELECT COALESCE(SUM(nombre_personnes), 0) as occupation 
                    FROM reservations 
                    WHERE date_reservation = :date 
                    AND heure_reservation = :heure 
                    AND statut IN ('en_attente', 'confirmee')";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['date' => $date, 'heure' => $heure]);
            
            return (int)$stmt->fetchColumn();
        }
        
        /**
         * Obtenir le jour de la semaine en français
         */
        private function getJourSemaine($date) {
            $jours = [
                1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 
                4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'
            ];
            
            $jour_numero = (int)date('N', strtotime($date));
            return $jours[$jour_numero];
        }
    }
}

/**
 * Service Email simple (version intégrée si service pas disponible)
 */
if ($useIntegratedServices && !class_exists('EmailService')) {
    class EmailService {
        public function envoyerConfirmationReservation($reservation_data) {
            try {
                $to = $reservation_data['email'];
                $subject = "Confirmation de réservation - L'Éveil des Sens";
                $message = "Bonjour " . $reservation_data['prenom'] . " " . $reservation_data['nom'] . ",\n\n";
                $message .= "Votre réservation a bien été enregistrée :\n";
                $message .= "Date : " . date('d/m/Y', strtotime($reservation_data['date_reservation'])) . "\n";
                $message .= "Heure : " . $reservation_data['heure_reservation'] . "\n";
                $message .= "Nombre de personnes : " . $reservation_data['nombre_personnes'] . "\n\n";
                $message .= "Nous vous confirmerons les détails sous 24h ouvrées.\n\n";
                $message .= "Merci de votre confiance,\nL'équipe de L'Éveil des Sens";
                
                $headers = [
                    'From: noreply@eveil-des-sens.fr',
                    'Reply-To: contact@eveil-des-sens.fr',
                    'Content-Type: text/plain; charset=UTF-8'
                ];
                
                // En environnement de développement, juste logger
                if (defined('DEBUG_MODE') && DEBUG_MODE) {
                    error_log("EMAIL SIMULATION - To: $to, Subject: $subject");
                    return ['success' => true];
                }
                
                $result = mail($to, $subject, $message, implode("\r\n", $headers));
                return ['success' => $result];
                
            } catch (Exception $e) {
                error_log("Erreur envoi email: " . $e->getMessage());
                return ['success' => false, 'error' => $e->getMessage()];
            }
        }
    }
}

// Traitement du formulaire de réservation
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserver'])) {
    // Validation CSRF
    if(!validateCSRF($_POST['csrf_token'] ?? '')) {
        $erreur = "Erreur de sécurité. Veuillez réessayer.";
    } else {
        // Créer les instances nécessaires
        $creneauManager = new CreneauManager($connexion);
        
        // Utiliser le vrai EmailService si disponible, sinon le fallback
        if (!$useIntegratedServices) {
            $emailService = new EmailService($connexion);
        } else {
            $emailService = new EmailService();
        }
        
        // Validation et nettoyage des données
        $clean_func = function_exists('sanitizeInput') ? 'sanitizeInput' : 'htmlspecialchars';
        
        $donnees_reservation = [
            'nom' => $clean_func($_POST['nom'] ?? '', 'text'),
            'prenom' => $clean_func($_POST['prenom'] ?? '', 'text'),
            'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL),
            'telephone' => $clean_func($_POST['telephone'] ?? '', 'text'),
            'occasion' => $clean_func($_POST['occasion'] ?? '', 'text'),
            'menu_preference' => $clean_func($_POST['menu-preference'] ?? '', 'text'),
            'remarques' => $clean_func($_POST['remarques'] ?? '', 'text'),
            'user_id' => $_SESSION["user_id"] // Toujours défini maintenant
        ];
        
        // Si sanitizeInput n'existe pas, utiliser htmlspecialchars
        if ($clean_func === 'htmlspecialchars') {
            foreach ($donnees_reservation as $key => $value) {
                if ($key !== 'user_id' && $key !== 'email') {
                    $donnees_reservation[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
                }
            }
        }
        
        $date_reservation = $_POST['date'] ?? '';
        $heure_reservation = $_POST['heure'] ?? '';
        $nombre_personnes = (int)($_POST['convives'] ?? 0);
        $newsletter = isset($_POST['newsletter']) ? 1 : 0;
        
        // Validations
        if (empty($donnees_reservation['nom']) || empty($donnees_reservation['prenom']) || 
            empty($donnees_reservation['email']) || empty($donnees_reservation['telephone']) || 
            empty($date_reservation) || empty($heure_reservation) || $nombre_personnes <= 0) {
            $erreur = "Veuillez remplir tous les champs obligatoires.";
        } elseif (!filter_var($donnees_reservation['email'], FILTER_VALIDATE_EMAIL)) {
            $erreur = "Adresse email invalide.";
        } elseif (strtotime($date_reservation) < strtotime(date('Y-m-d'))) {
            $erreur = "La date de réservation ne peut pas être dans le passé.";
        } else {
            // Tentative de réservation avec gestion des conflits
            $result = $creneauManager->verifierEtReserver(
                $date_reservation,
                $heure_reservation,
                $nombre_personnes,
                $donnees_reservation
            );
            
            if ($result['success']) {
                // Préparer les données pour l'email
                $reservation_data = array_merge($donnees_reservation, [
                    'id' => $result['reservation_id'],
                    'token_annulation' => $result['token_annulation'],
                    'date_reservation' => $date_reservation,
                    'heure_reservation' => $heure_reservation,
                    'nombre_personnes' => $nombre_personnes
                ]);
                
                // Envoyer confirmation au client avec le bon service
                $email_result = $emailService->envoyerConfirmationReservation($reservation_data);
                
                if ($email_result && $email_result['success']) {
                    $reservation_confirmee = true;
                    
                    // Log de la réservation réussie
                    if (function_exists('logError')) {
                        logError("Nouvelle réservation - User: " . $_SESSION['user_id'] . 
                                ", Email: " . $donnees_reservation['email'] . 
                                ", Date: " . $date_reservation . " " . $heure_reservation, 
                                'reservations.log', 'INFO');
                    }
                } else {
                    // La réservation est créée mais l'email a échoué
                    $reservation_confirmee = true;
                    $erreur_email = "Réservation enregistrée mais erreur d'envoi de confirmation.";
                    
                    // Log de l'erreur email
                    if (function_exists('logError')) {
                        $error_msg = $email_result['message'] ?? 'Erreur inconnue';
                        logError("Erreur envoi email réservation - " . $error_msg, 'email_errors.log', 'WARNING');
                    }
                }
                
                // Gestion de la newsletter
                if ($newsletter && $reservation_confirmee) {
                    try {
                        $sql_newsletter = "INSERT IGNORE INTO newsletter_subscriptions (email, date_inscription) VALUES (:email, NOW())";
                        $stmt_newsletter = $connexion->prepare($sql_newsletter);
                        $stmt_newsletter->execute(['email' => $donnees_reservation['email']]);
                    } catch (Exception $e) {
                        error_log("Erreur inscription newsletter: " . $e->getMessage());
                    }
                }
                
            } else {
                $erreur = $result['message'];
            }
        }
        
        // Régénérer le token CSRF
        regenerateCSRF();
    }
}

// Définir la date minimum (aujourd'hui)
$date_min = date('Y-m-d');

include 'includes/header.php';
?>

<?php include 'includes/carousel.php'; ?>

<!-- Message de bienvenue utilisateur connecté -->
<div class="user-welcome" style="background: #e8f5e8; border: 1px solid #4caf50; padding: 15px; margin: 20px; border-radius: 8px; text-align: center;">
    <p>Bonjour <strong><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom'], ENT_QUOTES, 'UTF-8'); ?></strong> ! 
    Vous pouvez maintenant effectuer votre réservation en ligne.</p>
</div>

<!-- Messages de confirmation/erreur -->
<?php if($reservation_confirmee): ?>
    <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 20px; margin: 20px; border-radius: 8px; text-align: center;">
        <h3>✅ Réservation confirmée !</h3>
        <p>Votre demande de réservation a bien été enregistrée. Nous vous confirmerons les détails par email sous 24h ouvrées.</p>
        <?php if(!empty($erreur_email)): ?>
            <p style="color: #856404; background: #fff3cd; padding: 10px; border-radius: 4px; margin-top: 10px;">
                ⚠️ <?php echo htmlspecialchars($erreur_email, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>
        <p><strong>Merci de votre confiance !</strong></p>
        
        <!-- Information sur le service utilisé en mode debug -->
        <?php if(DEBUG_MODE): ?>
            <p style="font-size: 0.9em; color: #666; margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                <strong>Mode debug :</strong> 
                Email envoyé via <?php echo $useIntegratedServices ? 'Service intégré (mail())' : 'EmailService (PHPMailer)'; ?>
            </p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if(!empty($erreur)): ?>
    <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px; text-align: center;">
        <p><strong>Erreur :</strong> <?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
<?php endif; ?>

<!-- Section Contact Rapide -->
<div class="content-section" aria-label="Section de contact rapide">
    <h2 class="section-title">Réservez dès maintenant</h2>
    
    <div class="grid">
        <div class="card">
            <h3>📞 Réservation par téléphone</h3>
            <div class="contact-info">
                <div class="phone">+33 3 27 64 85 92</div>
                <p class="sans-serif">
                    <strong>Horaires :</strong><br>
                    Du mardi au samedi<br>
                    10h00 - 18h00
                </p>
                <p class="sans-serif" style="margin-top: 1rem; color: var(--text-light);">
                    Notre équipe se fera un plaisir de vous conseiller et de répondre à toutes vos demandes spécifiques.
                </p>
            </div>
        </div>
        
        <div class="card">
            <h3>✉️ Réservation par email</h3>
            <div class="contact-info">
                <div class="email">reservation@eveil-des-sens.fr</div>
                <p class="sans-serif">
                    <strong>Délai de réponse :</strong><br>
                    Sous 24h ouvrées
                </p>
                <p class="sans-serif" style="margin-top: 1rem; color: var(--text-light);">
                    Précisez vos préférences, allergies et demandes particulières dans votre message.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Formulaire de Réservation -->
<div class="content-section" aria-label="Section de formulaire de réservation">
    <div class="card" style="max-width: 800px; margin: 0 auto;">
        <h3 style="text-align: center; margin-bottom: 2rem;">📝 Formulaire de Réservation</h3>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="grid">
                <div class="form-group">
                    <label for="nom">Nom <span class="required">*</span></label>
                    <input type="text" id="nom" name="nom" required placeholder="Votre nom de famille" 
                           value="<?php echo isset($_SESSION['nom']) ? htmlspecialchars($_SESSION['nom'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="prenom">Prénom <span class="required">*</span></label>
                    <input type="text" id="prenom" name="prenom" required placeholder="Votre prénom"
                           value="<?php echo isset($_SESSION['prenom']) ? htmlspecialchars($_SESSION['prenom'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                </div>
            </div>
            
            <div class="grid">
                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" required placeholder="votre@email.com"
                           value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="telephone">Téléphone <span class="required">*</span></label>
                    <input type="tel" id="telephone" name="telephone" required placeholder="+33 X XX XX XX XX">
                </div>
            </div>

            <div class="grid">
                <div class="form-group">
                    <label for="date">Date de réservation <span class="required">*</span></label>
                    <input type="date" id="date" name="date" required min="<?php echo $date_min; ?>">
                </div>
                <div class="form-group">
                    <label for="heure">Heure souhaitée <span class="required">*</span></label>
                    <select id="heure" name="heure" required>
                        <option value="">Choisir une heure</option>
                        <option value="19:00">19h00</option>
                        <option value="19:30">19h30</option>
                        <option value="20:00">20h00</option>
                        <option value="20:30">20h30</option>
                        <option value="21:00">21h00</option>
                        <option value="21:30">21h30</option>
                    </select>
                </div>
            </div>

            <div class="grid">
                <div class="form-group">
                    <label for="convives">Nombre de convives <span class="required">*</span></label>
                    <select id="convives" name="convives" required>
                        <option value="">Nombre de personnes</option>
                        <option value="1">1 personne</option>
                        <option value="2">2 personnes</option>
                        <option value="3">3 personnes</option>
                        <option value="4">4 personnes</option>
                        <option value="5">5 personnes</option>
                        <option value="6">6 personnes</option>
                        <option value="7">7 personnes</option>
                        <option value="8">8 personnes</option>
                        <option value="plus">Plus de 8 personnes</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="occasion">Occasion spéciale</label>
                    <select id="occasion" name="occasion">
                        <option value="">Aucune occasion particulière</option>
                        <option value="anniversaire">Anniversaire</option>
                        <option value="romantique">Dîner romantique</option>
                        <option value="affaires">Repas d'affaires</option>
                        <option value="famille">Repas de famille</option>
                        <option value="celebration">Célébration</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="menu-preference">Préférence de menu</label>
                <select id="menu-preference" name="menu-preference">
                    <option value="">Aucune préférence</option>
                    <option value="decouverte">Menu Découverte (68€)</option>
                    <option value="degustation">Menu Dégustation (125€)</option>
                    <option value="ala-carte">À la carte</option>
                    <option value="conseil">Conseil du chef</option>
                </select>
            </div>

            <div class="form-group">
                <label for="remarques">Remarques ou demandes particulières</label>
                <textarea id="remarques" name="remarques" rows="4" placeholder="Allergies alimentaires, préférences alimentaires, demandes spéciales, accessibilité..."></textarea>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="newsletter" name="newsletter">
                <label for="newsletter">Je souhaite recevoir la newsletter avec nos actualités et événements spéciaux</label>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="conditions" name="conditions" required>
                <label for="conditions">
                    J'accepte les <a href="cgu.php" style="color: var(--accent-gold);">conditions générales</a> 
                    et la <a href="pdconf.php" style="color: var(--accent-gold);">politique de confidentialité</a> <span class="required">*</span>
                </label>
            </div>

            <button type="submit" name="reserver" class="cta-button" style="width: 100%; margin-top: 2rem; font-size: 1.1rem;">
                🍽️ Réserver ma table
            </button>
        </form>
    </div>
</div>

<!-- Section Informations Pratiques -->
<section class="info-section" aria-label="Section d'informations pratiques">
    <div class="info-content">
        <h2 style="text-align: center; color: var(--accent-gold); margin-bottom: 2rem;">Informations Pratiques</h2>
        
        <div class="info-grid">
            <div class="info-item">
                <h4>Horaires de Service</h4>
                <p class="sans-serif">
                    <strong>Déjeuner :</strong> 12h00 - 14h00<br>
                    <strong>Dîner :</strong> 19h00 - 22h00<br>
                    <strong>Fermé :</strong> Dimanche et lundi
                </p>
            </div>
            
            <div class="info-item">
                <h4>📋 Conditions de Réservation</h4>
                <p class="sans-serif">
                    • Réservation recommandée<br>
                    • Confirmation par email sous 24h<br>
                    • Annulation gratuite jusqu'à 24h avant
                </p>
            </div>
            
            <div class="info-item">
                <h4>👔 Code Vestimentaire</h4>
                <p class="sans-serif">
                    Tenue correcte exigée<br>
                    • Veste recommandée pour messieurs<br>
                    • Tenue décontractée chic acceptée
                </p>
            </div>
            
            <div class="info-item">
                <h4>🎉 Événements Spéciaux</h4>
                <p class="sans-serif">
                    Nous organisons vos célébrations<br>
                    • Anniversaires<br>
                    • Repas d'affaires<br>
                    • Événements privés
                </p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>