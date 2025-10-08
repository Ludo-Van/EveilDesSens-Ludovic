<?php
/**
 * Gestionnaire d'utilisateurs pour L'Éveil des Sens
 * Classe pour gérer toutes les opérations liées aux utilisateurs
 */

class UserManager {
    private $connexion;
    
    public function __construct($connexion_db) {
        $this->connexion = $connexion_db;
    }
    
    /**
     * Créer un nouvel utilisateur
     */
    public function creerUtilisateur($donnees) {
        try {
            // Vérification de l'unicité de l'email
            if ($this->emailExiste($donnees['email'])) {
                return ['success' => false, 'message' => 'Cette adresse email est déjà utilisée.'];
            }
            
            // Génération du token de vérification
            $token_verification = bin2hex(random_bytes(32));
            
            // Hashage du mot de passe
            $mot_de_passe_hash = password_hash($donnees['mot_de_passe'], PASSWORD_DEFAULT);
            
            // Préparation des données
            $telephone = !empty($donnees['telephone']) ? preg_replace('/[^0-9]/', '', $donnees['telephone']) : null;
            
            $sql = "INSERT INTO users (civilite, prenom, nom, mail, mdp, telephone, adresse, cp, ville, pays, token_verification) 
                    VALUES (:civilite, :prenom, :nom, :email, :mdp, :telephone, :adresse, :cp, :ville, :pays, :token)";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute([
                'civilite' => $donnees['civilite'],
                'prenom' => $donnees['prenom'],
                'nom' => $donnees['nom'],
                'email' => $donnees['email'],
                'mdp' => $mot_de_passe_hash,
                'telephone' => $telephone,
                'adresse' => $donnees['adresse'] ?? null,
                'cp' => $donnees['code_postal'] ?? null,
                'ville' => $donnees['ville'] ?? null,
                'pays' => $donnees['pays'] ?? 'France',
                'token' => $token_verification
            ]);
            
