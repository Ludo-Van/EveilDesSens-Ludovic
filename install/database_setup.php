<?php
/**
 * Script d'installation de la base de données - VERSION CORRIGÉE
 * À exécuter UNE SEULE FOIS lors de l'installation
 * À SUPPRIMER après installation en production
 */

// Configuration directe pour éviter les dépendances circulaires
class DatabaseInstaller {
    private $pdo;
    private $config;
    
    public function __construct() {
        // Configuration directe
        $this->config = [
            'host' => 'localhost',
            'username' => 'root',
            'password' => '',
            'dbname' => 'eveildessens_ludovic',
            'charset' => 'utf8mb4'
        ];
        
        // Connexion au serveur MySQL (sans base spécifique)
        try {
            $dsn = "mysql:host=" . $this->config['host'] . ";charset=" . $this->config['charset'];
            $this->pdo = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . $this->config['charset']
                ]
            );
            echo "<p style='color: green;'>✅ Connexion au serveur MySQL réussie</p>";
        } catch (PDOException $e) {
            throw new Exception("Impossible de se connecter au serveur MySQL: " . $e->getMessage());
        }
    }
    
    public function install() {
        echo "<h2>Installation de la base de données</h2>";
        
        try {
            $this->createDatabase();
            echo "<p style='color: green;'>✅ Base de données créée</p>";
            
            $this->selectDatabase();
            echo "<p style='color: green;'>✅ Base de données sélectionnée</p>";
            
            $this->createTables();
            echo "<p style='color: green;'>✅ Tables créées</p>";
            
            $this->insertDefaultData();
            echo "<p style='color: green;'>✅ Données par défaut insérées</p>";
            
            echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border-radius: 5px;'>";
            echo "<h3>Installation terminée avec succès !</h3>";
            echo "<p><strong>Compte administrateur créé :</strong></p>";
            echo "<p>Email: admin@eveil-des-sens.fr<br>Mot de passe: AdminEveil2024!</p>";
            echo "<p style='color: red;'><strong>IMPORTANT : Changez ce mot de passe immédiatement !</strong></p>";
            echo "<p style='color: orange;'><strong>Supprimez ce fichier après installation !</strong></p>";
            echo "</div>";
            
            return true;
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Erreur: " . $e->getMessage() . "</p>";
            return false;
        }
    }
    
    private function createDatabase() {
        try {
            $sql = "CREATE DATABASE IF NOT EXISTS `" . $this->config['dbname'] . "` 
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            $this->pdo->exec($sql);
        } catch (PDOException $e) {
            // Fallback avec utf8 si utf8mb4 ne fonctionne pas
            $sql = "CREATE DATABASE IF NOT EXISTS `" . $this->config['dbname'] . "` 
                    CHARACTER SET utf8 COLLATE utf8_unicode_ci";
            $this->pdo->exec($sql);
            $this->config['charset'] = 'utf8';
        }
    }
    
    private function selectDatabase() {
        $this->pdo->exec("USE `" . $this->config['dbname'] . "`");
    }
    
    private function createTables() {
        $tables = $this->getTableDefinitions();
        
        foreach ($tables as $tableName => $sql) {
            echo "<p>Création de la table <strong>$tableName</strong>...</p>";
            try {
                $this->pdo->exec($sql);
            } catch (PDOException $e) {
                echo "<p style='color: orange;'>⚠️ Erreur table $tableName: " . $e->getMessage() . "</p>";
                // Continuer avec les autres tables
            }
        }
    }
    
    private function getTableDefinitions() {
        $charset = $this->config['charset'];
        $collation = ($charset === 'utf8mb4') ? 'utf8mb4_unicode_ci' : 'utf8_unicode_ci';
        
        return [
            'users' => "CREATE TABLE IF NOT EXISTS users(
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                civilite ENUM('M.', 'Mme', 'Mlle') NOT NULL,
                prenom VARCHAR(100) NOT NULL,
                nom VARCHAR(100) NOT NULL, 
                mail VARCHAR(150) NOT NULL,
                mdp VARCHAR(255) NOT NULL,
                telephone VARCHAR(20) NULL,
                adresse VARCHAR(255) NULL,
                cp VARCHAR(10) NULL,
                ville VARCHAR(100) NULL,
                pays VARCHAR(100) DEFAULT 'France',
                role ENUM('user', 'admin') DEFAULT 'user',
                token_verification VARCHAR(255) NULL,
                email_verifie BOOLEAN DEFAULT FALSE,
                token_reset_mdp VARCHAR(255) NULL,
                token_reset_expiration DATETIME NULL,
                date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                derniere_connexion TIMESTAMP NULL,
                actif BOOLEAN DEFAULT TRUE,
                UNIQUE KEY unique_email (mail),
                INDEX idx_email (mail),
                INDEX idx_tokens (token_verification(50)),
                INDEX idx_actif (actif)
            ) ENGINE=InnoDB CHARACTER SET $charset COLLATE $collation",
            
            'reservations' => "CREATE TABLE IF NOT EXISTS reservations(
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(100) NOT NULL,
                prenom VARCHAR(100) NULL,
                email VARCHAR(150) NOT NULL,
                telephone VARCHAR(20) NOT NULL,
                date_reservation DATE NOT NULL,
                heure_reservation TIME NOT NULL,
                nombre_personnes INT(2) NOT NULL,
                occasion VARCHAR(100) NULL,
                menu_preference VARCHAR(100) NULL,
                remarques TEXT NULL,
                statut ENUM('en_attente', 'confirmee', 'annulee', 'terminee') DEFAULT 'en_attente',
                user_id INT(11) NULL,
                token_annulation VARCHAR(255) NULL,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                date_confirmation TIMESTAMP NULL,
                INDEX idx_date_heure (date_reservation, heure_reservation),
                INDEX idx_statut (statut),
                INDEX idx_email (email),
                INDEX idx_user_id (user_id),
                INDEX idx_token (token_annulation(50))
            ) ENGINE=InnoDB CHARACTER SET $charset COLLATE $collation",
            
            'login_attempts' => "CREATE TABLE IF NOT EXISTS login_attempts(
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                ip_adresse VARCHAR(45) NOT NULL,
                email VARCHAR(150) NULL,
                tentative_reussie BOOLEAN DEFAULT FALSE,
                date_tentative TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_date (ip_adresse, date_tentative),
                INDEX idx_email (email),
                INDEX idx_reussie (tentative_reussie)
            ) ENGINE=InnoDB CHARACTER SET $charset COLLATE $collation",
            
            'user_sessions' => "CREATE TABLE IF NOT EXISTS user_sessions(
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                user_id INT(11) NOT NULL,
                session_token VARCHAR(255) NOT NULL,
                ip_adresse VARCHAR(45) NULL,
                user_agent TEXT NULL,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                date_expiration TIMESTAMP NOT NULL,
                actif BOOLEAN DEFAULT TRUE,
                INDEX idx_user_id (user_id),
                INDEX idx_session_token (session_token(50)),
                INDEX idx_actif (actif),
                INDEX idx_expiration (date_expiration)
            ) ENGINE=InnoDB CHARACTER SET $charset COLLATE $collation",
            
            'messages' => "CREATE TABLE IF NOT EXISTS messages(
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(100) NOT NULL,
                prenom VARCHAR(100) NULL,
                email VARCHAR(150) NOT NULL,
                telephone VARCHAR(20) NULL,
                sujet VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                newsletter TINYINT(1) DEFAULT 0,
                statut ENUM('nouveau', 'lu', 'traite', 'archive') DEFAULT 'nouveau',
                ip_adresse VARCHAR(45) NULL,
                user_agent TEXT NULL,
                date_message TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                date_lecture TIMESTAMP NULL,
                INDEX idx_statut (statut),
                INDEX idx_date (date_message),
                INDEX idx_email (email)
            ) ENGINE=InnoDB CHARACTER SET $charset COLLATE $collation"
        ];
    }
    
    private function insertDefaultData() {
        // Vérifier si admin existe
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $stmt->execute();
        
        if ($stmt->fetchColumn() == 0) {
            $adminPassword = password_hash('AdminEveil2024!', PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (civilite, prenom, nom, mail, mdp, role, email_verifie, actif) 
                   VALUES ('M.', 'Admin', 'Restaurant', 'admin@eveil-des-sens.fr', :password, 'admin', TRUE, TRUE)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['password' => $adminPassword]);
            echo "<p style='color: blue;'>👤 Utilisateur admin créé</p>";
        }
        
        // Créer un utilisateur de démonstration
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE mail = 'demo@eveil-des-sens.fr'");
        $stmt->execute();
        
        if ($stmt->fetchColumn() == 0) {
            $demoPassword = password_hash('DemoUser2024!', PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (civilite, prenom, nom, mail, mdp, role, email_verifie, actif) 
                   VALUES ('M.', 'Utilisateur', 'Demo', 'demo@eveil-des-sens.fr', :password, 'user', TRUE, TRUE)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['password' => $demoPassword]);
            echo "<p style='color: blue;'>👤 Utilisateur démo créé</p>";
        }
    }
}

