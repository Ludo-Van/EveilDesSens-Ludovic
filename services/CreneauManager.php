<?php
/**
 * Gestionnaire des créneaux horaires pour L'Éveil des Sens
 * Gère les disponibilités, capacités et horaires d'ouverture
 */

require_once __DIR__ . '/../config/config.php';

class CreneauManager {
    private $connexion;
    private $horaires_ouverture;
    private $capacite_max;
    private $duree_service;
    private $delai_minimum;
    
    /**
     * Constructeur
     * @param PDO $connexion
     */
    public function __construct($connexion) {
        $this->connexion = $connexion;
        $this->initializeConfiguration();
        $this->createRequiredTables();
    }
    
    /**
     * Initialise la configuration par défaut
     */
    private function initializeConfiguration() {
        // Horaires d'ouverture par défaut
        $this->horaires_ouverture = [
            'mardi' => ['12:00', '14:00', '19:00', '22:00'],     // Déjeuner: 12h-14h, Dîner: 19h-22h
            'mercredi' => ['12:00', '14:00', '19:00', '22:00'],
            'jeudi' => ['12:00', '14:00', '19:00', '22:00'],
            'vendredi' => ['12:00', '14:00', '19:00', '23:00'],  // Plus tard le vendredi
            'samedi' => ['12:00', '14:30', '19:00', '23:00'],   // Service plus long le samedi
            'dimanche' => ['12:00', '15:00'],                   // Seulement déjeuner le dimanche
            'lundi' => []                                       // Fermé le lundi
        ];
        
        // Configuration générale
        $this->capacite_max = 60;           // Nombre maximum de couverts
        $this->duree_service = 120;         // Durée moyenne d'un service (120 minutes)
        $this->delai_minimum = defined('MIN_HOURS_BOOKING') ? MIN_HOURS_BOOKING : 2; // Minimum 2h à l'avance
    }
    
