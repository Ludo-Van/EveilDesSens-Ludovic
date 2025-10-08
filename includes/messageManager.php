<?php
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');

/**
 * Gestionnaire de messages de contact pour L'Éveil des Sens
 * 
 * Classe pour gérer toutes les opérations liées aux messages de contact :
 * - Traitement et validation des messages
 * - Enregistrement en base de données
 * - Envoi d'emails aux administrateurs
 * - Gestion des statuts et réponses
 * - Anti-spam et protection
 * 
 * @author Van Craeyenest Ludovic
 * @version 1.0
 */

class MessageManager {
    
    private $connexion;
    private $emailManager;
    
    // Configuration anti-spam
    const MAX_MESSAGES_PAR_HEURE = 3;
    const MAX_MESSAGES_PAR_JOUR = 10;
    const LONGUEUR_MIN_MESSAGE = 10;
    const LONGUEUR_MAX_MESSAGE = 2000;
    
    // Sujets autorisés
    const SUJETS_AUTORISES = [
        'information' => 'Demande d\'information',
        'reservation' => 'Réservation',
        'evenement' => 'Organisation d\'événement privé',
        'presse' => 'Demande presse / média',
        'partenariat' => 'Proposition de partenariat',
        'reclamation' => 'Réclamation / Suggestion',
        'carriere' => 'Candidature spontanée',
        'autre' => 'Autre demande'
    ];
    
    public function __construct($connexion_db) {
        $this->connexion = $connexion_db;
        require_once __DIR__ . '/Emailservice.php';
        $this->emailManager = new EmailService();
    }
    
    /**
     * =======================================
     * TRAITEMENT DES MESSAGES
     * =======================================
     */
    
