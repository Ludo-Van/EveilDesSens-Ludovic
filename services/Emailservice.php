<?php
/**
 * Service d'envoi d'emails pour L'Éveil des Sens
 * Utilise PHPMailer pour l'envoi sécurisé d'emails
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class EmailService {
    private $mailer;
    private $smtp_config;
    private $from_email;
    private $from_name;
    private $connexion;
    
    /**
     * Constructeur - Initialize la configuration SMTP
     */
    public function __construct($connexion = null) {
        $this->connexion = $connexion;
        $this->loadConfiguration();
        $this->initializeMailer();
    }

    /**
     * Charge la configuration SMTP depuis les variables d'environnement ou config
     */
    private function loadConfiguration() {
        // Charge .env si présent
        $this->loadEnvFile();

        // Helpers pour fallback constants
        $env = fn($k, $fallback = null) => isset($_ENV[$k]) && $_ENV[$k] !== '' ? $_ENV[$k] : $fallback;

        // Fallback vers les constantes si l'env n'est pas défini
        $host = $env('SMTP_HOST', defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com');
        $port = (int) $env('SMTP_PORT', defined('SMTP_PORT') ? SMTP_PORT : 587);
        $user = $env('SMTP_USERNAME', defined('SMTP_USERNAME') ? SMTP_USERNAME : '');
        $pass = $env('SMTP_PASSWORD', defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '');
        $encStr = $env('SMTP_ENCRYPTION', defined('SMTP_SECURE') ? SMTP_SECURE : 'tls'); // 'tls' ou 'ssl'

        // PHPMailer accepte 'tls' / 'ssl' (ou constantes). On garde la chaîne.
        $encryption = ($encStr === 'ssl') ? 'ssl' : 'tls';

        $this->smtp_config = [
            'host'       => $host,
            'port'       => $port,
            'username'   => $user,
            'password'   => $pass,
            'encryption' => $encryption,
            'debug'      => (defined('DEBUG_MODE') && DEBUG_MODE) ? 2 : 0
        ];

        // From (fallback env -> constantes)
        $this->from_email = $env('SMTP_FROM_EMAIL', defined('EMAIL_FROM_ADDRESS') ? EMAIL_FROM_ADDRESS : $user);
        $this->from_name  = $env('SMTP_FROM_NAME',  defined('EMAIL_FROM_NAME')    ? EMAIL_FROM_NAME    : (defined('SITE_NAME') ? SITE_NAME : 'Site'));

        // Sécurité minimale: si user/pass vides, on log pour comprendre
        if (empty($this->smtp_config['username']) || empty($this->smtp_config['password'])) {
            error_log('[EmailService] SMTP username/password manquants (env et constantes non trouvés)');
        }
    }
    
    /**
     * Charge le fichier .env s'il existe
     */
    private function loadEnvFile() {
        $envFile = __DIR__ . '/../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    list($key, $value) = explode('=', $line, 2);
                    $_ENV[trim($key)] = trim($value, '"\'');
                }
            }
        }
    }
    
    /**
     * Initialise PHPMailer avec la configuration
     */
    private function initializeMailer() {
        $this->mailer = new PHPMailer(true);
        
        try {
            // Configuration serveur SMTP
            $this->mailer->isSMTP();
            $this->mailer->Host = $this->smtp_config['host'];
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = $this->smtp_config['username'];
            $this->mailer->Password = $this->smtp_config['password'];
            $this->mailer->SMTPSecure = $this->smtp_config['encryption'];
            $this->mailer->Port = $this->smtp_config['port'];
            $this->mailer->SMTPDebug = $this->smtp_config['debug'];
            
            // Configuration générale
            $this->mailer->setFrom($this->from_email, $this->from_name);
            $this->mailer->CharSet = 'UTF-8';
            $this->mailer->Encoding = 'base64';
            $this->mailer->isHTML(true);
            
        } catch (Exception $e) {
            if (function_exists('logError')) {
                logError("Erreur initialisation PHPMailer: " . $e->getMessage(), 'email.log');
            } else {
                error_log("Erreur initialisation PHPMailer: " . $e->getMessage());
            }
            throw new Exception("Configuration email invalide");
        }
    }
    
    /**
     * Envoie un email de confirmation de réservation
     * @param array $reservation_data
     * @return array
     */
    public function envoyerConfirmationReservation($reservation_data) {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($reservation_data['email'], ($reservation_data['prenom'] ?? '') . ' ' . $reservation_data['nom']);
            
            $this->mailer->Subject = "Confirmation de réservation - L'Éveil des Sens";
            
            // Template HTML
            $html = $this->getTemplateReservation($reservation_data);
            $this->mailer->Body = $html;
            
            // Version texte
            $this->mailer->AltBody = $this->getTextReservation($reservation_data);
            
            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmail(
                    $reservation_data['email'], 
                    'Confirmation de réservation', 
                    'reservation', 
                    'envoye',
                    $this->mailer->getLastMessageID()
                );
                
                return [
                    'success' => true, 
                    'message' => 'Email de confirmation envoyé avec succès',
                    'message_id' => $this->mailer->getLastMessageID()
                ];
            }
            
        } catch (Exception $e) {
            $error = "Erreur envoi confirmation réservation: " . $e->getMessage();
            if (function_exists('logError')) {
                logError($error, 'email.log');
            } else {
                error_log($error);
            }
            
            $this->logEmail(
                $reservation_data['email'], 
                'Confirmation de réservation', 
                'reservation', 
                'echec',
                null,
                $e->getMessage()
            );
            
            return ['success' => false, 'message' => $error];
        }
    }
    
    /**
     * Envoie une notification à l'équipe pour une nouvelle réservation
     * @param array $reservation_data
     * @return array
     */
    public function envoyerNotificationReservation($reservation_data) {
        try {
            $this->mailer->clearAddresses();
            
            // Email admin depuis config
            $admin_email = defined('ADMIN_EMAIL') ? ADMIN_EMAIL : (defined('CONTACT_EMAIL') ? CONTACT_EMAIL : $this->from_email);
            $site_name = defined('SITE_NAME') ? SITE_NAME : "L'Éveil des Sens";
            
            $this->mailer->addAddress($admin_email, "Équipe " . $site_name);
            
            $this->mailer->Subject = "Nouvelle réservation - " . $reservation_data['nom'] . " - " . 
            $reservation_data['date_reservation'] . " à " . $reservation_data['heure_reservation'];
            
            // Template HTML pour l'équipe
            $html = $this->getTemplateNotificationReservation($reservation_data);
            $this->mailer->Body = $html;
            
            // Version texte
            $this->mailer->AltBody = $this->getTextNotificationReservation($reservation_data);
            
            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmail(
                    $admin_email, 
                    'Notification équipe - réservation', 
                    'reservation', 
                    'envoye',
                    $this->mailer->getLastMessageID()
                );
                
                return [
                    'success' => true, 
                    'message' => 'Notification équipe envoyée',
                    'message_id' => $this->mailer->getLastMessageID()
                ];
            }
            
        } catch (Exception $e) {
            $error = "Erreur notification équipe: " . $e->getMessage();
            if (function_exists('logError')) {
                logError($error, 'email.log');
            } else {
                error_log($error);
            }
            
            return ['success' => false, 'message' => $error];
        }
    }
    
    /**
     * Envoie une notification à l'équipe pour un nouveau message de contact
     * @param array $message_data
     * @return array
     */
    public function envoyerNotificationEquipe($message_data) {
        try {
            $this->mailer->clearAddresses();
            
            $contact_email = defined('CONTACT_EMAIL') ? CONTACT_EMAIL : $this->from_email;
            $admin_email = defined('ADMIN_EMAIL') ? ADMIN_EMAIL : $contact_email;
            $site_name = defined('SITE_NAME') ? SITE_NAME : "L'Éveil des Sens";
            
            $this->mailer->addAddress($contact_email, "Équipe " . $site_name);
            
            // Ajouter l'email admin si différent
            if ($admin_email !== $contact_email) {
                $this->mailer->addAddress($admin_email, "Administration");
            }
            
            $this->mailer->Subject = "Nouveau message de contact - " . $message_data['sujet'];
            
            // Template HTML pour l'équipe
            $html = $this->getTemplateNotificationEquipe($message_data);
            $this->mailer->Body = $html;
            
            // Version texte
            $this->mailer->AltBody = $this->getTextNotificationEquipe($message_data);
            
            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmail(
                    $contact_email, 
                    'Notification équipe - ' . $message_data['sujet'], 
                    'contact', 
                    'envoye',
                    $this->mailer->getLastMessageID()
                );
                
                return [
                    'success' => true, 
                    'message' => 'Notification équipe envoyée',
                    'message_id' => $this->mailer->getLastMessageID()
                ];
            }
            
        } catch (Exception $e) {
            $error = "Erreur notification équipe: " . $e->getMessage();
            if (function_exists('logError')) {
                logError($error, 'email.log');
            } else {
                error_log($error);
            }
            
            return ['success' => false, 'message' => $error];
        }
    }
    
    /**
     * Envoie un email de réinitialisation de mot de passe
     * @param array $user_data
     * @return array
     */
    public function envoyerResetPassword($user_data) {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user_data['email'], ($user_data['prenom'] ?? '') . ' ' . $user_data['nom']);
            
            $this->mailer->Subject = "Réinitialisation de votre mot de passe - L'Éveil des Sens";
            
            $html = $this->getTemplateResetPassword($user_data);
            $this->mailer->Body = $html;
            
            $this->mailer->AltBody = $this->getTextResetPassword($user_data);
            
            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmail(
                    $user_data['email'], 
                    'Reset mot de passe', 
                    'reset', 
                    'envoye',
                    $this->mailer->getLastMessageID()
                );
                
                return [
                    'success' => true, 
                    'message' => 'Email de réinitialisation envoyé',
                    'message_id' => $this->mailer->getLastMessageID()
                ];
            }
            
        } catch (Exception $e) {
            $error = "Erreur reset password: " . $e->getMessage();
            if (function_exists('logError')) {
                logError($error, 'email.log');
            } else {
                error_log($error);
            }
            
            return ['success' => false, 'message' => $error];
        }
    }
    
    /**
     * Envoie un email de vérification d'adresse
     * @param array $user_data
     * @return array
     */
    public function envoyerVerificationEmail($user_data) {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user_data['email'], ($user_data['prenom'] ?? '') . ' ' . $user_data['nom']);
            
            $this->mailer->Subject = "Vérifiez votre adresse email - L'Éveil des Sens";
            
            $html = $this->getTemplateVerificationEmail($user_data);
            $this->mailer->Body = $html;
            
            $this->mailer->AltBody = $this->getTextVerificationEmail($user_data);
            
            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmail(
                    $user_data['email'], 
                    'Vérification email', 
                    'verification', 
                    'envoye',
                    $this->mailer->getLastMessageID()
                );
                
                return [
                    'success' => true, 
                    'message' => 'Email de vérification envoyé',
                    'message_id' => $this->mailer->getLastMessageID()
                ];
            }
            
        } catch (Exception $e) {
            $error = "Erreur vérification email: " . $e->getMessage();
            if (function_exists('logError')) {
                logError($error, 'email.log');
            } else {
                error_log($error);
            }
            
            return ['success' => false, 'message' => $error];
        }
    }
    
    /**
     * Teste la configuration SMTP
     * @return array
     */
    public function testerConfiguration() {
        try {
            // Test de connexion SMTP
            $this->mailer->SMTPDebug = 0; // Pas de debug pour le test
            $smtp_connect = $this->mailer->smtpConnect();
            
            if ($smtp_connect) {
                $this->mailer->smtpClose();
                return [
                    'success' => true,
                    'message' => 'Configuration SMTP valide',
                    'details' => [
                        'host' => $this->smtp_config['host'],
                        'port' => $this->smtp_config['port'],
                        'encryption' => $this->smtp_config['encryption'],
                        'username' => $this->smtp_config['username']
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Impossible de se connecter au serveur SMTP'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur configuration SMTP: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Template HTML pour confirmation de réservation
     * @param array $data
     * @return string
     */
    private function getTemplateReservation($data) {
        $date_formatted = date('d/m/Y', strtotime($data['date_reservation']));
        $heure_formatted = date('H:i', strtotime($data['heure_reservation']));
        
        $site_url = defined('SITE_URL') ? SITE_URL : 'https://votre-site.fr/';
        $url_annulation = $site_url . "annuler-reservation.php?token=" . ($data['token_annulation'] ?? '');
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Confirmation de réservation</title>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f8f9fa; }
                .container { max-width: 600px; margin: 0 auto; background: white; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 300; }
                .content { padding: 30px; }
                .reservation-details { background: #f8f9fa; border-left: 4px solid #3498db; padding: 20px; margin: 20px 0; }
                .detail-row { display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #eee; }
                .detail-label { font-weight: 600; color: #555; }
                .detail-value { color: #333; }
                .button { display: inline-block; background: #e74c3c; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { background: #34495e; color: white; padding: 20px; text-align: center; font-size: 14px; }
                .restaurant-info { background: #ecf0f1; padding: 20px; margin: 20px 0; border-radius: 8px; }
                @media (max-width: 600px) { .container { margin: 10px; } .content { padding: 20px; } }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>L'Éveil des Sens</h1>
                    <p>Confirmation de votre réservation</p>
                </div>
                
                <div class='content'>
                    <h2>Bonjour " . htmlspecialchars($data['prenom'] ?? $data['nom']) . ",</h2>
                    <p>Nous avons le plaisir de confirmer votre réservation dans notre restaurant.</p>
                    
                    <div class='reservation-details'>
                        <h3>Détails de votre réservation</h3>
                        <div class='detail-row'>
                            <span class='detail-label'>Nom :</span>
                            <span class='detail-value'>" . htmlspecialchars($data['nom'] . ' ' . ($data['prenom'] ?? '')) . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Date :</span>
                            <span class='detail-value'>" . $date_formatted . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Heure :</span>
                            <span class='detail-value'>" . $heure_formatted . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Nombre de personnes :</span>
                            <span class='detail-value'>" . $data['nombre_personnes'] . " personne(s)</span>
                        </div>
                        " . (!empty($data['occasion']) ? "
                        <div class='detail-row'>
                            <span class='detail-label'>Occasion :</span>
                            <span class='detail-value'>" . htmlspecialchars($data['occasion']) . "</span>
                        </div>" : "") . "
                        <div class='detail-row'>
                            <span class='detail-label'>Email :</span>
                            <span class='detail-value'>" . htmlspecialchars($data['email']) . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Téléphone :</span>
                            <span class='detail-value'>" . htmlspecialchars($data['telephone']) . "</span>
                        </div>
                    </div>
                    
                    " . (!empty($data['remarques']) ? "
                    <div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                        <strong>Vos remarques :</strong><br>
                        " . nl2br(htmlspecialchars($data['remarques'])) . "
                    </div>" : "") . "
                    
                    <div class='restaurant-info'>
                        <h3>Informations pratiques</h3>
                        <p><strong>Adresse :</strong> 15 Avenue de la Gastronomie, 59600 Maubeuge</p>
                        <p><strong>Téléphone :</strong> +33 3 27 64 85 92</p>
                        <p><strong>Parking :</strong> Parking privé gratuit disponible</p>
                    </div>
                    
                    <p><strong>Important :</strong> En cas d'empêchement, merci de nous prévenir au moins 2 heures à l'avance.</p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . $url_annulation . "' class='button'>Annuler cette réservation</a>
                    </div>
                    
                    <p>Nous nous réjouissons de vous accueillir et de vous faire découvrir notre cuisine raffinée.</p>
                    <p>À bientôt,<br>L'équipe de L'Éveil des Sens</p>
                </div>
                
                <div class='footer'>
                    <p>L'Éveil des Sens - Restaurant Gastronomique</p>
                    <p>15 Avenue de la Gastronomie, 59600 Maubeuge | +33 3 27 64 85 92</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Template HTML pour notification équipe (réservation)
     * @param array $data
     * @return string
     */
    private function getTemplateNotificationReservation($data) {
        $date_formatted = date('d/m/Y', strtotime($data['date_reservation']));
        $heure_formatted = date('H:i', strtotime($data['heure_reservation']));
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <title>Nouvelle réservation</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; background: white; }
                .header { background: #3498db; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .reservation-details { background: #f8f9fa; border-left: 4px solid #3498db; padding: 15px; margin: 15px 0; }
                .urgent { border-left-color: #e74c3c !important; background: #fdf2f2; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Nouvelle réservation</h2>
                </div>
                
                <div class='content'>
                    <div class='reservation-details'>
                        <h3>Informations de la réservation</h3>
                        <p><strong>ID :</strong> " . ($data['id'] ?? 'N/A') . "</p>
                        <p><strong>Nom :</strong> " . htmlspecialchars($data['nom'] . ' ' . ($data['prenom'] ?? '')) . "</p>
                        <p><strong>Email :</strong> " . htmlspecialchars($data['email']) . "</p>
                        <p><strong>Téléphone :</strong> " . htmlspecialchars($data['telephone']) . "</p>
                        <p><strong>Date :</strong> " . $date_formatted . "</p>
                        <p><strong>Heure :</strong> " . $heure_formatted . "</p>
                        <p><strong>Personnes :</strong> " . $data['nombre_personnes'] . "</p>
                        " . (!empty($data['occasion']) ? "<p><strong>Occasion :</strong> " . htmlspecialchars($data['occasion']) . "</p>" : "") . "
                        " . (!empty($data['menu_preference']) ? "<p><strong>Menu préféré :</strong> " . htmlspecialchars($data['menu_preference']) . "</p>" : "") . "
                        " . (!empty($data['remarques']) ? "<p><strong>Remarques :</strong> " . htmlspecialchars($data['remarques']) . "</p>" : "") . "
                        <p><strong>Statut :</strong> En attente</p>
                        <p><strong>Date de demande :</strong> " . date('d/m/Y H:i') . "</p>
                    </div>
                    
                    <p><em>Cette réservation nécessite votre attention dans l'interface d'administration.</em></p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Template HTML pour notification équipe (contact)
     * @param array $data
     * @return string
     */
    private function getTemplateNotificationEquipe($data) {
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <title>Nouveau message de contact</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; background: white; }
                .header { background: #3498db; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .message-details { background: #f8f9fa; border-left: 4px solid #3498db; padding: 15px; margin: 15px 0; }
                .urgent { border-left-color: #e74c3c !important; background: #fdf2f2; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Nouveau message de contact</h2>
                </div>
                
                <div class='content'>
                    <div class='message-details " . (in_array($data['sujet'] ?? '', ['reclamation', 'urgence']) ? 'urgent' : '') . "'>
                        <h3>Informations du contact</h3>
                        <p><strong>Nom :</strong> " . htmlspecialchars($data['nom'] . ' ' . ($data['prenom'] ?? '')) . "</p>
                        <p><strong>Email :</strong> " . htmlspecialchars($data['email']) . "</p>
                        " . (!empty($data['telephone']) ? "<p><strong>Téléphone :</strong> " . htmlspecialchars($data['telephone']) . "</p>" : "") . "
                        <p><strong>Sujet :</strong> " . htmlspecialchars($data['sujet'] ?? 'Non spécifié') . "</p>
                        <p><strong>Date :</strong> " . date('d/m/Y H:i') . "</p>
                    </div>
                    
                    <div class='message-details'>
                        <h3>Message :</h3>
                        <p>" . nl2br(htmlspecialchars($data['message'] ?? '')) . "</p>
                    </div>
                    
                    <p><em>Ce message a été envoyé via le formulaire de contact du site web.</em></p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Template HTML pour reset password
     * @param array $data
     * @return string
     */
    private function getTemplateResetPassword($data) {
        $site_url = defined('SITE_URL') ? SITE_URL : 'https://votre-site.fr/';
        $reset_url = $site_url . "reset-password.php?token=" . $data['token'];
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <title>Réinitialisation mot de passe</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
                .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
                .header { background: #e74c3c; color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .button { display: inline-block; background: #e74c3c; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .warning { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 20px 0; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Réinitialisation de mot de passe</h1>
                </div>
                
                <div class='content'>
                    <h2>Bonjour " . htmlspecialchars($data['prenom'] ?? $data['nom']) . ",</h2>
                    <p>Nous avons reçu une demande de réinitialisation de mot de passe pour votre compte.</p>
                    
                    <div style='text-align: center;'>
                        <a href='" . $reset_url . "' class='button'>Réinitialiser mon mot de passe</a>
                    </div>
                    
                    <div class='warning'>
                        <strong>Important :</strong> Ce lien est valable pendant 1 heure seulement.
                        Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.
                    </div>
                    
                    <p>Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :</p>
                    <p style='word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 3px;'>" . $reset_url . "</p>
                    
                    <p>Cordialement,<br>L'équipe de L'Éveil des Sens</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Template HTML pour vérification email
     * @param array $data
     * @return string
     */
    private function getTemplateVerificationEmail($data) {
        $site_url = defined('SITE_URL') ? SITE_URL : 'https://votre-site.fr/';
        $verification_url = $site_url . "verify-email.php?token=" . $data['token'];
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <title>Vérification adresse email</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
                .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
                .header { background: #27ae60; color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .button { display: inline-block; background: #27ae60; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Vérification de votre email</h1>
                </div>
                
                <div class='content'>
                    <h2>Bienvenue " . htmlspecialchars($data['prenom'] ?? $data['nom']) . " !</h2>
                    <p>Merci de vous être inscrit sur notre site. Pour activer votre compte, veuillez cliquer sur le bouton ci-dessous :</p>
                    
                    <div style='text-align: center;'>
                        <a href='" . $verification_url . "' class='button'>Vérifier mon adresse email</a>
                    </div>
                    
                    <p>Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :</p>
                    <p style='word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 3px;'>" . $verification_url . "</p>
                    
                    <p>Une fois votre email vérifié, vous pourrez profiter pleinement de nos services de réservation en ligne.</p>
                    
                    <p>À bientôt,<br>L'équipe de L'Éveil des Sens</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Versions texte des emails (alternatives)
     */
    private function getTextReservation($data) {
        $date_formatted = date('d/m/Y', strtotime($data['date_reservation']));
        $heure_formatted = date('H:i', strtotime($data['heure_reservation']));
        
        return "L'ÉVEIL DES SENS - Confirmation de réservation\n\n" .
                "Bonjour " . ($data['prenom'] ?? $data['nom']) . ",\n\n" .
                "Votre réservation est confirmée :\n" .
                "- Date : " . $date_formatted . "\n" .
                "- Heure : " . $heure_formatted . "\n" .
                "- Personnes : " . $data['nombre_personnes'] . "\n" .
                "- Contact : " . $data['telephone'] . "\n\n" .
                "Adresse : 15 Avenue de la Gastronomie, 59600 Maubeuge\n" .
                "Téléphone : +33 3 27 64 85 92\n\n" .
                "À bientôt !\nL'équipe de L'Éveil des Sens";
    }
    
    private function getTextNotificationReservation($data) {
        $date_formatted = date('d/m/Y', strtotime($data['date_reservation']));
        $heure_formatted = date('H:i', strtotime($data['heure_reservation']));
        
        return "NOUVELLE RÉSERVATION\n\n" .
                "ID : " . ($data['id'] ?? 'N/A') . "\n" .
                "Nom : " . $data['nom'] . " " . ($data['prenom'] ?? '') . "\n" .
                "Email : " . $data['email'] . "\n" .
                "Téléphone : " . $data['telephone'] . "\n" .
                "Date : " . $date_formatted . "\n" .
                "Heure : " . $heure_formatted . "\n" .
                "Personnes : " . $data['nombre_personnes'] . "\n" .
                (!empty($data['occasion']) ? "Occasion : " . $data['occasion'] . "\n" : "") .
                (!empty($data['remarques']) ? "Remarques : " . $data['remarques'] . "\n" : "") .
                "\nAction requise dans l'interface d'administration.";
    }
    
    private function getTextNotificationEquipe($data) {
        return "NOUVEAU MESSAGE DE CONTACT\n\n" .
                "De : " . $data['nom'] . " " . ($data['prenom'] ?? '') . "\n" .
                "Email : " . $data['email'] . "\n" .
                "Sujet : " . ($data['sujet'] ?? 'Non spécifié') . "\n\n" .
                "Message :\n" . ($data['message'] ?? '');
    }
    
    private function getTextResetPassword($data) {
        $site_url = defined('SITE_URL') ? SITE_URL : 'https://votre-site.fr/';
        return "RÉINITIALISATION MOT DE PASSE\n\n" .
                "Bonjour " . ($data['prenom'] ?? $data['nom']) . ",\n\n" .
                "Lien de réinitialisation :\n" .
                $site_url . "reset-password.php?token=" . $data['token'] . "\n\n" .
                "Ce lien expire dans 1 heure.";
    }
    
    private function getTextVerificationEmail($data) {
        $site_url = defined('SITE_URL') ? SITE_URL : 'https://votre-site.fr/';
        return "VÉRIFICATION EMAIL\n\n" .
                "Bonjour " . ($data['prenom'] ?? $data['nom']) . ",\n\n" .
                "Lien de vérification :\n" .
                $site_url . "verify-email.php?token=" . $data['token'] . "\n\n" .
                "Merci de vérifier votre adresse email.";
    }
    
    /**
     * Log les emails envoyés en base de données
     * @param string $destinataire
     * @param string $sujet
     * @param string $type
     * @param string $statut
     * @param string $message_id
     * @param string $erreur
     */
    private function logEmail($destinataire, $sujet, $type, $statut, $message_id = null, $erreur = null) {
        if (!$this->connexion) return;
        
        try {
            // Créer la table si elle n'existe pas
            $this->createEmailLogsTable();
            
            $sql = "INSERT INTO email_logs (destinataire, sujet, type_email, statut, message_id, erreur) 
                    VALUES (:dest, :sujet, :type, :statut, :msg_id, :erreur)";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'dest' => $destinataire,
                'sujet' => $sujet,
                'type' => $type,
                'statut' => $statut,
                'msg_id' => $message_id,
                'erreur' => $erreur
            ]);
            
        } catch (PDOException $e) {
            if (function_exists('logError')) {
                logError("Erreur log email: " . $e->getMessage(), 'email.log');
            } else {
                error_log("Erreur log email: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Crée la table des logs d'emails
     */
    private function createEmailLogsTable() {
        if (!$this->connexion) return;
        
        try {
            $sql = "CREATE TABLE IF NOT EXISTS email_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                destinataire VARCHAR(255) NOT NULL,
                sujet VARCHAR(500) NOT NULL,
                type_email ENUM('reservation', 'verification', 'reset', 'contact', 'newsletter', 'autre') NOT NULL,
                statut ENUM('envoye', 'echec') NOT NULL,
                message_id VARCHAR(255),
                erreur TEXT,
                date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_date_statut (date_envoi, statut),
                INDEX idx_type (type_email),
                INDEX idx_destinataire (destinataire)
            ) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            
            $this->connexion->exec($sql);
            
        } catch (PDOException $e) {
            if (function_exists('logError')) {
                logError("Erreur création table email_logs: " . $e->getMessage(), 'database.log');
            } else {
                error_log("Erreur création table email_logs: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Récupère les statistiques d'envoi
     * @param int $nb_jours
     * @return array
     */
    public function getStatistiquesEnvoi($nb_jours = 30) {
        if (!$this->connexion) return [];
        
        try {
            $sql = "SELECT 
                        type_email,
                        statut,
                        COUNT(*) as nb_emails,
                        DATE(date_envoi) as jour
                    FROM email_logs 
                    WHERE date_envoi >= DATE_SUB(NOW(), INTERVAL :jours DAY)
                    GROUP BY type_email, statut, DATE(date_envoi)
                    ORDER BY date_envoi DESC";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['jours' => $nb_jours]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            if (function_exists('logError')) {
                logError("Erreur statistiques email: " . $e->getMessage(), 'email.log');
            } else {
                error_log("Erreur statistiques email: " . $e->getMessage());
            }
            return [];
        }
    }
    
    /**
     * Alias pour compatibilité avec ReservationManager
     */
    public function sendReservationConfirmation($data) {
        return $this->envoyerConfirmationReservation($data);
    }
    
    /**
     * Alias pour compatibilité avec ReservationManager
     */
    public function sendReservationNotificationToAdmin($data) {
        return $this->envoyerNotificationReservation($data);
    }
}