            if ($result) {
                $user_id = $this->connexion->lastInsertId();
                return [
                    'success' => true, 
                    'message' => 'Utilisateur créé avec succès.',
                    'user_id' => $user_id,
                    'token_verification' => $token_verification
                ];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la création de l\'utilisateur.'];
            
        } catch (PDOException $e) {
            error_log("Erreur création utilisateur : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors de la création.'];
        }
    }
    
    /**
     * Authentifier un utilisateur
     */
    public function authentifier($email, $mot_de_passe) {
        try {
            $sql = "SELECT * FROM users WHERE mail = :email AND actif = TRUE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($mot_de_passe, $user['mdp'])) {
                if (!$user['email_verifie']) {
                    return ['success' => false, 'message' => 'Veuillez vérifier votre adresse email avant de vous connecter.'];
                }
                
                // Mise à jour de la dernière connexion
                $this->mettreAJourDerniereConnexion($user['id']);
                
                return [
                    'success' => true,
                    'user' => $user,
                    'message' => 'Authentification réussie.'
                ];
            }
            
            return ['success' => false, 'message' => 'Identifiants incorrects.'];
            
        } catch (PDOException $e) {
            error_log("Erreur authentification : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors de l\'authentification.'];
        }
    }
    
    /**
     * Vérifier un email avec le token
     */
    public function verifierEmail($token) {
        try {
            $sql = "SELECT * FROM users WHERE token_verification = :token AND actif = TRUE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['token' => $token]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Token de vérification invalide.'];
            }
            
            if ($user['email_verifie']) {
                return ['success' => false, 'message' => 'Email déjà vérifié.'];
            }
            
            // Vérifier l'expiration (24 heures)
            $date_inscription = new DateTime($user['date_inscription']);
            $date_actuelle = new DateTime();
            $difference = $date_actuelle->getTimestamp() - $date_inscription->getTimestamp();
            
            if ($difference > 86400) { // 24 heures
                $this->supprimerUtilisateur($user['id']);
                return ['success' => false, 'message' => 'Token expiré. Veuillez vous réinscrire.'];
            }
            
            // Activer le compte
            $sql_verify = "UPDATE users SET email_verifie = TRUE, token_verification = NULL WHERE id = :id";
            $stmt_verify = $this->connexion->prepare($sql_verify);
            $result = $stmt_verify->execute(['id' => $user['id']]);
            
            if ($result) {
                return [
                    'success' => true,
                    'user' => $user,
                    'message' => 'Email vérifié avec succès.'
                ];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la vérification.'];
            
        } catch (PDOException $e) {
            error_log("Erreur vérification email : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors de la vérification.'];
        }
    }
    
    /**
     * Mettre à jour le profil d'un utilisateur
     */
    public function mettreAJourProfil($user_id, $donnees) {
        try {
            $telephone = !empty($donnees['telephone']) ? preg_replace('/[^0-9]/', '', $donnees['telephone']) : null;
            
            $sql = "UPDATE users SET civilite = :civilite, prenom = :prenom, nom = :nom, 
                    telephone = :telephone, adresse = :adresse, cp = :cp, ville = :ville, pays = :pays 
                    WHERE id = :id";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute([
                'civilite' => $donnees['civilite'],
                'prenom' => $donnees['prenom'],
                'nom' => $donnees['nom'],
                'telephone' => $telephone,
                'adresse' => $donnees['adresse'] ?? null,
                'cp' => $donnees['code_postal'] ?? null,
                'ville' => $donnees['ville'] ?? null,
                'pays' => $donnees['pays'] ?? 'France',
                'id' => $user_id
            ]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Profil mis à jour avec succès.'];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la mise à jour du profil.'];
            
        } catch (PDOException $e) {
            error_log("Erreur mise à jour profil : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors de la mise à jour.'];
        }
    }
    
    /**
     * Changer le mot de passe d'un utilisateur
     */
    public function changerMotDePasse($user_id, $ancien_mdp, $nouveau_mdp) {
        try {
            // Vérifier l'ancien mot de passe
            $user = $this->getUserById($user_id);
            if (!$user || !password_verify($ancien_mdp, $user['mdp'])) {
                return ['success' => false, 'message' => 'Ancien mot de passe incorrect.'];
            }
            
            // Mettre à jour le mot de passe
            $mdp_hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET mdp = :mdp WHERE id = :id";
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute(['mdp' => $mdp_hash, 'id' => $user_id]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Mot de passe modifié avec succès.'];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la modification du mot de passe.'];
            
        } catch (PDOException $e) {
            error_log("Erreur changement mot de passe : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors du changement.'];
        }
    }
    
    /**
     * Désactiver un compte utilisateur
     */
    public function desactiverCompte($user_id) {
        try {
            $sql = "UPDATE users SET actif = FALSE, mail = CONCAT(mail, '_deleted_', UNIX_TIMESTAMP()) WHERE id = :id";
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute(['id' => $user_id]);
            
            if ($result) {
                // Supprimer les sessions de l'utilisateur
                $this->supprimerSessionsUtilisateur($user_id);
                return ['success' => true, 'message' => 'Compte désactivé avec succès.'];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la désactivation.'];
            
        } catch (PDOException $e) {
            error_log("Erreur désactivation compte : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors de la désactivation.'];
        }
    }
    
    /**
     * Générer un token de reset de mot de passe
     */
    public function genererTokenReset($email) {
        try {
            $sql = "SELECT * FROM users WHERE mail = :email AND actif = TRUE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                // Ne pas révéler si l'email existe (sécurité)
                return ['success' => true, 'message' => 'Si l\'email existe, un lien a été envoyé.'];
            }
            
            // Vérifier les tentatives récentes (5 minutes)
            $sql_recent = "SELECT COUNT(*) FROM users WHERE mail = :email AND token_reset_expiration > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
            $stmt_recent = $this->connexion->prepare($sql_recent);
            $stmt_recent->execute(['email' => $email]);
            
            if ($stmt_recent->fetchColumn() > 0) {
                return ['success' => false, 'message' => 'Une demande récente a déjà été effectuée.'];
            }
            
            // Générer le token
            $reset_token = bin2hex(random_bytes(32));
            
            $sql_update = "UPDATE users SET token_reset_mdp = :token, token_reset_expiration = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE mail = :email";
            $stmt_update = $this->connexion->prepare($sql_update);
            $result = $stmt_update->execute(['token' => $reset_token, 'email' => $email]);
            
            if ($result) {
                return [
                    'success' => true,
                    'token' => $reset_token,
                    'user' => $user,
                    'message' => 'Token généré avec succès.'
                ];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la génération du token.'];
            
        } catch (PDOException $e) {
            error_log("Erreur génération token reset : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique.'];
        }
    }
    
    /**
     * Réinitialiser le mot de passe avec un token
     */
    public function resetMotDePasse($token, $nouveau_mdp) {
        try {
            $sql = "SELECT * FROM users WHERE token_reset_mdp = :token AND token_reset_expiration > NOW() AND actif = TRUE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['token' => $token]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Token invalide ou expiré.'];
            }
            
            // Mettre à jour le mot de passe
            $mdp_hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            $sql_update = "UPDATE users SET mdp = :mdp, token_reset_mdp = NULL, token_reset_expiration = NULL WHERE id = :id";
            $stmt_update = $this->connexion->prepare($sql_update);
            $result = $stmt_update->execute(['mdp' => $mdp_hash, 'id' => $user['id']]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Mot de passe réinitialisé avec succès.'];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la réinitialisation.'];
            
        } catch (PDOException $e) {
            error_log("Erreur reset mot de passe : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique lors de la réinitialisation.'];
        }
    }
    
    /**
     * Créer une session sécurisée
     */
    public function creerSession($user_id, $ip_adresse, $user_agent) {
        try {
            $session_token = bin2hex(random_bytes(32));
            
            $sql = "INSERT INTO user_sessions (user_id, session_token, ip_adresse, user_agent, date_expiration) 
                    VALUES (:user_id, :token, :ip, :user_agent, DATE_ADD(NOW(), INTERVAL 24 HOUR))";
            
            $stmt = $this->connexion->prepare($sql);
            $result = $stmt->execute([
                'user_id' => $user_id,
                'token' => $session_token,
                'ip' => $ip_adresse,
                'user_agent' => $user_agent
            ]);
            
            if ($result) {
                return ['success' => true, 'token' => $session_token];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la création de la session.'];
            
        } catch (PDOException $e) {
            error_log("Erreur création session : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur technique.'];
        }
    }
    
    /**
     * Valider une session
     */
    public function validerSession($user_id, $session_token) {
        try {
            $sql = "SELECT * FROM user_sessions WHERE user_id = :user_id AND session_token = :token AND actif = TRUE AND date_expiration > NOW()";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['user_id' => $user_id, 'token' => $session_token]);
            
            return $stmt->fetch() !== false;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Supprimer les sessions d'un utilisateur
     */
    public function supprimerSessionsUtilisateur($user_id) {
        try {
            $sql = "DELETE FROM user_sessions WHERE user_id = :user_id";
            $stmt = $this->connexion->prepare($sql);
            return $stmt->execute(['user_id' => $user_id]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Enregistrer une tentative de connexion
     */
    public function enregistrerTentativeConnexion($ip_adresse, $email, $succes = false) {
        try {
            $sql = "INSERT INTO login_attempts (ip_adresse, email, tentative_reussie) VALUES (:ip, :email, :succes)";
            $stmt = $this->connexion->prepare($sql);
            return $stmt->execute(['ip' => $ip_adresse, 'email' => $email, 'succes' => $succes]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Vérifier le blocage IP
     */
    public function verifierBlocageIP($ip_adresse) {
        try {
            $sql = "SELECT COUNT(*) as tentatives FROM login_attempts 
                    WHERE ip_adresse = :ip AND date_tentative > DATE_SUB(NOW(), INTERVAL 1 HOUR) 
                    AND tentative_reussie = FALSE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['ip' => $ip_adresse]);
            $result = $stmt->fetch();
            
            return $result['tentatives'] >= 5; // Bloqué après 5 tentatives
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Obtenir un utilisateur par son ID
     */
    public function getUserById($user_id) {
        try {
            $sql = "SELECT * FROM users WHERE id = :id AND actif = TRUE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['id' => $user_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Obtenir un utilisateur par son email
     */
    public function getUserByEmail($email) {
        try {
            $sql = "SELECT * FROM users WHERE mail = :email AND actif = TRUE";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Vérifier si un email existe
     */
    public function emailExiste($email) {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE mail = :email";
            $stmt = $this->connexion->prepare($sql);
            $stmt->execute(['email' => $email]);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Obtenir les statistiques des utilisateurs
     */
    public function getStatistiques() {
        try {
            $sql = "SELECT 
                        COUNT(*) as total_users,
                        SUM(CASE WHEN actif = TRUE THEN 1 ELSE 0 END) as users_actifs,
                        SUM(CASE WHEN email_verifie = TRUE THEN 1 ELSE 0 END) as emails_verifies,
                        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                        SUM(CASE WHEN DATE(date_inscription) = CURDATE() THEN 1 ELSE 0 END) as inscriptions_aujourd_hui
                    FROM users";
            $stmt = $this->connexion->query($sql);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return [
                'total_users' => 0,
                'users_actifs' => 0,
                'emails_verifies' => 0,
                'admins' => 0,
                'inscriptions_aujourd_hui' => 0
            ];
        }
    }
    
    /**
     * Lister tous les utilisateurs (pour admin)
     */
    public function listerUtilisateurs($limite = 50, $offset = 0) {
        try {
            $sql = "SELECT id, civilite, prenom, nom, mail, telephone, ville, pays, role, actif, email_verifie, date_inscription, derniere_connexion 
                    FROM users 
                    ORDER BY date_inscription DESC 
                    LIMIT :limite OFFSET :offset";
            $stmt = $this->connexion->prepare($sql);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Supprimer définitivement un utilisateur (admin seulement)
     */
    private function supprimerUtilisateur($user_id) {
        try {
            $sql = "DELETE FROM users WHERE id = :id";
            $stmt = $this->connexion->prepare($sql);
            return $stmt->execute(['id' => $user_id]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Mettre à jour la dernière connexion
     */
    private function mettreAJourDerniereConnexion($user_id) {
        try {
            $sql = "UPDATE users SET derniere_connexion = NOW() WHERE id = :id";
            $stmt = $this->connexion->prepare($sql);
            return $stmt->execute(['id' => $user_id]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Nettoyer les sessions expirées
     */
    public function nettoyerSessionsExpirees() {
        try {
            $sql = "DELETE FROM user_sessions WHERE date_expiration < NOW() OR actif = FALSE";
            $stmt = $this->connexion->prepare($sql);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Nettoyer les tentatives de connexion anciennes
     */
    public function nettoyerTentativesAncienne() {
        try {
            $sql = "DELETE FROM login_attempts WHERE date_tentative < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            $stmt = $this->connexion->prepare($sql);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
}

// Fonctions utilitaires pour la validation
class UserValidator {
    
    public static function validerEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function validerMotDePasse($mdp) {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $mdp);
    }
    
    public static function validerTelephone($tel) {
        $tel = preg_replace('/[^0-9]/', '', $tel);
        return preg_match('/^(0[1-9])([0-9]{8})$/', $tel);
    }
    
    public static function validerCodePostal($cp) {
        return preg_match('/^[0-9]{5}$/', $cp);
    }
    
    public static function validerNom($nom) {
        return !empty($nom) && strlen(trim($nom)) >= 2 && strlen(trim($nom)) <= 100;
    }
    
    public static function validerCivilite($civilite) {
        return in_array($civilite, ['M.', 'Mme', 'Mlle']);
    }
}

// Exemple d'utilisation :
/*
require_once 'connexionbdd.php';

// Instanciation du gestionnaire
$userManager = new UserManager($connexion);

// Créer un utilisateur
$donnees = [
    'civilite' => 'M.',
    'prenom' => 'Jean',
    'nom' => 'Dupont',
    'email' => 'jean.dupont@email.com',
    'mot_de_passe' => 'MotDePasse123!',
    'telephone' => '0123456789'
];

$result = $userManager->creerUtilisateur($donnees);
if ($result['success']) {
    echo "Utilisateur créé avec succès";
} else {
    echo "Erreur : " . $result['message'];
}

// Authentifier un utilisateur
$auth = $userManager->authentifier('jean.dupont@email.com', 'MotDePasse123!');
if ($auth['success']) {
    echo "Utilisateur connecté";
    $user = $auth['user'];
} else {
    echo "Erreur : " . $auth['message'];
}
*/
?>