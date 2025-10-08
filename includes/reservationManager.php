<?php
/**
 * Gestionnaire de réservations pour L'Éveil des Sens
 * 
 * Classe pour gérer toutes les opérations liées aux réservations :
 * - Création et validation des réservations
 * - Vérification des disponibilités
 * - Gestion des statuts et notifications
 * - Statistiques et rapports
 * 
 * @author Van Craeyenest Ludovic
 * @version 1.0
 */

class ReservationManager {
    
    private $connexion;
    private $emailManager;
    
    // Configuration des créneaux
    const CRENEAUX_DEJEUNER = [
        '12:00', '12:15', '12:30', '12:45', 
        '13:00', '13:15', '13:30', '13:45', '14:00'
    ];
    
    const CRENEAUX_DINER = [
        '19:00', '19:15', '19:30', '19:45', 
        '20:00', '20:15', '20:30', '20:45', 
        '21:00', '21:15', '21:30'
    ];
    
    const MAX_PERSONNES_PAR_CRENEAU = 100; // Capacité totale du restaurant
    const MAX_RESERVATIONS_PAR_CRENEAU = 15; // Nombre max de réservations par créneau
    const DELAI_ANNULATION_GRATUITE = 24; // heures
    
    public function __construct($connexion_db) {
        $this->connexion = $connexion_db;
        
        // Utiliser le EmailService existant
        if (file_exists(__DIR__ . '/EmailService.php')) {
            require_once __DIR__ . '/EmailService.php';
            $this->emailManager = new EmailService($connexion_db);
        } elseif (file_exists(__DIR__ . '/Emailservice.php')) {
            require_once __DIR__ . '/Emailservice.php';
            $this->emailManager = new EmailService($connexion_db);
        } else {
            error_log("Fichier EmailService.php introuvable dans " . __DIR__);
            throw new Exception("Gestionnaire d'email non disponible");
        }
    }
    
    /**
     * =======================================
     * CRÉATION DE RÉSERVATION
     * =======================================
     */
    