    /**
     * Traiter un nouveau message de contact
     */
    public function traiterNouveauMessage($donnees) {
        try {
            // Validation des données
            $validation = $this->validerDonneesMessage($donnees);
            if (!$validation['success']) {
                return $validation;
            }
            
            // Vérification anti-spam
            $anti_spam = $this->verifierAntiSpam($donnees['email']);
            if (!$anti_spam['allowed']) {
                return [
                    'success' => false,
                    'message' => $anti_spam['message']
                ];
            }
            
            $this->connexion->beginTransaction();
            
            // Enregistrement en base de données
            $message_id = $this->enregistrerMessage($donnees);
            
            if (!$message_id) {
                $this->connexion->rollback();
                return [
                    'success' => false,
                    'message' => 'Erreur lors de l\'enregistrement du message'
                ];
            }
            
            // Envoi d'email à l'administration
            $email_sent = $this->envoyerEmailAdmin($donnees, $message_id);
            
            if ($email_sent) {
                $this->connexion->commit();
                
                // Log de l'événement
                error_log("Nouveau message de contact : ID $message_id - {$donnees['email']} - {$donnees['sujet']}");
                
                return [
                    'success' => true,
                    'message' => 'Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.',
                    'message_id' => $message_id
                ];
            } else {
                $this->connexion->rollback();
                return [
                    'success' => false,
                    'message' => 'Message enregistré mais erreur lors de l\'envoi de la notification. Nous vous recontacterons.'
                ];
            }
            
        } catch (PDOException $e) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollback();
            }
            error_log("Erreur traitement message : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique lors de l\'envoi. Veuillez réessayer.'
            ];
        }
    }
    
    /**
     * =======================================
     * VALIDATION DES DONNÉES
     * =======================================
     */
    
    /**
     * Valide les données d'un message de contact
     */
    private function validerDonneesMessage($donnees) {
        require_once 'security.php';
        $erreurs = [];
        
        // Validation nom
        if (empty($donnees['nom']) || strlen(trim($donnees['nom'])) < 2) {
            $erreurs[] = "Le nom est obligatoire (minimum 2 caractères)";
        } elseif (strlen($donnees['nom']) > 100) {
            $erreurs[] = "Le nom ne peut pas dépasser 100 caractères";
        } elseif (!Security::validateInput($donnees['nom'], 'name')) {
            $erreurs[] = "Le nom contient des caractères non autorisés";
        }
        
        // Validation prénom 
        if (!empty($donnees['prenom'])) {
            if (strlen($donnees['prenom']) > 100) {
                $erreurs[] = "Le prénom ne peut pas dépasser 100 caractères";
            } elseif (!Security::validateInput($donnees['prenom'], 'name')) {
                $erreurs[] = "Le prénom contient des caractères non autorisés";
            }
        }
        
        // Validation email
        if (empty($donnees['email'])) {
            $erreurs[] = "L'adresse email est obligatoire";
        } elseif (!Security::validateInput($donnees['email'], 'email')) {
            $erreurs[] = "Format d'email invalide";
        } elseif (strlen($donnees['email']) > 191) {
            $erreurs[] = "L'adresse email est trop longue";
        }
        
        // Validation téléphone 
        if (!empty($donnees['telephone'])) {
            if (!Security::validateInput($donnees['telephone'], 'phone')) {
                $erreurs[] = "Format de téléphone invalide";
            }
        }
        
        // Validation sujet
        if (empty($donnees['sujet'])) {
            $erreurs[] = "Le sujet est obligatoire";
        } elseif (!array_key_exists($donnees['sujet'], self::SUJETS_AUTORISES)) {
            $erreurs[] = "Sujet non autorisé";
        }
        
        // Validation message
        if (empty($donnees['message'])) {
            $erreurs[] = "Le message est obligatoire";
        } elseif (strlen($donnees['message']) < self::LONGUEUR_MIN_MESSAGE) {
            $erreurs[] = "Le message doit contenir au moins " . self::LONGUEUR_MIN_MESSAGE . " caractères";
        } elseif (strlen($donnees['message']) > self::LONGUEUR_MAX_MESSAGE) {
            $erreurs[] = "Le message ne peut pas dépasser " . self::LONGUEUR_MAX_MESSAGE . " caractères";
        }
        
        // Détection de spam basique
        if (!empty($donnees['message'])) {
            if ($this->detecterSpam($donnees['message'])) {
                $erreurs[] = "Message détecté comme spam";
            }
        }
        
        return [
            'success' => empty($erreurs),
            'message' => empty($erreurs) ? 'Données valides' : 'Erreurs de validation : ' . implode(', ', $erreurs),
            'errors' => $erreurs
        ];
    }
    
    /**
     * =======================================
     * ANTI-SPAM ET PROTECTION
     * =======================================
     */
    
    /**
     * Vérifie les limites anti-spam
     */
    private function verifierAntiSpam($email) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            
            // Vérifier le nombre de messages par heure pour cette IP
            $sql_heure = "SELECT COUNT(*) FROM messages 
                        WHERE ip_adresse = :ip 
                        AND date_envoi > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
            
            $stmt_heure = $this->connexion->prepare($sql_heure);
            $stmt_heure->execute(['ip' => $ip]);
            $messages_heure = $stmt_heure->fetchColumn();
            
            if ($messages_heure >= self::MAX_MESSAGES_PAR_HEURE) {
                return [
                    'allowed' => false,
                    'message' => 'Limite de messages par heure atteinte. Veuillez patienter.'
                ];
            }
            
            // Vérifier le nombre de messages par jour pour cet email
            $sql_jour = "SELECT COUNT(*) FROM messages 
                        WHERE email = :email 
                        AND date_envoi > DATE_SUB(NOW(), INTERVAL 1 DAY)";
            
            $stmt_jour = $this->connexion->prepare($sql_jour);
            $stmt_jour->execute(['email' => $email]);
            $messages_jour = $stmt_jour->fetchColumn();
            
            if ($messages_jour >= self::MAX_MESSAGES_PAR_JOUR) {
                return [
                    'allowed' => false,
                    'message' => 'Limite de messages par jour atteinte pour cette adresse email.'
                ];
            }
            
            // Vérifier les messages identiques (doublon)
            $sql_doublon = "SELECT COUNT(*) FROM messages 
                            WHERE email = :email 
                            AND message = :message 
                            AND date_envoi > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
            
            $stmt_doublon = $this->connexion->prepare($sql_doublon);
            $stmt_doublon->execute([
                'email' => $email,
                'message' => $_POST['message'] ?? ''
            ]);
            $doublons = $stmt_doublon->fetchColumn();
            
            if ($doublons > 0) {
                return [
                    'allowed' => false,
                    'message' => 'Message identique déjà envoyé récemment.'
                ];
            }
            
            return [
                'allowed' => true,
                'message' => 'Autorisé'
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur vérification anti-spam : " . $e->getMessage());
            // En cas d'erreur, on autorise par sécurité
            return [
                'allowed' => true,
                'message' => 'Vérification impossible, autorisé par défaut'
            ];
        }
    }
    
    /**
     * Détection de spam basique
     */
    private function detecterSpam($message) {
        $mots_spam = [
            'viagra', 'casino', 'lottery', 'winner', 'congratulations',
            'million', 'inherit', 'urgent', 'confidential', 'bitcoin',
            'crypto', 'investment', 'profit', 'guaranteed'
        ];
        
        $message_lower = strtolower($message);
        
        foreach ($mots_spam as $mot) {
            if (strpos($message_lower, $mot) !== false) {
                return true;
            }
        }
        
        // Vérifier trop de liens
        if (preg_match_all('/https?:\/\//', $message) > 2) {
            return true;
        }
        
        // Vérifier répétition excessive
        if (preg_match('/(.)\1{10,}/', $message)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * =======================================
     * ENREGISTREMENT ET EMAILS
     * =======================================
     */
    
    /**
     * Enregistre le message en base de données
     */
    private function enregistrerMessage($donnees) {
        try {
            require_once 'security.php';
            
            $sql = "INSERT INTO messages 
                    (nom, prenom, email, telephone, sujet, message, statut, ip_adresse, user_agent) 
                    VALUES 
                    (:nom, :prenom, :email, :telephone, :sujet, :message, 'nouveau', :ip, :user_agent)";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute([
                'nom' => Security::cleanInput($donnees['nom']),
                'prenom' => Security::cleanInput($donnees['prenom'] ?? ''),
                'email' => Security::cleanInput($donnees['email'], 'email'),
                'telephone' => Security::cleanInput($donnees['telephone'] ?? ''),
                'sujet' => $donnees['sujet'], // Déjà validé contre la liste autorisée
                'message' => Security::cleanInput($donnees['message']),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
            ]);
            
            if ($result) {
                return $this->connexion->lastInsertId();
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Erreur enregistrement message : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoie l'email à l'administration
     */
    private function envoyerEmailAdmin($donnees, $message_id) {
        try {
            $sujet_libelle = self::SUJETS_AUTORISES[$donnees['sujet']] ?? 'Autre demande';
            
            $donnees_email = [
                'nom' => $donnees['nom'],
                'prenom' => $donnees['prenom'] ?? '',
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'] ?? '',
                'sujet' => $sujet_libelle,
                'message' => $donnees['message'],
                'message_id' => $message_id,
                'date_envoi' => date('d/m/Y H:i:s'),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ];
            
            return $this->emailManager->envoyerNotificationEquipe($donnees_email);
            
        } catch (Exception $e) {
            error_log("Erreur envoi email admin : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * =======================================
     * GESTION DES STATUTS
     * =======================================
     */
    
    /**
     * Marquer un message comme lu
     */
    public function marquerCommeLu($message_id) {
        try {
            $sql = "UPDATE messages 
                    SET statut = 'lu', date_lecture = NOW() 
                    WHERE id = :id AND statut = 'nouveau'";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute(['id' => $message_id]);
            
            if ($result && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Message marqué comme lu'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Message introuvable ou déjà lu'
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Erreur marquer comme lu : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique'
            ];
        }
    }
    
    /**
     * Marquer un message comme traité
     */
    public function marquerCommeTraite($message_id, $reponse = null) {
        try {
            $sql = "UPDATE messages 
                    SET statut = 'traite', date_reponse = NOW()";
            
            $params = ['id' => $message_id];
            
            if ($reponse) {
                $sql .= ", reponse = :reponse";
                $params['reponse'] = $reponse;
            }
            
            $sql .= " WHERE id = :id";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Message marqué comme traité'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Message introuvable'
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Erreur marquer comme traité : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique'
            ];
        }
    }
    
    /**
     * Archiver un message
     */
    public function archiverMessage($message_id) {
        try {
            $sql = "UPDATE messages 
                    SET statut = 'archive' 
                    WHERE id = :id";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute(['id' => $message_id]);
            
            if ($result && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Message archivé'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Message introuvable'
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Erreur archivage message : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique'
            ];
        }
    }
    
    /**
     * =======================================
     * RÉCUPÉRATION DES DONNÉES
     * =======================================
     */
    
    /**
     * Récupérer un message par ID
     */
    public function getMessageById($id) {
        try {
            $sql = "SELECT * FROM messages WHERE id = :id";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['id' => $id]);
            
            return $stmt->fetch();
            
        } catch (PDOException $e) {
            error_log("Erreur récupération message : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer tous les messages avec filtres
     */
    public function getMessages($filtres = []) {
        try {
            $where_conditions = [];
            $params = [];
            
            // Filtres disponibles
            if (!empty($filtres['statut'])) {
                $where_conditions[] = "statut = :statut";
                $params['statut'] = $filtres['statut'];
            }
            
            if (!empty($filtres['sujet'])) {
                $where_conditions[] = "sujet = :sujet";
                $params['sujet'] = $filtres['sujet'];
            }
            
            if (!empty($filtres['email'])) {
                $where_conditions[] = "email LIKE :email";
                $params['email'] = '%' . $filtres['email'] . '%';
            }
            
            if (!empty($filtres['date_debut'])) {
                $where_conditions[] = "DATE(date_envoi) >= :date_debut";
                $params['date_debut'] = $filtres['date_debut'];
            }
            
            if (!empty($filtres['date_fin'])) {
                $where_conditions[] = "DATE(date_envoi) <= :date_fin";
                $params['date_fin'] = $filtres['date_fin'];
            }
            
            $where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);
            
            $sql = "SELECT * FROM messages 
                    $where_clause 
                    ORDER BY 
                        CASE WHEN statut = 'nouveau' THEN 1 ELSE 2 END,
                        date_envoi DESC";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Erreur récupération messages : " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compter les messages non lus
     */
    public function compterMessagesNonLus() {
        try {
            $sql = "SELECT COUNT(*) FROM messages WHERE statut = 'nouveau'";
            $stmt = $this->connexion->query($sql);
            return $stmt->fetchColumn();
            
        } catch (PDOException $e) {
            error_log("Erreur comptage messages : " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * =======================================
     * STATISTIQUES
     * =======================================
     */
    
    /**
     * Obtenir les statistiques des messages
     */
    public function getStatistiques() {
        try {
            $stats = [];
            
            // Statistiques générales
            $sql_general = "SELECT 
                COUNT(*) as total_messages,
                SUM(CASE WHEN statut = 'nouveau' THEN 1 ELSE 0 END) as nouveaux,
                SUM(CASE WHEN statut = 'lu' THEN 1 ELSE 0 END) as lus,
                SUM(CASE WHEN statut = 'traite' THEN 1 ELSE 0 END) as traites,
                SUM(CASE WHEN statut = 'archive' THEN 1 ELSE 0 END) as archives,
                SUM(CASE WHEN DATE(date_envoi) = CURDATE() THEN 1 ELSE 0 END) as aujourd_hui,
                SUM(CASE WHEN date_envoi > DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as cette_semaine
                FROM messages";
            
            $stmt_general = $this->connexion->query($sql_general);
            $stats['general'] = $stmt_general->fetch();
            
            // Répartition par sujet
            $sql_sujets = "SELECT 
                sujet,
                COUNT(*) as nombre,
                ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM messages), 2) as pourcentage
                FROM messages 
                GROUP BY sujet 
                ORDER BY nombre DESC";
            
            $stmt_sujets = $this->connexion->query($sql_sujets);
            $stats['sujets'] = $stmt_sujets->fetchAll();
            
            // Messages par mois (6 derniers mois)
            $sql_mois = "SELECT 
                DATE_FORMAT(date_envoi, '%Y-%m') as mois,
                COUNT(*) as nombre
                FROM messages 
                WHERE date_envoi > DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY mois 
                ORDER BY mois DESC";
            
            $stmt_mois = $this->connexion->query($sql_mois);
            $stats['par_mois'] = $stmt_mois->fetchAll();
            
            return $stats;
            
        } catch (PDOException $e) {
            error_log("Erreur statistiques messages : " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * =======================================
     * UTILITAIRES
     * =======================================
     */
    
    /**
     * Nettoyer les anciens messages
     */
    public function nettoyerAnciensMessages() {
        try {
            // Supprimer les messages archivés de plus de 2 ans
            $sql = "DELETE FROM messages 
                    WHERE statut = 'archive' 
                    AND date_envoi < DATE_SUB(NOW(), INTERVAL 2 YEAR)";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute();
            
            if ($result) {
                $nb_supprimees = $stmt->rowCount();
                if ($nb_supprimees > 0) {
                    error_log("Nettoyage messages : $nb_supprimees anciens messages supprimés");
                }
                return $nb_supprimees;
            }
            
            return 0;
            
        } catch (PDOException $e) {
            error_log("Erreur nettoyage messages : " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Obtenir la liste des sujets autorisés
     */
    public static function getSujetsAutorises() {
        return self::SUJETS_AUTORISES;
    }
    
    /**
     * Obtenir le libellé d'un sujet
     */
    public static function getLibelleSujet($sujet) {
        return self::SUJETS_AUTORISES[$sujet] ?? 'Sujet inconnu';
    }
    
    /**
     * Formater la date d'envoi pour l'affichage
     */
    public static function formaterDateEnvoi($date) {
        $date_obj = DateTime::createFromFormat('Y-m-d H:i:s', $date);
        if ($date_obj) {
            return $date_obj->format('d/m/Y à H:i');
        }
        return $date;
    }
}

?>