// Exécution si accédé directement
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Installation BDD - L'Éveil des Sens</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                max-width: 800px; 
                margin: 50px auto; 
                padding: 20px; 
                background-color: #f8f9fa;
            }
            .container {
                background: white;
                padding: 30px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .warning { 
                background: #fff3cd; 
                border: 1px solid #ffeaa7; 
                padding: 15px; 
                margin: 20px 0; 
                border-radius: 5px; 
            }
            .btn {
                background: #28a745; 
                color: white; 
                padding: 12px 25px; 
                text-decoration: none; 
                border-radius: 5px;
                display: inline-block;
                font-weight: bold;
            }
            .btn:hover {
                background: #218838;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Installation Base de Données</h1>
            
            <div class="warning">
                <strong>⚠️ Attention :</strong> Ce script va créer/modifier la base de données.
                Assurez-vous d'avoir sauvegardé vos données existantes.
            </div>
            
            <?php
            if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
                try {
                    $installer = new DatabaseInstaller();
                    $installer->install();
                } catch (Exception $e) {
                    echo "<p style='color: red;'>❌ Erreur fatale: " . $e->getMessage() . "</p>";
                    echo "<p>Vérifiez vos paramètres de connexion MySQL.</p>";
                }
            } else {
                echo '<p><a href="?confirm=yes" class="btn">▶️ Lancer l\'installation</a></p>';
                echo '<div style="margin-top: 20px;">';
                echo '<h3>Prérequis :</h3>';
                echo '<ul>';
                echo '<li>Serveur MySQL/MariaDB démarré</li>';
                echo '<li>PHP 7.4 ou supérieur</li>';
                echo '<li>Extension PDO MySQL activée</li>';
                echo '</ul>';
                echo '</div>';
            }
            ?>
            
            <hr>
            <p><em>Une fois l'installation terminée, supprimez ce fichier pour des raisons de sécurité.</em></p>
        </div>
    </body>
    </html>
    <?php
}
?>