    /**
     * Créer une nouvelle réservation
     */
    public function creerReservation($donnees) {
        try {
            // Démarrer la session si elle n'est pas déjà démarrée
            if (session_status() == PHP_SESSION_NONE) {
                session_start();
            }
            
            // Validation des données
            $validation = $this->validerDonneesReservation($donnees);
            if (!$validation['success']) {
                return $validation;
            }
            
            // Vérifier la disponibilité
            $disponibilite = $this->verifierDisponibilite(
                $donnees['date_reservation'],
                $donnees['heure_reservation'],
                $donnees['nombre_personnes']
            );
            
            if (!$disponibilite['available']) {
                return [
                    'success' => false,
                    'message' => $disponibilite['message']
                ];
            }
            
            $this->connexion->beginTransaction();
            
            // Générer token d'annulation unique
            $token_annulation = bin2hex(random_bytes(32));
            
            // Déterminer l'user_id si l'utilisateur est connecté
            $user_id = null;
            if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
                $user_id = $_SESSION['user_id'];
            }
            
            // Insertion en base
            $sql = "INSERT INTO reservations 
                    (nom, prenom, email, telephone, date_reservation, heure_reservation, 
                    nombre_personnes, occasion, menu_preference, remarques, user_id, 
                    token_annulation, ip_adresse, statut) 
                    VALUES 
                    (:nom, :prenom, :email, :telephone, :date, :heure, :personnes, 
                    :occasion, :menu, :remarques, :user_id, :token, :ip, 'en_attente')";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute([
                'nom' => $donnees['nom'],
                'prenom' => $donnees['prenom'] ?? null,
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'],
                'date' => $donnees['date_reservation'],
                'heure' => $donnees['heure_reservation'],
                'personnes' => $donnees['nombre_personnes'],
                'occasion' => $donnees['occasion'] ?? null,
                'menu' => $donnees['menu_preference'] ?? null,
                'remarques' => $donnees['remarques'] ?? null,
                'user_id' => $user_id,
                'token' => $token_annulation,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
            
            if (!$result) {
                $this->connexion->rollback();
                return [
                    'success' => false,
                    'message' => 'Erreur lors de l\'enregistrement de la réservation.'
                ];
            }
            
            $reservation_id = $this->connexion->lastInsertId();
            
            // Préparer les données pour l'email
            $donnees_email = array_merge($donnees, [
                'id' => $reservation_id,
                'token_annulation' => $token_annulation
            ]);
            
            // Envoyer email de confirmation au client
            $email_client_sent = $this->emailManager->envoyerConfirmationReservation($donnees_email);
            
            // Envoyer notification à l'admin
            $email_admin_sent = $this->emailManager->envoyerNotificationReservation($donnees_email);
            
            if ($email_client_sent['success']) {
                $this->connexion->commit();
                
                // Log de l'événement
                error_log("Nouvelle réservation créée : ID $reservation_id - {$donnees['email']} - {$donnees['date_reservation']} {$donnees['heure_reservation']}");
                
                return [
                    'success' => true,
                    'message' => 'Votre réservation a été enregistrée avec succès ! Un email de confirmation vous a été envoyé.',
                    'reservation_id' => $reservation_id,
                    'token_annulation' => $token_annulation
                ];
                
            } else {
                $this->connexion->rollback();
                return [
                    'success' => false,
                    'message' => 'Erreur lors de l\'envoi de l\'email de confirmation. Veuillez nous contacter par téléphone.'
                ];
            }
            
        } catch (PDOException $e) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollback();
            }
            error_log("Erreur création réservation : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique lors de l\'enregistrement. Veuillez réessayer.'
            ];
        }
    }
    
    /**
     * =======================================
     * VALIDATION DES DONNÉES
     * =======================================
     */
    
    /**
     * Valide les données d'une réservation
     */
    private function validerDonneesReservation($donnees) {
        $erreurs = [];
        
        // Validation nom (obligatoire)
        if (empty($donnees['nom']) || strlen(trim($donnees['nom'])) < 2) {
            $erreurs[] = "Le nom est obligatoire (minimum 2 caractères)";
        }
        
        // Validation email
        if (empty($donnees['email']) || !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "Une adresse email valide est obligatoire";
        }
        
        // Validation téléphone
        if (empty($donnees['telephone'])) {
            $erreurs[] = "Le numéro de téléphone est obligatoire";
        } else {
            $tel_clean = preg_replace('/[^0-9+]/', '', $donnees['telephone']);
            if (!preg_match('/^(\+33|0)[1-9](\d{8})$/', $tel_clean)) {
                $erreurs[] = "Format de téléphone invalide";
            }
        }
        
        // Validation date
        if (empty($donnees['date_reservation'])) {
            $erreurs[] = "La date de réservation est obligatoire";
        } else {
            $date_reservation = DateTime::createFromFormat('Y-m-d', $donnees['date_reservation']);
            if (!$date_reservation) {
                $erreurs[] = "Format de date invalide";
            } else {
                // Vérifier que c'est au moins demain
                $demain = new DateTime('tomorrow');
                if ($date_reservation < $demain) {
                    $erreurs[] = "La réservation doit être faite au moins 24h à l'avance";
                }
                
                // Vérifier jour de fermeture (dimanche=0, lundi=1)
                $jour_semaine = $date_reservation->format('w');
                if ($jour_semaine == 0 || $jour_semaine == 1) {
                    $erreurs[] = "Nous sommes fermés le dimanche et le lundi";
                }
                
                // Vérifier dans les 3 mois maximum
                $limite = new DateTime('+3 months');
                if ($date_reservation > $limite) {
                    $erreurs[] = "Réservation possible uniquement dans les 3 prochains mois";
                }
            }
        }
        
        // Validation heure
        if (empty($donnees['heure_reservation'])) {
            $erreurs[] = "L'heure de réservation est obligatoire";
        } else {
            $creneaux_valides = array_merge(self::CRENEAUX_DEJEUNER, self::CRENEAUX_DINER);
            if (!in_array($donnees['heure_reservation'], $creneaux_valides)) {
                $erreurs[] = "Créneau horaire non disponible";
            }
        }
        
        // Validation nombre de personnes
        if (empty($donnees['nombre_personnes']) || !is_numeric($donnees['nombre_personnes'])) {
            $erreurs[] = "Le nombre de personnes est obligatoire";
        } else {
            $nb_personnes = (int)$donnees['nombre_personnes'];
            if ($nb_personnes < 1 || $nb_personnes > 20) {
                $erreurs[] = "Nombre de personnes invalide (1 à 20 personnes)";
            }
        }
        
        // Validation optionnelle des autres champs
        if (!empty($donnees['remarques']) && strlen($donnees['remarques']) > 1000) {
            $erreurs[] = "Les remarques ne peuvent pas dépasser 1000 caractères";
        }
        
        return [
            'success' => empty($erreurs),
            'message' => empty($erreurs) ? 'Données valides' : 'Erreurs de validation : ' . implode(', ', $erreurs),
            'errors' => $erreurs
        ];
    }
    
    /**
     * =======================================
     * VÉRIFICATION DISPONIBILITÉ
     * =======================================
     */
    
    /**
     * Vérifie la disponibilité pour une date/heure donnée
     */
    public function verifierDisponibilite($date, $heure, $nb_personnes = 1) {
        try {
            // Vérifier les réservations existantes pour ce créneau
            $sql = "SELECT COUNT(*) as nb_reservations, SUM(nombre_personnes) as total_personnes 
                    FROM reservations 
                    WHERE date_reservation = :date 
                    AND heure_reservation = :heure 
                    AND statut IN ('en_attente', 'confirmee')";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'date' => $date,
                'heure' => $heure
            ]);
            
            $result = $stmt->fetch();
            $nb_reservations_existantes = $result['nb_reservations'];
            $nb_personnes_existantes = $result['total_personnes'] ?: 0;
            
            // Vérifier les limites
            if ($nb_reservations_existantes >= self::MAX_RESERVATIONS_PAR_CRENEAU) {
                return [
                    'available' => false,
                    'message' => 'Ce créneau est complet (nombre maximum de réservations atteint)'
                ];
            }
            
            if (($nb_personnes_existantes + $nb_personnes) > self::MAX_PERSONNES_PAR_CRENEAU) {
                return [
                    'available' => false,
                    'message' => 'Capacité insuffisante pour ce créneau'
                ];
            }
            
            return [
                'available' => true,
                'message' => 'Créneau disponible',
                'reservations_existantes' => $nb_reservations_existantes,
                'personnes_existantes' => $nb_personnes_existantes
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur vérification disponibilité : " . $e->getMessage());
            return [
                'available' => false,
                'message' => 'Erreur lors de la vérification des disponibilités'
            ];
        }
    }
    
    /**
     * Obtient les créneaux disponibles pour une date
     */
    public function getCreneauxDisponibles($date) {
        $creneaux_disponibles = [];
        
        $tous_creneaux = array_merge(
            array_map(fn($h) => ['heure' => $h, 'service' => 'Déjeuner'], self::CRENEAUX_DEJEUNER),
            array_map(fn($h) => ['heure' => $h, 'service' => 'Dîner'], self::CRENEAUX_DINER)
        );
        
        foreach ($tous_creneaux as $creneau) {
            $disponibilite = $this->verifierDisponibilite($date, $creneau['heure']);
            if ($disponibilite['available']) {
                $creneaux_disponibles[] = [
                    'heure' => $creneau['heure'],
                    'service' => $creneau['service'],
                    'places_restantes' => self::MAX_PERSONNES_PAR_CRENEAU - $disponibilite['personnes_existantes']
                ];
            }
        }
        
        return $creneaux_disponibles;
    }
    
    /**
     * =======================================
     * GESTION DES STATUTS
     * =======================================
     */
    
    /**
     * Confirmer une réservation
     */
    public function confirmerReservation($reservation_id) {
        try {
            $sql = "UPDATE reservations 
                    SET statut = 'confirmee', date_confirmation = NOW() 
                    WHERE id = :id AND statut = 'en_attente'";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute(['id' => $reservation_id]);
            
            if ($result && $stmt->rowCount() > 0) {
                // Récupérer les détails pour l'email
                $reservation = $this->getReservationById($reservation_id);
                if ($reservation) {
                    // Envoyer email de confirmation (optionnel)
                    error_log("Réservation confirmée : ID $reservation_id");
                }
                
                return [
                    'success' => true,
                    'message' => 'Réservation confirmée avec succès'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Réservation introuvable ou déjà confirmée'
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Erreur confirmation réservation : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique lors de la confirmation'
            ];
        }
    }
    
    /**
     * Annuler une réservation
     */
    public function annulerReservation($reservation_id, $token = null) {
        try {
            // Si un token est fourni, vérifier qu'il correspond
            $where_clause = "id = :id";
            $params = ['id' => $reservation_id];
            
            if ($token) {
                $where_clause .= " AND token_annulation = :token";
                $params['token'] = $token;
            }
            
            // Vérifier que la réservation peut être annulée
            $sql_check = "SELECT * FROM reservations WHERE $where_clause AND statut IN ('en_attente', 'confirmee')";
            $stmt_check = $this->connexion->prepare($sql_check);
            $stmt_check->execute($params);
            $reservation = $stmt_check->fetch();
            
            if (!$reservation) {
                return [
                    'success' => false,
                    'message' => 'Réservation introuvable ou déjà annulée'
                ];
            }
            
            // Vérifier le délai d'annulation gratuite
            $date_reservation = new DateTime($reservation['date_reservation'] . ' ' . $reservation['heure_reservation']);
            $maintenant = new DateTime();
            $delai = $date_reservation->getTimestamp() - $maintenant->getTimestamp();
            $delai_heures = $delai / 3600;
            
            if ($delai_heures < self::DELAI_ANNULATION_GRATUITE) {
                return [
                    'success' => false,
                    'message' => 'Délai d\'annulation gratuite dépassé (24h avant la réservation)'
                ];
            }
            
            // Annuler la réservation
            $sql = "UPDATE reservations 
                    SET statut = 'annulee', date_annulation = NOW() 
                    WHERE $where_clause";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                error_log("Réservation annulée : ID $reservation_id");
                
                return [
                    'success' => true,
                    'message' => 'Réservation annulée avec succès',
                    'reservation' => $reservation
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Erreur lors de l\'annulation'
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Erreur annulation réservation : " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur technique lors de l\'annulation'
            ];
        }
    }
    
    /**
     * Marquer une réservation comme terminée
     */
    public function terminerReservation($reservation_id) {
        try {
            $sql = "UPDATE reservations 
                    SET statut = 'terminee' 
                    WHERE id = :id AND statut = 'confirmee'";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute(['id' => $reservation_id]);
            
            if ($result && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Réservation marquée comme terminée'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Réservation introuvable ou pas confirmée'
                ];
            }
            
        } catch (PDOException $e) {
            error_log("Erreur fin réservation : " . $e->getMessage());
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
     * Récupérer une réservation par ID
     */
    public function getReservationById($id) {
        try {
            $sql = "SELECT r.*, u.prenom as user_prenom, u.nom as user_nom 
                    FROM reservations r 
                    LEFT JOIN users u ON r.user_id = u.id 
                    WHERE r.id = :id";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['id' => $id]);
            
            return $stmt->fetch();
            
        } catch (PDOException $e) {
            error_log("Erreur récupération réservation : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les réservations d'un utilisateur
     */
    public function getReservationsUtilisateur($user_id) {
        try {
            $sql = "SELECT * FROM reservations 
                    WHERE user_id = :user_id 
                    ORDER BY date_reservation DESC, heure_reservation DESC";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['user_id' => $user_id]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Erreur récupération réservations utilisateur : " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupérer toutes les réservations avec filtres
     */
    public function getReservations($filtres = []) {
        try {
            $where_conditions = [];
            $params = [];
            
            // Filtres disponibles
            if (!empty($filtres['statut'])) {
                $where_conditions[] = "statut = :statut";
                $params['statut'] = $filtres['statut'];
            }
            
            if (!empty($filtres['date_debut'])) {
                $where_conditions[] = "date_reservation >= :date_debut";
                $params['date_debut'] = $filtres['date_debut'];
            }
            
            if (!empty($filtres['date_fin'])) {
                $where_conditions[] = "date_reservation <= :date_fin";
                $params['date_fin'] = $filtres['date_fin'];
            }
            
            if (!empty($filtres['email'])) {
                $where_conditions[] = "email LIKE :email";
                $params['email'] = '%' . $filtres['email'] . '%';
            }
            
            $where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);
            
            $sql = "SELECT r.*, u.prenom as user_prenom, u.nom as user_nom 
                    FROM reservations r 
                    LEFT JOIN users u ON r.user_id = u.id 
                    $where_clause
                    ORDER BY r.date_reservation DESC, r.heure_reservation DESC";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Erreur récupération réservations : " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * =======================================
     * STATISTIQUES
     * =======================================
     */
    
    /**
     * Obtenir les statistiques des réservations
     */
    public function getStatistiques() {
        try {
            $stats = [];
            
            // Statistiques générales
            $sql_general = "SELECT 
                COUNT(*) as total_reservations,
                SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
                SUM(CASE WHEN statut = 'confirmee' THEN 1 ELSE 0 END) as confirmees,
                SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as annulees,
                SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees,
                SUM(CASE WHEN DATE(date_reservation) = CURDATE() THEN 1 ELSE 0 END) as aujourd_hui,
                SUM(CASE WHEN DATE(date_demande) = CURDATE() THEN 1 ELSE 0 END) as demandes_aujourd_hui,
                AVG(nombre_personnes) as moyenne_personnes
                FROM reservations";
            
            $stmt_general = $this->connexion->query($sql_general);
            $stats['general'] = $stmt_general->fetch();
            
            // Répartition par service
            $sql_services = "SELECT 
                CASE 
                    WHEN heure_reservation BETWEEN '12:00' AND '14:00' THEN 'Déjeuner'
                    ELSE 'Dîner'
                END as service,
                COUNT(*) as nombre,
                AVG(nombre_personnes) as moyenne_personnes
                FROM reservations 
                WHERE statut IN ('confirmee', 'terminee')
                GROUP BY service";
            
            $stmt_services = $this->connexion->query($sql_services);
            $stats['services'] = $stmt_services->fetchAll();
            
            // Top 5 des créneaux les plus demandés
            $sql_creneaux = "SELECT 
                heure_reservation,
                COUNT(*) as nombre_reservations,
                SUM(nombre_personnes) as total_personnes
                FROM reservations 
                WHERE statut IN ('en_attente', 'confirmee', 'terminee')
                GROUP BY heure_reservation 
                ORDER BY nombre_reservations DESC 
                LIMIT 5";
            
            $stmt_creneaux = $this->connexion->query($sql_creneaux);
            $stats['creneaux_populaires'] = $stmt_creneaux->fetchAll();
            
            return $stats;
            
        } catch (PDOException $e) {
            error_log("Erreur récupération statistiques : " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * =======================================
     * UTILITAIRES
     * =======================================
     */
    
    /**
     * Nettoyer les anciennes réservations
     */
    public function nettoyerAnciennesReservations() {
        try {
            // Supprimer les réservations en attente de plus de 7 jours
            $sql = "DELETE FROM reservations 
                    WHERE statut = 'en_attente' 
                    AND date_demande < DATE_SUB(NOW(), INTERVAL 7 DAY)";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute();
            
            if ($result) {
                $nb_supprimees = $stmt->rowCount();
                if ($nb_supprimees > 0) {
                    error_log("Nettoyage réservations : $nb_supprimees réservations expirées supprimées");
                }
                return $nb_supprimees;
            }
            
            return 0;
            
        } catch (PDOException $e) {
            error_log("Erreur nettoyage réservations : " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Valider le format d'une heure
     */
    public static function validerFormatHeure($heure) {
        return preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $heure);
    }
    
    /**
     * Obtenir le nom du service selon l'heure
     */
    public static function getServiceParHeure($heure) {
        if (in_array($heure, self::CRENEAUX_DEJEUNER)) {
            return 'Déjeuner';
        } elseif (in_array($heure, self::CRENEAUX_DINER)) {
            return 'Dîner';
        } else {
            return 'Inconnu';
        }
    }
    
    /**
     * Formater une date pour l'affichage
     */
    public static function formaterDate($date) {
        $date_obj = DateTime::createFromFormat('Y-m-d', $date);
        if ($date_obj) {
            return $date_obj->format('d/m/Y');
        }
        return $date;
    }
    
    /**
     * Formater une heure pour l'affichage
     */
    public static function formaterHeure($heure) {
        $heure_obj = DateTime::createFromFormat('H:i:s', $heure);
        if (!$heure_obj) {
            $heure_obj = DateTime::createFromFormat('H:i', $heure);
        }
        
        if ($heure_obj) {
            return $heure_obj->format('H\hi');
        }
        return $heure;
    }
}

?>