    /**
     * Crée les tables nécessaires si elles n'existent pas
     */
    private function createRequiredTables() {
        try {
            // Table des horaires personnalisés
            $sql_horaires = "CREATE TABLE IF NOT EXISTS horaires_ouverture (
                id INT AUTO_INCREMENT PRIMARY KEY,
                jour_semaine ENUM('lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche') NOT NULL,
                heure_debut_midi TIME,
                heure_fin_midi TIME,
                heure_debut_soir TIME,
                heure_fin_soir TIME,
                actif BOOLEAN DEFAULT TRUE,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_jour (jour_semaine)
            ) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            
            // Table des fermetures exceptionnelles
            $sql_fermetures = "CREATE TABLE IF NOT EXISTS fermetures_exceptionnelles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                date_fermeture DATE NOT NULL,
                heure_debut TIME,
                heure_fin TIME,
                raison VARCHAR(255) NOT NULL,
                type_fermeture ENUM('complete', 'partielle') DEFAULT 'complete',
                actif BOOLEAN DEFAULT TRUE,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_date (date_fermeture)
            ) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            
            // Table des créneaux bloqués
            $sql_blocages = "CREATE TABLE IF NOT EXISTS creneaux_bloques (
                id INT AUTO_INCREMENT PRIMARY KEY,
                date_blocage DATE NOT NULL,
                heure_debut TIME NOT NULL,
                heure_fin TIME NOT NULL,
                places_bloquees INT DEFAULT NULL,
                raison VARCHAR(255),
                actif BOOLEAN DEFAULT TRUE,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_date_heure (date_blocage, heure_debut)
            ) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            
            // Table des capacités spéciales
            $sql_capacites = "CREATE TABLE IF NOT EXISTS capacites_speciales (
                id INT AUTO_INCREMENT PRIMARY KEY,
                date_speciale DATE NOT NULL,
                heure_debut TIME,
                heure_fin TIME,
                capacite_max INT NOT NULL,
                raison VARCHAR(255),
                actif BOOLEAN DEFAULT TRUE,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_date (date_speciale)
            ) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            
            $this->connexion->exec($sql_horaires);
            $this->connexion->exec($sql_fermetures);
            $this->connexion->exec($sql_blocages);
            $this->connexion->exec($sql_capacites);
            
            // Insérer les horaires par défaut si la table est vide
            $this->insertDefaultHoraires();
            
        } catch (PDOException $e) {
            logError("Erreur création tables créneaux: " . $e->getMessage(), 'database.log');
            throw new Exception("Erreur initialisation gestionnaire créneaux");
        }
    }
    
    /**
     * Insère les horaires par défaut en base
     */
    private function insertDefaultHoraires() {
        try {
            $stmt = $this->connexion->query("SELECT COUNT(*) FROM horaires_ouverture");
            if ($stmt->fetchColumn() > 0) return; // Déjà initialisé
            
            $horaires_mapping = [
                'lundi' => [null, null, null, null], // Fermé
                'mardi' => ['12:00:00', '14:00:00', '19:00:00', '22:00:00'],
                'mercredi' => ['12:00:00', '14:00:00', '19:00:00', '22:00:00'],
                'jeudi' => ['12:00:00', '14:00:00', '19:00:00', '22:00:00'],
                'vendredi' => ['12:00:00', '14:00:00', '19:00:00', '23:00:00'],
                'samedi' => ['12:00:00', '14:30:00', '19:00:00', '23:00:00'],
                'dimanche' => ['12:00:00', '15:00:00', null, null] // Seulement midi
            ];
            
            $sql = "INSERT INTO horaires_ouverture (jour_semaine, heure_debut_midi, heure_fin_midi, heure_debut_soir, heure_fin_soir) 
                    VALUES (:jour, :debut_midi, :fin_midi, :debut_soir, :fin_soir)";
            $stmt = $this->connexion->prepare($sql);
            
            foreach ($horaires_mapping as $jour => $horaires) {
                $stmt->execute([
                    'jour' => $jour,
                    'debut_midi' => $horaires[0],
                    'fin_midi' => $horaires[1],
                    'debut_soir' => $horaires[2],
                    'fin_soir' => $horaires[3]
                ]);
            }
            
            logError("Horaires par défaut initialisés", 'creneaux.log');
            
        } catch (PDOException $e) {
            logError("Erreur insertion horaires par défaut: " . $e->getMessage(), 'database.log');
        }
    }
    
    /**
     * Récupère les créneaux disponibles pour une date donnée
     * @param string $date Format Y-m-d
     * @param int $nb_personnes
     * @return array
     */
    public function getCreneauxDisponibles($date, $nb_personnes = 2) {
        try {
            // Vérifications préliminaires
            if (!$this->isDateValide($date)) {
                return ['success' => false, 'message' => 'Date invalide'];
            }
            
            if (!$this->isDateDisponible($date)) {
                return ['success' => false, 'message' => 'Restaurant fermé ce jour'];
            }
            
            if (!$this->isDelaiRespect($date)) {
                return ['success' => false, 'message' => 'Réservation trop proche, minimum ' . $this->delai_minimum . 'h à l\'avance'];
            }
            
            // Récupérer les horaires du jour
            $jour_semaine = $this->getJourSemaine($date);
            $horaires = $this->getHorairesJour($jour_semaine);
            
            if (empty($horaires)) {
                return ['success' => false, 'message' => 'Aucun horaire défini pour ce jour'];
            }
            
            // Générer les créneaux
            $creneaux_possibles = $this->genererCreneauxJour($date, $horaires);
            
            // Filtrer selon disponibilités
            $creneaux_disponibles = $this->filtrerCreneauxDisponibles($date, $creneaux_possibles, $nb_personnes);
            
            return [
                'success' => true,
                'date' => $date,
                'jour' => $jour_semaine,
                'nb_personnes' => $nb_personnes,
                'creneaux' => $creneaux_disponibles,
                'nb_creneaux' => count($creneaux_disponibles)
            ];
            
        } catch (Exception $e) {
            logError("Erreur récupération créneaux pour $date: " . $e->getMessage(), 'creneaux.log');
            return ['success' => false, 'message' => 'Erreur technique'];
        }
    }
    
    /**
     * Vérifie si une réservation est possible à un créneau donné
     * @param string $date
     * @param string $heure
     * @param int $nb_personnes
     * @return array
     */
    public function verifierDisponibiliteCreneau($date, $heure, $nb_personnes) {
        try {
            // Vérifications de base
            if (!$this->isDateValide($date) || !$this->isHeureValide($heure)) {
                return ['disponible' => false, 'raison' => 'Date ou heure invalide'];
            }
            
            if (!$this->isDelaiRespect($date, $heure)) {
                return ['disponible' => false, 'raison' => 'Délai minimum non respecté'];
            }
            
            // Vérifier si le restaurant est ouvert
            if (!$this->isCreneauOuvert($date, $heure)) {
                return ['disponible' => false, 'raison' => 'Restaurant fermé à cette heure'];
            }
            
            // Vérifier les fermetures exceptionnelles
            if ($this->isCreneauFermeExceptionnellement($date, $heure)) {
                return ['disponible' => false, 'raison' => 'Fermeture exceptionnelle'];
            }
            
            // Vérifier les blocages
            if ($this->isCreneauBloque($date, $heure, $nb_personnes)) {
                return ['disponible' => false, 'raison' => 'Créneau bloqué ou complet'];
            }
            
            // Calculer la capacité disponible
            $capacite_disponible = $this->getCapaciteDisponible($date, $heure);
            
            if ($capacite_disponible < $nb_personnes) {
                return [
                    'disponible' => false, 
                    'raison' => "Capacité insuffisante (disponible: $capacite_disponible, demandé: $nb_personnes)"
                ];
            }
            
            return [
                'disponible' => true,
                'capacite_disponible' => $capacite_disponible,
                'heure_fin_estimee' => $this->calculerHeureFin($heure),
                'message' => 'Créneau disponible'
            ];
            
        } catch (Exception $e) {
            logError("Erreur vérification créneau $date $heure: " . $e->getMessage(), 'creneaux.log');
            return ['disponible' => false, 'raison' => 'Erreur technique'];
        }
    }
    
    /**
     * Bloque un créneau après réservation
     * @param string $date
     * @param string $heure
     * @param int $nb_personnes
     * @param int $reservation_id
     * @return bool
     */
    public function bloquerCreneau($date, $heure, $nb_personnes, $reservation_id) {
        try {
            // Cette fonction est appelée automatiquement lors d'une réservation
            // Elle met à jour la comptabilité des places disponibles
            
            $heure_fin = $this->calculerHeureFin($heure);
            
            // Log de la réservation pour le suivi
            logError("Créneau réservé: $date $heure - $nb_personnes personnes (Réservation #$reservation_id)", 'creneaux.log');
            
            return true;
            
        } catch (Exception $e) {
            logError("Erreur blocage créneau: " . $e->getMessage(), 'creneaux.log');
            return false;
        }
    }
    
    /**
     * Libère un créneau après annulation
     * @param string $date
     * @param string $heure
     * @param int $nb_personnes
     * @param int $reservation_id
     * @return bool
     */
    public function libererCreneau($date, $heure, $nb_personnes, $reservation_id) {
        try {
            // Log de l'annulation
            logError("Créneau libéré: $date $heure - $nb_personnes personnes (Réservation #$reservation_id annulée)", 'creneaux.log');
            
            return true;
            
        } catch (Exception $e) {
            logError("Erreur libération créneau: " . $e->getMessage(), 'creneaux.log');
            return false;
        }
    }
    
    /**
     * Récupère les horaires d'ouverture pour un jour donné
     * @param string $jour_semaine
     * @return array
     */
    private function getHorairesJour($jour_semaine) {
        try {
            $sql = "SELECT * FROM horaires_ouverture WHERE jour_semaine = :jour AND actif = 1";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['jour' => $jour_semaine]);
            $horaires = $stmt->fetch();
            
            if (!$horaires) {
                return [];
            }
            
            $result = [];
            
            // Service du midi
            if ($horaires['heure_debut_midi'] && $horaires['heure_fin_midi']) {
                $result['midi'] = [
                    'debut' => $horaires['heure_debut_midi'],
                    'fin' => $horaires['heure_fin_midi']
                ];
            }
            
            // Service du soir
            if ($horaires['heure_debut_soir'] && $horaires['heure_fin_soir']) {
                $result['soir'] = [
                    'debut' => $horaires['heure_debut_soir'],
                    'fin' => $horaires['heure_fin_soir']
                ];
            }
            
            return $result;
            
        } catch (PDOException $e) {
            logError("Erreur récupération horaires pour $jour_semaine: " . $e->getMessage(), 'creneaux.log');
            return [];
        }
    }
    
    /**
     * Génère tous les créneaux possibles pour un jour
     * @param string $date
     * @param array $horaires
     * @return array
     */
    private function genererCreneauxJour($date, $horaires) {
        $creneaux = [];
        $intervalle = 30; // Créneaux toutes les 30 minutes
        
        foreach ($horaires as $service => $horaire) {
            $debut = new DateTime($date . ' ' . $horaire['debut']);
            $fin = new DateTime($date . ' ' . $horaire['fin']);
            
            // Ajuster la fin pour laisser le temps du service
            $fin->sub(new DateInterval('PT' . ($this->duree_service/2) . 'M'));
            
            while ($debut <= $fin) {
                $creneaux[] = [
                    'heure' => $debut->format('H:i'),
                    'service' => $service,
                    'heure_fin_estimee' => $debut->add(new DateInterval('PT' . $this->duree_service . 'M'))->format('H:i')
                ];
                
                // Revenir à l'heure de début et ajouter l'intervalle
                $debut->sub(new DateInterval('PT' . $this->duree_service . 'M'));
                $debut->add(new DateInterval('PT' . $intervalle . 'M'));
            }
        }
        
        return $creneaux;
    }
    
    /**
     * Filtre les créneaux selon les disponibilités
     * @param string $date
     * @param array $creneaux_possibles
     * @param int $nb_personnes
     * @return array
     */
    private function filtrerCreneauxDisponibles($date, $creneaux_possibles, $nb_personnes) {
        $creneaux_disponibles = [];
        
        foreach ($creneaux_possibles as $creneau) {
            $verification = $this->verifierDisponibiliteCreneau($date, $creneau['heure'], $nb_personnes);
            
            if ($verification['disponible']) {
                $creneau['capacite_disponible'] = $verification['capacite_disponible'];
                $creneau['statut'] = 'disponible';
                
                // Ajout d'informations utiles
                $creneau['datetime'] = $date . ' ' . $creneau['heure'];
                $creneau['affichage'] = $this->formaterCreneauAffichage($creneau['heure'], $creneau['service']);
                
                $creneaux_disponibles[] = $creneau;
            }
        }
        
        // Trier par heure
        usort($creneaux_disponibles, function($a, $b) {
            return strcmp($a['heure'], $b['heure']);
        });
        
        return $creneaux_disponibles;
    }
    
    /**
     * Calcule la capacité disponible pour un créneau
     * @param string $date
     * @param string $heure
     * @return int
     */
    private function getCapaciteDisponible($date, $heure) {
        try {
            // Capacité de base
            $capacite_base = $this->capacite_max;
            
            // Vérifier s'il y a une capacité spéciale ce jour
            $capacite_speciale = $this->getCapaciteSpeciale($date, $heure);
            if ($capacite_speciale !== null) {
                $capacite_base = $capacite_speciale;
            }
            
            // Soustraire les réservations existantes
            $reservations_existantes = $this->getNombreReservations($date, $heure);
            
            // Soustraire les places bloquées
            $places_bloquees = $this->getPlacesBloqueesManuel($date, $heure);
            
            $capacite_disponible = $capacite_base - $reservations_existantes - $places_bloquees;
            
            return max(0, $capacite_disponible);
            
        } catch (Exception $e) {
            logError("Erreur calcul capacité disponible: " . $e->getMessage(), 'creneaux.log');
            return 0;
        }
    }
    
    /**
     * Compte les réservations existantes pour un créneau
     * @param string $date
     * @param string $heure
     * @return int
     */
    private function getNombreReservations($date, $heure) {
        try {
            // Définir la plage horaire (le service dure environ 2h)
            $heure_debut = new DateTime($date . ' ' . $heure);
            $heure_fin = clone $heure_debut;
            $heure_fin->add(new DateInterval('PT' . $this->duree_service . 'M'));
            
            // Compter les réservations qui se chevauchent avec ce créneau
            $sql = "SELECT COALESCE(SUM(nombre_personnes), 0) as total_personnes
                    FROM reservations 
                    WHERE date_reservation = :date 
                    AND statut IN ('confirmee', 'en_attente')
                    AND (
                        (heure_reservation >= :heure_debut AND heure_reservation < :heure_fin)
                        OR 
                        (ADDTIME(heure_reservation, '02:00:00') > :heure_debut AND heure_reservation < :heure_fin)
                    )";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'date' => $date,
                'heure_debut' => $heure_debut->format('H:i:s'),
                'heure_fin' => $heure_fin->format('H:i:s')
            ]);
            
            return (int)$stmt->fetchColumn();
            
        } catch (PDOException $e) {
            logError("Erreur comptage réservations: " . $e->getMessage(), 'creneaux.log');
            return 0;
        }
    }
    
    /**
     * Récupère le nombre de places bloquées manuellement
     * @param string $date
     * @param string $heure
     * @return int
     */
    private function getPlacesBloqueesManuel($date, $heure) {
        try {
            $sql = "SELECT COALESCE(SUM(places_bloquees), 0) as places_bloquees
                    FROM creneaux_bloques 
                    WHERE date_blocage = :date 
                    AND actif = 1
                    AND :heure >= heure_debut 
                    AND :heure < heure_fin";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'date' => $date,
                'heure' => $heure
            ]);
            
            return (int)$stmt->fetchColumn();
            
        } catch (PDOException $e) {
            logError("Erreur récupération places bloquées: " . $e->getMessage(), 'creneaux.log');
            return 0;
        }
    }
    
    /**
     * Récupère la capacité spéciale pour une date/heure
     * @param string $date
     * @param string $heure
     * @return int|null
     */
    private function getCapaciteSpeciale($date, $heure) {
        try {
            $sql = "SELECT capacite_max FROM capacites_speciales 
                    WHERE date_speciale = :date 
                    AND actif = 1
                    AND (
                        (heure_debut IS NULL AND heure_fin IS NULL)
                        OR 
                        (:heure >= heure_debut AND :heure <= heure_fin)
                    )
                    ORDER BY heure_debut DESC
                    LIMIT 1";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['date' => $date, 'heure' => $heure]);
            
            $result = $stmt->fetchColumn();
            return $result !== false ? (int)$result : null;
            
        } catch (PDOException $e) {
            logError("Erreur récupération capacité spéciale: " . $e->getMessage(), 'creneaux.log');
            return null;
        }
    }
    
    /**
     * Vérifications utilitaires
     */
    
    private function isDateValide($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date && $d >= new DateTime('today');
    }
    
    private function isHeureValide($heure) {
        return preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $heure);
    }
    
    private function isDateDisponible($date) {
        $jour_semaine = $this->getJourSemaine($date);
        $horaires = $this->getHorairesJour($jour_semaine);
        return !empty($horaires) && !$this->isJourFermeExceptionnellement($date);
    }
    
    private function isDelaiRespect($date, $heure = '00:00') {
        $datetime_reservation = new DateTime($date . ' ' . $heure);
        $datetime_limite = new DateTime();
        $datetime_limite->add(new DateInterval('PT' . $this->delai_minimum . 'H'));
        
        return $datetime_reservation >= $datetime_limite;
    }
    
    private function isCreneauOuvert($date, $heure) {
        $jour_semaine = $this->getJourSemaine($date);
        $horaires = $this->getHorairesJour($jour_semaine);
        
        foreach ($horaires as $service) {
            if ($heure >= $service['debut'] && $heure <= $service['fin']) {
                return true;
            }
        }
        
        return false;
    }
    
    private function isJourFermeExceptionnellement($date) {
        try {
            $sql = "SELECT COUNT(*) FROM fermetures_exceptionnelles 
                    WHERE date_fermeture = :date 
                    AND type_fermeture = 'complete' 
                    AND actif = 1";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['date' => $date]);
            
            return $stmt->fetchColumn() > 0;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    private function isCreneauFermeExceptionnellement($date, $heure) {
        try {
            $sql = "SELECT COUNT(*) FROM fermetures_exceptionnelles 
                    WHERE date_fermeture = :date 
                    AND actif = 1
                    AND (
                        type_fermeture = 'complete'
                        OR 
                        (type_fermeture = 'partielle' AND :heure >= heure_debut AND :heure <= heure_fin)
                    )";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['date' => $date, 'heure' => $heure]);
            
            return $stmt->fetchColumn() > 0;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    private function isCreneauBloque($date, $heure, $nb_personnes) {
        $places_bloquees = $this->getPlacesBloqueesManuel($date, $heure);
        $capacite_disponible = $this->getCapaciteDisponible($date, $heure);
        
        return $capacite_disponible < $nb_personnes;
    }
    
    private function getJourSemaine($date) {
        $jours = [
            1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi',
            5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'
        ];
        
        $num_jour = date('N', strtotime($date));
        return $jours[$num_jour];
    }
    
    private function calculerHeureFin($heure_debut) {
        $debut = new DateTime('2000-01-01 ' . $heure_debut);
        $debut->add(new DateInterval('PT' . $this->duree_service . 'M'));
        return $debut->format('H:i');
    }
    
    private function formaterCreneauAffichage($heure, $service) {
        $service_label = $service === 'midi' ? '🍽️ Déjeuner' : '🌙 Dîner';
        return $heure . ' - ' . $service_label;
    }
    
    /**
     * Méthodes d'administration
     */
    
    /**
     * Ajoute une fermeture exceptionnelle
     * @param string $date
     * @param string $raison
     * @param string $type
     * @param string $heure_debut
     * @param string $heure_fin
     * @return bool
     */
    public function ajouterFermetureExceptionnelle($date, $raison, $type = 'complete', $heure_debut = null, $heure_fin = null) {
        try {
            $sql = "INSERT INTO fermetures_exceptionnelles 
                    (date_fermeture, heure_debut, heure_fin, raison, type_fermeture) 
                    VALUES (:date, :heure_debut, :heure_fin, :raison, :type)";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'date' => $date,
                'heure_debut' => $heure_debut,
                'heure_fin' => $heure_fin,
                'raison' => $raison,
                'type' => $type
            ]);
            
            logError("Fermeture exceptionnelle ajoutée: $date - $raison", 'creneaux.log');
            return true;
            
        } catch (PDOException $e) {
            logError("Erreur ajout fermeture exceptionnelle: " . $e->getMessage(), 'creneaux.log');
            return false;
        }
    }
    
    /**
     * Bloque des places sur un créneau
     * @param string $date
     * @param string $heure_debut
     * @param string $heure_fin
     * @param int $places_bloquees
     * @param string $raison
     * @return bool
     */
    public function bloquerPlaces($date, $heure_debut, $heure_fin, $places_bloquees, $raison = '') {
        try {
            $sql = "INSERT INTO creneaux_bloques 
                    (date_blocage, heure_debut, heure_fin, places_bloquees, raison) 
                    VALUES (:date, :heure_debut, :heure_fin, :places, :raison)";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'date' => $date,
                'heure_debut' => $heure_debut,
                'heure_fin' => $heure_fin,
                'places' => $places_bloquees,
                'raison' => $raison
            ]);
            
            logError("Places bloquées: $date $heure_debut-$heure_fin ($places_bloquees places) - $raison", 'creneaux.log');
            return true;
            
        } catch (PDOException $e) {
            logError("Erreur blocage places: " . $e->getMessage(), 'creneaux.log');
            return false;
        }
    }
    
    /**
     * Modifie la capacité pour une date spéciale
     * @param string $date
     * @param int $nouvelle_capacite
     * @param string $raison
     * @param string $heure_debut
     * @param string $heure_fin
     * @return bool
     */
    public function definirCapaciteSpeciale($date, $nouvelle_capacite, $raison = '', $heure_debut = null, $heure_fin = null) {
        try {
            $sql = "INSERT INTO capacites_speciales 
                    (date_speciale, heure_debut, heure_fin, capacite_max, raison) 
                    VALUES (:date, :heure_debut, :heure_fin, :capacite, :raison)
                    ON DUPLICATE KEY UPDATE 
                    capacite_max = :capacite, raison = :raison";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'date' => $date,
                'heure_debut' => $heure_debut,
                'heure_fin' => $heure_fin,
                'capacite' => $nouvelle_capacite,
                'raison' => $raison
            ]);
            
            logError("Capacité spéciale définie: $date - $nouvelle_capacite places - $raison", 'creneaux.log');
            return true;
            
        } catch (PDOException $e) {
            logError("Erreur définition capacité spéciale: " . $e->getMessage(), 'creneaux.log');
            return false;
        }
    }
    
    /**
     * Récupère les statistiques d'occupation
     * @param string $date_debut
     * @param string $date_fin
     * @return array
     */
    public function getStatistiquesOccupation($date_debut, $date_fin) {
        try {
            $sql = "SELECT 
                    date_reservation,
                    COUNT(*) as nb_reservations,
                    SUM(nombre_personnes) as total_couverts,
                    AVG(nombre_personnes) as moyenne_couverts_par_reservation,
                    MIN(heure_reservation) as premiere_reservation,
                    MAX(heure_reservation) as derniere_reservation
                    FROM reservations 
                    WHERE date_reservation BETWEEN :debut AND :fin
                    AND statut IN ('confirmee', 'terminee')
                    GROUP BY date_reservation
                    ORDER BY date_reservation";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['debut' => $date_debut, 'fin' => $date_fin]);
            
            $statistiques = $stmt->fetchAll();
            
            // Calculer les moyennes globales
            $total_reservations = array_sum(array_column($statistiques, 'nb_reservations'));
            $total_couverts = array_sum(array_column($statistiques, 'total_couverts'));
            
            return [
                'periode' => ['debut' => $date_debut, 'fin' => $date_fin],
                'details_par_jour' => $statistiques,
                'resume' => [
                    'total_reservations' => $total_reservations,
                    'total_couverts' => $total_couverts,
                    'taux_occupation_moyen' => $total_couverts > 0 ? round(($total_couverts / ($this->capacite_max * count($statistiques))) * 100, 2) : 0,
                    'moyenne_couverts_par_jour' => count($statistiques) > 0 ? round($total_couverts / count($statistiques), 2) : 0
                ]
            ];
            
        } catch (PDOException $e) {
            logError("Erreur statistiques occupation: " . $e->getMessage(), 'creneaux.log');
            return [];
        }
    }
    
    /**
     * Met à jour les horaires d'ouverture
     * @param string $jour_semaine
     * @param string $debut_midi
     * @param string $fin_midi
     * @param string $debut_soir
     * @param string $fin_soir
     * @return bool
     */
    public function mettreAJourHoraires($jour_semaine, $debut_midi = null, $fin_midi = null, $debut_soir = null, $fin_soir = null) {
        try {
            $sql = "UPDATE horaires_ouverture 
                    SET heure_debut_midi = :debut_midi, 
                        heure_fin_midi = :fin_midi,
                        heure_debut_soir = :debut_soir,
                        heure_fin_soir = :fin_soir
                    WHERE jour_semaine = :jour";
            
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute([
                'jour' => $jour_semaine,
                'debut_midi' => $debut_midi,
                'fin_midi' => $fin_midi,
                'debut_soir' => $debut_soir,
                'fin_soir' => $fin_soir
            ]);
            
            logError("Horaires mis à jour pour $jour_semaine", 'creneaux.log');
            return true;
            
        } catch (PDOException $e) {
            logError("Erreur mise à jour horaires: " . $e->getMessage(), 'creneaux.log');
            return false;
        }
    }
    
    /**
     * Récupère un résumé des créneaux pour les prochains jours
     * @param int $nb_jours
     * @return array
     */
    public function getResumeProchainsJours($nb_jours = 7) {
        $resume = [];
        
        for ($i = 0; $i < $nb_jours; $i++) {
            $date = date('Y-m-d', strtotime("+$i days"));
            $jour_semaine = $this->getJourSemaine($date);
            
            $creneaux = $this->getCreneauxDisponibles($date, 2);
            
            $resume[] = [
                'date' => $date,
                'jour' => ucfirst($jour_semaine),
                'date_formatee' => date('d/m/Y', strtotime($date)),
                'ouvert' => $creneaux['success'],
                'nb_creneaux_disponibles' => $creneaux['success'] ? count($creneaux['creneaux']) : 0,
                'message' => $creneaux['success'] ? 'Ouvert' : $creneaux['message']
            ];
        }
        
        return $resume;
    }
}