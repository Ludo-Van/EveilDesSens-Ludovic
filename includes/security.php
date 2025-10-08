<?php
/**
 * Classe Security pour L'Éveil des Sens
 * 
 * Gestion de la sécurité : XSS, CSRF, Injection SQL, Brute Force
 * Protection contre les principales vulnérabilités web
 * 
 * @author Van Craeyenest Ludovic
 * @version 1.2 - Corrigée
 */

// Chargement de la configuration si pas déjà fait
if (!defined('TABLE_USERS')) {
    require_once __DIR__ . '/../config/config.php';
}

class Security {
    
    // Configuration des limites de sécurité
    const MAX_LOGIN_ATTEMPTS = 5;
    const LOCKOUT_DURATION = 3600; // 1 heure en secondes
    const CSRF_TOKEN_LIFETIME = 3600; // 1 heure
    const MAX_REQUESTS_PER_MINUTE = 60;
    const MAX_REQUESTS_PER_HOUR = 1000;
    const SESSION_REGENERATE_INTERVAL = 1800; // 30 minutes
    
    /**
     * =======================================
     * PROTECTION XSS (Cross-Site Scripting)
     * =======================================
     */
    
    /**
     * Nettoie et sécurise les données d'entrée
     * @param mixed $data Données à nettoyer
     * @param string $type Type de données (text, email, int, url)
     * @return string|int|false Données nettoyées
     */
    public static function cleanInput($data, $type = 'text') {
        if (is_null($data)) return '';
        
        // Gérer les tableaux récursivement
        if (is_array($data)) {
            return array_map(function($item) use ($type) {
                return self::cleanInput($item, $type);
            }, $data);
        }
        
        // Convertir en string si ce n'est pas déjà le cas
        $data = (string)$data;
        
        // Supprimer les espaces en début et fin
        $data = trim($data);
        
        switch ($type) {
            case 'text':
                // Nettoyage basique pour texte (supprime HTML + encode caractères spéciaux)
                $data = strip_tags($data);
                $data = htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                break;
                
            case 'email':
                // Nettoyage + validation email
                $data = filter_var($data, FILTER_SANITIZE_EMAIL);
                if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
                    $data = '';
                }
                break;
                
            case 'int':
                // Nettoyage + conversion en entier
                $data = filter_var($data, FILTER_SANITIZE_NUMBER_INT);
                $data = (int)$data;
                break;
                
            case 'float':
                // Nettoyage + conversion en nombre décimal
                $data = filter_var($data, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                $data = (float)$data;
                break;
                
            case 'url':
                // Nettoyage + validation URL
                $data = filter_var($data, FILTER_SANITIZE_URL);
                if (!filter_var($data, FILTER_VALIDATE_URL)) {
                    $data = '';
                }
                break;
                
            case 'html':
                // Autorise certaines balises HTML
                $allowed_tags = '<p><br><strong><em><u><a><ul><li><ol><h1><h2><h3><blockquote>';
                $data = strip_tags($data, $allowed_tags);
                // Nettoie les attributs dangereux
                $data = preg_replace('/\s*on\w+\s*=\s*["\'][^"\']*["\']/', '', $data);
                $data = preg_replace('/\s*javascript\s*:\s*[^"\']*/', '', $data);
                break;
                
            case 'filename':
                // Nettoyage nom de fichier
                $data = preg_replace('/[^a-zA-Z0-9._-]/', '', $data);
                $data = ltrim($data, '.');
                break;
                
            default:
                // Nettoyage par défaut
                $data = strip_tags($data);
                $data = htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        
        return $data;
    }
    
    /**
     * Encode en HTML pour affichage sécurisé
     */
    public static function escapeHtml($string) {
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    /**
     * Nettoie les données pour JavaScript
     */
    public static function escapeJs($string) {
        return json_encode($string, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
    }
    
    /**
     * Nettoie les données pour les attributs HTML
     */
    public static function escapeAttr($string) {
        return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    
    /**
     * =======================================
     * PROTECTION CSRF (Cross-Site Request Forgery)
     * =======================================
     */
    
    /**
     * Génère un token CSRF unique
     */
    public static function generateCSRFToken() {
        self::startSecureSession();
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
        
        return $token;
    }
    
    /**
     * Vérifie un token CSRF
     */
    public static function verifyCSRFToken($token) {
        self::startSecureSession();
        
        // Vérifier existence du token en session
        if(!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Vérifier expiration (1 heure)
        if(time() - $_SESSION['csrf_token_time'] > self::CSRF_TOKEN_LIFETIME) {
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }
        
        // Vérifier le token (comparaison sécurisée)
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Obtient le token CSRF actuel
     */
    public static function getCSRFToken() {
        self::startSecureSession();
        
        if (!isset($_SESSION['csrf_token']) || 
            !isset($_SESSION['csrf_token_time']) ||
            time() - $_SESSION['csrf_token_time'] > self::CSRF_TOKEN_LIFETIME) {
            return self::generateCSRFToken();
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * =======================================
     * VALIDATION DES DONNÉES
     * =======================================
     */
    
    /**
     * Valide différents types de données
     */
    public static function validateInput($data, $type, $options = []) {
        switch($type) {
            case 'email':
                $result = filter_var($data, FILTER_VALIDATE_EMAIL);
                return $result !== false;
                
            case 'int':
                $min = $options['min'] ?? PHP_INT_MIN;
                $max = $options['max'] ?? PHP_INT_MAX;
                $result = filter_var($data, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => $min, 'max_range' => $max]
                ]);
                return $result !== false;
                
            case 'float':
                $result = filter_var($data, FILTER_VALIDATE_FLOAT);
                return $result !== false;
                
            case 'url':
                $result = filter_var($data, FILTER_VALIDATE_URL);
                return $result !== false;
                
            case 'name':
                // Validation nom/prénom (lettres, espaces, traits d'union, apostrophes)
                return preg_match('/^[a-zA-ZÀ-ÿ\s\-\']{2,50}$/u', $data);
                
            case 'phone':
                // Validation téléphone français
                $clean = preg_replace('/[^0-9+]/', '', $data);
                return preg_match('/^(\+33|0)[1-9](\d{8})$/', $clean);
                
            case 'date':
                // Validation date format YYYY-MM-DD
                $date = DateTime::createFromFormat('Y-m-d', $data);
                return $date && $date->format('Y-m-d') === $data;
                
            case 'time':
                // Validation heure format HH:MM
                return preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $data);
                
            case 'password':
                // Validation mot de passe fort
                $minLength = $options['min_length'] ?? 8;
                if (strlen($data) < $minLength) return false;
                
                $requireUpper = $options['require_upper'] ?? true;
                $requireLower = $options['require_lower'] ?? true;
                $requireDigit = $options['require_digit'] ?? true;
                $requireSpecial = $options['require_special'] ?? true;
                
                if ($requireUpper && !preg_match('/[A-Z]/', $data)) return false;
                if ($requireLower && !preg_match('/[a-z]/', $data)) return false;
                if ($requireDigit && !preg_match('/\d/', $data)) return false;
                if ($requireSpecial && !preg_match('/[@$!%*?&]/', $data)) return false;
                
                return true;
                
            case 'slug':
                // Validation slug (URL friendly)
                return preg_match('/^[a-z0-9-]+$/', $data);
                
            default:
                return !empty($data);
        }
    }
    
    /**
     * =======================================
     * PROTECTION INJECTION SQL
     * =======================================
     */
    
    /**
     * Prépare une requête SQL sécurisée
     */
    public static function prepareQuery($pdo, $sql, $params = []) {
        try {
            $stmt = $pdo->prepare($sql);
            
            // Bind des paramètres avec types appropriés
            foreach($params as $key => $value) {
                if(is_int($value)) {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } elseif(is_bool($value)) {
                    $stmt->bindValue($key, $value, PDO::PARAM_BOOL);
                } elseif(is_null($value)) {
                    $stmt->bindValue($key, $value, PDO::PARAM_NULL);
                } else {
                    $stmt->bindValue($key, $value, PDO::PARAM_STR);
                }
            }
            
            return $stmt;
            
        } catch(PDOException $e) {
            self::logSecurityEvent('sql_prepare_error', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * =======================================
     * PROTECTION BRUTE FORCE AMÉLIORÉE
     * =======================================
     */
    
    /**
     * Vérifie les tentatives de brute force (version persistante en base)
     */
    public static function checkBruteForce($identifier = null, $type = 'login') {
        $ip = self::getClientIP();
        $identifier = $identifier ?? $ip;
        
        try {
            global $connexion;
            if (!$connexion) {
                // Fallback vers session si pas de DB
                return self::checkBruteForceSession($identifier);
            }
            
            // S'assurer que la table existe
            if (function_exists('createSecurityAttemptsTable')) {
                createSecurityAttemptsTable($connexion);
            }
            
            $tableName = defined('TABLE_SECURITY_ATTEMPTS') ? TABLE_SECURITY_ATTEMPTS : 'security_attempts';
            
            $sql = "SELECT attempts_count, blocked_until, last_attempt 
                    FROM $tableName 
                    WHERE identifier = :identifier 
                    AND attempt_type = :type 
                    AND (blocked_until IS NULL OR blocked_until > NOW())
                    ORDER BY last_attempt DESC 
                    LIMIT 1";
            
            $stmt = $connexion->prepare($sql);
            $stmt->execute(['identifier' => $identifier, 'type' => $type]);
            $result = $stmt->fetch();
            
            if (!$result) return false;
            
            // Si bloqué jusqu'à une date future
            if ($result['blocked_until'] && strtotime($result['blocked_until']) > time()) {
                self::logSecurityEvent('brute_force_blocked', [
                    'identifier' => $identifier,
                    'type' => $type,
                    'attempts' => $result['attempts_count'],
                    'blocked_until' => $result['blocked_until']
                ]);
                return true;
            }
            
            // Vérifier si le nombre de tentatives dépasse la limite
            return $result['attempts_count'] >= self::MAX_LOGIN_ATTEMPTS;
            
        } catch (Exception $e) {
            if (function_exists('logError')) {
                logError("Erreur vérification brute force: " . $e->getMessage(), 'security/security.log');
            }
            // Fallback vers session
            return self::checkBruteForceSession($identifier);
        }
    }
    
    /**
     * Enregistre une tentative de connexion échouée (version persistante)
     */
    public static function recordFailedAttempt($identifier = null, $type = 'login') {
        $ip = self::getClientIP();
        $identifier = $identifier ?? $ip;
        
        try {
            global $connexion;
            if (!$connexion) {
                return self::recordFailedAttemptSession($identifier);
            }
            
            $tableName = defined('TABLE_SECURITY_ATTEMPTS') ? TABLE_SECURITY_ATTEMPTS : 'security_attempts';
            
            // Vérifier si une tentative récente existe
            $sql_check = "SELECT id, attempts_count FROM $tableName 
                         WHERE identifier = :identifier 
                         AND attempt_type = :type 
                         AND last_attempt > DATE_SUB(NOW(), INTERVAL " . self::LOCKOUT_DURATION . " SECOND)
                         ORDER BY last_attempt DESC LIMIT 1";
            
            $stmt_check = $connexion->prepare($sql_check);
            $stmt_check->execute(['identifier' => $identifier, 'type' => $type]);
            $existing = $stmt_check->fetch();
            
            if ($existing) {
                // Incrémenter le compteur
                $new_count = $existing['attempts_count'] + 1;
                $blocked_until = null;
                
                // Bloquer si limite atteinte
                if ($new_count >= self::MAX_LOGIN_ATTEMPTS) {
                    $blocked_until = date('Y-m-d H:i:s', time() + self::LOCKOUT_DURATION);
                }
                
                $sql_update = "UPDATE $tableName 
                              SET attempts_count = :count, 
                                  last_attempt = NOW(),
                                  blocked_until = :blocked_until,
                                  ip_address = :ip,
                                  user_agent = :ua
                              WHERE id = :id";
                
                $stmt_update = $connexion->prepare($sql_update);
                $stmt_update->execute([
                    'count' => $new_count,
                    'blocked_until' => $blocked_until,
                    'ip' => $ip,
                    'ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                    'id' => $existing['id']
                ]);
                
            } else {
                // Créer nouvelle entrée
                $sql_insert = "INSERT INTO $tableName 
                              (identifier, attempt_type, attempts_count, ip_address, user_agent) 
                              VALUES (:identifier, :type, 1, :ip, :ua)";
                
                $stmt_insert = $connexion->prepare($sql_insert);
                $stmt_insert->execute([
                    'identifier' => $identifier,
                    'type' => $type,
                    'ip' => $ip,
                    'ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
                ]);
            }
            
            // Log des tentatives suspectes
            if (($existing['attempts_count'] ?? 0) >= 2) {
                self::logSecurityEvent('brute_force_warning', [
                    'identifier' => $identifier,
                    'type' => $type,
                    'attempts' => ($existing['attempts_count'] ?? 0) + 1
                ]);
            }
            
        } catch (Exception $e) {
            if (function_exists('logError')) {
                logError("Erreur enregistrement tentative: " . $e->getMessage(), 'security/security.log');
            }
            self::recordFailedAttemptSession($identifier);
        }
    }
    
    /**
     * Reset les tentatives de brute force (après connexion réussie)
     */
    public static function resetFailedAttempts($identifier = null, $type = 'login') {
        $ip = self::getClientIP();
        $identifier = $identifier ?? $ip;
        
        try {
            global $connexion;
            if (!$connexion) {
                return self::resetFailedAttemptsSession($identifier);
            }
            
            $tableName = defined('TABLE_SECURITY_ATTEMPTS') ? TABLE_SECURITY_ATTEMPTS : 'security_attempts';
            
            $sql = "DELETE FROM $tableName WHERE identifier = :identifier AND attempt_type = :type";
            $stmt = $connexion->prepare($sql);
            $stmt->execute(['identifier' => $identifier, 'type' => $type]);
            
        } catch (Exception $e) {
            self::resetFailedAttemptsSession($identifier);
        }
    }
    
    /**
     * Fallback session pour brute force (si DB indisponible)
     */
    private static function checkBruteForceSession($identifier) {
        self::startSecureSession();
        
        $key = 'brute_force_' . md5($identifier);
        $attempts = $_SESSION[$key] ?? ['count' => 0, 'time' => time()];
        
        // Reset si la période de blocage est passée
        if(time() - $attempts['time'] > self::LOCKOUT_DURATION) {
            unset($_SESSION[$key]);
            return false;
        }
        
        return $attempts['count'] >= self::MAX_LOGIN_ATTEMPTS;
    }
    
    private static function recordFailedAttemptSession($identifier) {
        self::startSecureSession();
        
        $key = 'brute_force_' . md5($identifier);
        $attempts = $_SESSION[$key] ?? ['count' => 0, 'time' => time()];
        
        $attempts['count']++;
        $attempts['time'] = time();
        
        $_SESSION[$key] = $attempts;
    }
    
    private static function resetFailedAttemptsSession($identifier) {
        self::startSecureSession();
        
        $key = 'brute_force_' . md5($identifier);
        unset($_SESSION[$key]);
    }
    
    /**
     * =======================================
     * GESTION DES SESSIONS SÉCURISÉES
     * =======================================
     */
    
    /**
     * Démarre une session sécurisée en utilisant la fonction de config.php
     */
    public static function startSecureSession() {
        // Utiliser la fonction de config.php si disponible
        if (function_exists('startSecureSession')) {
            return startSecureSession();
        }
        
        // Fallback si config.php pas chargé
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.use_only_cookies', 1);
            ini_set('session.use_strict_mode', 1);
            
            session_name('EVEIL_SESS');
            session_start();
            
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
                $_SESSION['ip_address'] = self::getClientIP();
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            }
        }
        
        return session_status() === PHP_SESSION_ACTIVE;
    }
    
    /**
     * Vérifie la validité d'une session
     */
    public static function verifySession() {
        if(session_status() === PHP_SESSION_NONE) {
            return false;
        }
        
        $currentIP = self::getClientIP();
        $currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Vérifier IP (optionnel - peut causer problèmes avec proxies)
        if(isset($_SESSION['ip_address'])) {
            if($_SESSION['ip_address'] !== $currentIP) {
                self::logSecurityEvent('session_ip_change', [
                    'old_ip' => $_SESSION['ip_address'],
                    'new_ip' => $currentIP
                ]);
                // Ne pas bloquer automatiquement, juste logger
                $_SESSION['ip_address'] = $currentIP;
            }
        } else {
            $_SESSION['ip_address'] = $currentIP;
        }
        
        // Vérifier User Agent (plus strict)
        if(isset($_SESSION['user_agent'])) {
            if($_SESSION['user_agent'] !== $currentUserAgent) {
                self::logSecurityEvent('session_user_agent_change', [
                    'old_ua' => $_SESSION['user_agent'],
                    'new_ua' => $currentUserAgent
                ]);
                return false; // User-Agent change = session invalide
            }
        } else {
            $_SESSION['user_agent'] = $currentUserAgent;
        }
        
        return true;
    }
    
    /**
     * Détruit une session de manière sécurisée
     */
    public static function destroySession() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            // Vider le tableau de session
            $_SESSION = [];
            
            // Détruire le cookie de session
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            
            // Détruire la session
            session_destroy();
        }
    }
    
    /**
     * =======================================
     * RATE LIMITING
     * =======================================
     */
    
    /**
     * Vérifie le taux de requêtes
     */
    public static function checkRateLimit($action, $max_requests = null, $time_window = 60) {
        $ip = self::getClientIP();
        $max_requests = $max_requests ?? self::MAX_REQUESTS_PER_MINUTE;
        
        self::startSecureSession();
        
        $key = "rate_limit_{$action}_" . md5($ip);
        $requests = $_SESSION[$key] ?? [];
        
        // Nettoyer les anciennes requêtes
        $current_time = time();
        $requests = array_filter($requests, function($timestamp) use ($current_time, $time_window) {
            return $current_time - $timestamp < $time_window;
        });
        
        // Vérifier limite
        if(count($requests) >= $max_requests) {
            self::logSecurityEvent('rate_limit_exceeded', [
                'action' => $action,
                'requests_count' => count($requests),
                'max_requests' => $max_requests
            ]);
            return false;
        }
        
        // Ajouter la requête actuelle
        $requests[] = $current_time;
        $_SESSION[$key] = $requests;
        
        return true;
    }
    
    /**
     * =======================================
     * UTILITAIRES
     * =======================================
     */
    
    /**
     * Obtient l'IP réelle du client
     */
    public static function getClientIP() {
        if (function_exists('getRealIpAddr')) {
            return getRealIpAddr();
        }
        
        // Fallback si fonction config.php pas disponible
        $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 
                   'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach($ip_keys as $key) {
            if(!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                
                // Pour les IPs multiples (proxies)
                if(strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                
                // Validation IP
                if(filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    /**
     * Génère un token sécurisé
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Hash sécurisé d'un mot de passe
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT, [
            'cost' => 12
        ]);
    }
    
    /**
     * Vérifie un mot de passe
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Vérifie si le mot de passe doit être rehasché
     */
    public static function passwordNeedsRehash($hash) {
        return password_needs_rehash($hash, PASSWORD_DEFAULT, ['cost' => 12]);
    }
    
    /**
     * =======================================
     * HEADERS DE SÉCURITÉ
     * =======================================
     */
    
    /**
     * Définit les headers de sécurité (utilise la fonction de config.php si disponible)
     */
    public static function setSecurityHeaders() {
        if (function_exists('setSecurityHeaders')) {
            return setSecurityHeaders();
        }
        
        // Fallback si config.php pas disponible
        if (headers_sent()) {
            return false;
        }
        
        header('X-XSS-Protection: 1; mode=block');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        return true;
    }
    
    /**
     * =======================================
     * NETTOYAGE ET MAINTENANCE
     * =======================================
     */
    
    /**
     * Nettoie les anciennes tentatives et sessions
     */
    public static function cleanup() {
        self::startSecureSession();
        
        // Nettoyer les anciennes tentatives en session
        $current_time = time();
        $cleaned = 0;
        
        foreach($_SESSION as $key => $value) {
            if(strpos($key, 'brute_force_') === 0) {
                if(isset($value['time']) && $current_time - $value['time'] > self::LOCKOUT_DURATION) {
                    unset($_SESSION[$key]);
                    $cleaned++;
                }
            }
            
            if(strpos($key, 'rate_limit_') === 0) {
                if(is_array($value)) {
                    $value = array_filter($value, function($timestamp) use ($current_time) {
                        return $current_time - $timestamp < 3600;
                    });
                    
                    if(empty($value)) {
                        unset($_SESSION[$key]);
                        $cleaned++;
                    } else {
                        $_SESSION[$key] = $value;
                    }
                }
            }
        }
        
        // Nettoyer les anciennes tentatives en base de données
        try {
            global $connexion;
            if ($connexion) {
                $tableName = defined('TABLE_SECURITY_ATTEMPTS') ? TABLE_SECURITY_ATTEMPTS : 'security_attempts';
                
                $sql = "DELETE FROM $tableName 
                        WHERE (blocked_until IS NOT NULL AND blocked_until < NOW())
                        OR (blocked_until IS NULL AND last_attempt < DATE_SUB(NOW(), INTERVAL " . (self::LOCKOUT_DURATION * 2) . " SECOND))";
                
                $stmt = $connexion->prepare($sql);
                $stmt->execute();
                $cleaned += $stmt->rowCount();
            }
        } catch (Exception $e) {
            // Ignore les erreurs de cleanup DB
        }
        
        if ($cleaned > 0) {
            self::logSecurityEvent('cleanup_completed', ['cleaned_entries' => $cleaned]);
        }
    }
    
    /**
     * =======================================
     * LOGGING SÉCURISÉ
     * =======================================
     */
    
    /**
     * Log sécurisé des événements
     */
    public static function logSecurityEvent($event, $data = []) {
        // Utiliser la fonction de config.php si disponible
        if (function_exists('logSecurityEvent')) {
            return logSecurityEvent($event, $data);
        }
        
        // Fallback simple
        $log_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => self::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'event' => $event,
            'data' => $data
        ];
        
        // Nettoyer les données sensibles
        if(isset($log_data['data']['password'])) {
            $log_data['data']['password'] = '[HIDDEN]';
        }
        if(isset($log_data['data']['token'])) {
            $log_data['data']['token'] = '[HIDDEN]';
        }
        
        $logMessage = "SECURITY: " . json_encode($log_data, JSON_UNESCAPED_UNICODE);
        error_log($logMessage);
    }
    
    /**
     * =======================================
     * MÉTHODES DE VALIDATION AVANCÉES
     * =======================================
     */
    
    /**
     * Valide un upload de fichier
     */
    public static function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880) {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'Paramètres de fichier invalides'];
        }
        
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ['valid' => false, 'error' => 'Aucun fichier envoyé'];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['valid' => false, 'error' => 'Fichier trop volumineux'];
            default:
                return ['valid' => false, 'error' => 'Erreur inconnue'];
        }
        
        if ($file['size'] > $maxSize) {
            return ['valid' => false, 'error' => 'Fichier trop volumineux'];
        }
        
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        
        if (!empty($allowedTypes) && !in_array($mimeType, $allowedTypes)) {
            return ['valid' => false, 'error' => 'Type de fichier non autorisé'];
        }
        
        return ['valid' => true, 'mime_type' => $mimeType];
    }
}

/**
 * =======================================
 * FONCTIONS UTILITAIRES GLOBALES
 * =======================================
 */

if (!function_exists('csrf_token')) {
    function csrf_token() {
        return Security::getCSRFToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
    }
}

if (!function_exists('clean')) {
    function clean($data, $type = 'text') {
        return Security::cleanInput($data, $type);
    }
}

if (!function_exists('escape')) {
    function escape($string) {
        return Security::escapeHtml($string);
    }
}

/**
 * =======================================
 * INITIALISATION AUTOMATIQUE
 * =======================================
 */

// Définir les headers de sécurité automatiquement
Security::setSecurityHeaders();

// Démarrer session sécurisée
Security::startSecureSession();

// Nettoyer périodiquement (1% de chance)
if(mt_rand(1, 100) === 1) {
    Security::cleanup();
}
?>