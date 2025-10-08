<?php
/**
 * Configuration générale de l'application 
 */

// Détection de l'environnement
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']) || 
           strpos($_SERVER['SERVER_NAME'] ?? '', '.local') !== false ||
           strpos($_SERVER['SERVER_NAME'] ?? '', 'dev.') === 0;

if ($isLocal) {
    // Configuration DÉVELOPPEMENT
    define('ENVIRONMENT', 'development');
    define('DEBUG_MODE', true);
    define('DISPLAY_ERRORS', true);
    
    // Base de données locale
    define('DB_HOST', 'localhost');
    define('DB_USERNAME', 'root');
    define('DB_PASSWORD', '');
    define('DB_NAME', 'eveildessens_ludovic');
    define('DB_CHARSET', 'utf8mb4');
    
    // URLs locales
    define('SITE_URL', 'http://localhost/eveil-des-sens/');
    define('ADMIN_URL', 'http://localhost/eveil-des-sens/admin/');
    
    // Email de test
    define('ADMIN_EMAIL', 'admin@localhost');
    define('CONTACT_EMAIL', 'contact@localhost');
    
} else {
    // Configuration PRODUCTION
    define('ENVIRONMENT', 'production');
    define('DEBUG_MODE', false);
    define('DISPLAY_ERRORS', false);
    
    // Base de données production (À MODIFIER)
    define('DB_HOST', 'localhost');
    define('DB_USERNAME', 'root');
    define('DB_PASSWORD', '');
    define('DB_NAME', 'eveildessens_ludovic');
    define('DB_CHARSET', 'utf8mb4');
    
    // URLs production (À MODIFIER pourle mettre en production)
    define('SITE_URL', 'https://votre-domaine.com/');
    define('ADMIN_URL', 'https://votre-domaine.com/admin/');
    
    // Emails production (À MODIFIER pour le mettre en production)
    define('ADMIN_EMAIL', 'admin@votre-domaine.com');
    define('CONTACT_EMAIL', 'contact@votre-domaine.com');
}

// Configuration générale
define('SITE_NAME', "L'Éveil des Sens");
define('SITE_DESCRIPTION', 'Restaurant gastronomique à Maubeuge');

// Configuration des tables de base de données
define('TABLE_USERS', 'users');
define('TABLE_RESERVATIONS', 'reservations');
define('TABLE_USER_SESSIONS', 'user_sessions');
define('TABLE_LOGIN_ATTEMPTS', 'login_attempts');
define('TABLE_MESSAGES', 'messages');

// Chemins
define('ROOT_PATH', dirname(__DIR__) . '/');
define('UPLOAD_PATH', ROOT_PATH . 'uploads/');
define('LOGS_PATH', ROOT_PATH . 'logs/');
define('CACHE_PATH', ROOT_PATH . 'cache/');

// Sécurité
define('SESSION_TIMEOUT', 3600); // 1 heure
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// Réservations
define('MAX_DAYS_BOOKING', 60); // Réservation max 60 jours à l'avance
define('MIN_HOURS_BOOKING', 2); // Minimum 2h à l'avance
define('MAX_GUESTS_PER_BOOKING', 12);

// Créneaux horaires disponibles
define('AVAILABLE_TIME_SLOTS', ['19:00', '19:30', '20:00', '20:30', '21:00', '21:30']);

// Email
define('EMAIL_FROM_NAME', SITE_NAME);
define('EMAIL_FROM_ADDRESS', 'noreply@eveil-des-sens.fr');

// Configuration SMTP
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'vancraeyenest.ludovic@gmail.com');
define('SMTP_PASSWORD', 'ntbn rbun czhy xpzj');

// Configuration des erreurs PHP
if (DISPLAY_ERRORS) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ERROR | E_WARNING | E_PARSE);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    if (defined('LOGS_PATH')) {
        ini_set('error_log', LOGS_PATH . 'php_errors.log');
    }
}

// Timezone
date_default_timezone_set('Europe/Paris');

/**
 * Démarrer une session sécurisée
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Configuration session sécurisée
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', ENVIRONMENT === 'production' ? 1 : 0);
        ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
        ini_set('session.cookie_lifetime', SESSION_TIMEOUT);
        
        session_name('EVEIL_SESS');
        session_start();
        
        // Initialisation de base
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        }
        
        // Régénération périodique (30 minutes)
        if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
    
    return session_status() === PHP_SESSION_ACTIVE;
}

/**
 * Créer les dossiers nécessaires
 */
function createRequiredDirectories() {
    $directories = [
        UPLOAD_PATH,
        LOGS_PATH,
        CACHE_PATH,
        UPLOAD_PATH . 'images/',
        LOGS_PATH . 'security/',
        LOGS_PATH . 'database/'
    ];
    
    foreach ($directories as $dir) {
        if (!is_dir($dir)) {
            if (mkdir($dir, 0755, true)) {
                // Protection avec .htaccess pour les dossiers sensibles
                if (strpos($dir, 'logs') !== false || strpos($dir, 'cache') !== false) {
                    $htaccessContent = "Order Deny,Allow\nDeny from all\n";
                    file_put_contents($dir . '.htaccess', $htaccessContent);
                }
                
                // Index.php pour éviter la navigation
                if (!file_exists($dir . 'index.php')) {
                    file_put_contents($dir . 'index.php', "<?php header('HTTP/1.0 403 Forbidden'); exit; ?>");
                }
            }
        }
    }
}

/**
 * Logger les erreurs personnalisées
 */
function logError($message, $file = 'app_errors.log', $level = 'ERROR') {
    if (!defined('LOGS_PATH')) {
        error_log($message);
        return;
    }
    
    $logFile = LOGS_PATH . $file;
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $logMessage = "[$timestamp] [$level] [IP: $ip] $message" . PHP_EOL;
    
    // Créer le dossier si nécessaire
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    error_log($logMessage, 3, $logFile);
}

/**
 * Redirection sécurisée
 */
function redirectTo($url, $permanent = false) {
    if (!headers_sent()) {
        $statusCode = $permanent ? 301 : 302;
        header("Location: $url", true, $statusCode);
        exit;
    }
}

/**
 * Nettoyer les données d'entrée
 */
function sanitizeInput($input, $type = 'text') {
    if (is_array($input)) {
        return array_map(function($item) use ($type) {
            return sanitizeInput($item, $type);
        }, $input);
    }
    
    $input = trim($input);
    
    switch ($type) {
        case 'email':
            return filter_var($input, FILTER_SANITIZE_EMAIL);
        case 'int':
            return (int) filter_var($input, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return (float) filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'url':
            return filter_var($input, FILTER_SANITIZE_URL);
        default:
            return htmlspecialchars($input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Sécuriser les en-têtes HTTP
 */
function setSecurityHeaders() {
    if (!headers_sent()) {
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // CSP basique
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';");
    }
}

// Initialisation
createRequiredDirectories();
setSecurityHeaders();
startSecureSession();

// Message de debug en développement
if (DEBUG_MODE) {
    logError("Application démarrée en mode " . ENVIRONMENT, 'debug.log', 'INFO');
}
?>