<?php
$pageTitle = "Administration - L'Éveil des Sens";
session_start();
require_once 'connexionbdd.php';
require_once 'user.php';

// Initialisation du gestionnaire d'utilisateurs
$userManager = new UserManager($connexion);

/*
=====================================
VERIFICATION DE LA CONNEXION ADMIN
=====================================
*/
if(!isset($_SESSION["user_id"]) || !isset($_SESSION["connecte"]) || $_SESSION["role"] !== 'admin'){
    header("Location: ./connexion.php");
    exit;
}

// Vérification de la session
if(!$userManager->validerSession($_SESSION["user_id"], $_SESSION["session_token"])) {
    session_destroy();
    header("Location: ./connexion.php");
    exit;
}

/*
===============================
GENERATION TOKEN CSRF
===============================
*/
if(!isset($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$section_active = $_GET['section'] ?? 'dashboard';
$erreurs = [];
$succes = [];

/*
==========================================
TRAITEMENT DES FORMULAIRES
==========================================
*/
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Vérification token CSRF
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $erreurs[] = "Erreur de sécurité. Veuillez réessayer.";
    } else {
        
        /*
        ---------------------
        Gestion des utilisateurs
        ---------------------
        */
        if(isset($_POST['action_user'])) {
            $action = $_POST['action_user'];
            
            if($action === 'desactiver' && isset($_POST['user_id'])) {
                $user_id = (int)$_POST['user_id'];
                if($user_id !== $_SESSION["user_id"]) {
                    try {
                        $sql_desactiver = "UPDATE users SET actif = FALSE WHERE id = :id";
                        $stmt_desactiver = $connexion->prepare($sql_desactiver);
                        $stmt_desactiver->execute(['id' => $user_id]);
                        $succes[] = "Utilisateur désactivé avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de la désactivation.";
                    }
                }
            }
            
            if($action === 'activer' && isset($_POST['user_id'])) {
                $user_id = (int)$_POST['user_id'];
                try {
                    $sql_activer = "UPDATE users SET actif = TRUE WHERE id = :id";
                    $stmt_activer = $connexion->prepare($sql_activer);
                    $stmt_activer->execute(['id' => $user_id]);
                    $succes[] = "Utilisateur activé avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de l'activation.";
                }
            }
            
            if($action === 'changer_role' && isset($_POST['user_id']) && isset($_POST['nouveau_role'])) {
                $user_id = (int)$_POST['user_id'];
                $nouveau_role = $_POST['nouveau_role'];
                if(in_array($nouveau_role, ['user', 'admin']) && $user_id !== $_SESSION["user_id"]) {
                    try {
                        $sql_role = "UPDATE users SET role = :role WHERE id = :id";
                        $stmt_role = $connexion->prepare($sql_role);
                        $stmt_role->execute(['role' => $nouveau_role, 'id' => $user_id]);
                        $succes[] = "Rôle modifié avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de la modification du rôle.";
                    }
                }
            }
            
            if($action === 'supprimer' && isset($_POST['user_id'])) {
                $user_id = (int)$_POST['user_id'];
                if($user_id !== $_SESSION["user_id"]) {
                    try {
                        $sql_supprimer = "DELETE FROM users WHERE id = :id";
                        $stmt_supprimer = $connexion->prepare($sql_supprimer);
                        $stmt_supprimer->execute(['id' => $user_id]);
                        $succes[] = "Utilisateur supprimé définitivement.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de la suppression.";
                    }
                }
            }
        }
        
        /*
        ---------------------
        Gestion des menus
        ---------------------
        */
        if(isset($_POST['action_menu'])) {
            $action = $_POST['action_menu'];
            
            if($action === 'ajouter') {
                if(!empty($_POST['intitule']) && !empty($_POST['prix'])) {
                    try {
                        $sql_menu = "INSERT INTO menus (intitule, description, prix, position_affichage) VALUES (:intitule, :description, :prix, :position)";
                        $stmt_menu = $connexion->prepare($sql_menu);
                        $stmt_menu->execute([
                            'intitule' => $_POST['intitule'],
                            'description' => $_POST['description'] ?? '',
                            'prix' => (float)$_POST['prix'],
                            'position' => (int)($_POST['position'] ?? 0)
                        ]);
                        $succes[] = "Menu ajouté avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de l'ajout du menu.";
                    }
                } else {
                    $erreurs[] = "Veuillez remplir tous les champs obligatoires.";
                }
            }
            
            if($action === 'modifier' && isset($_POST['menu_id'])) {
                $menu_id = (int)$_POST['menu_id'];
                if(!empty($_POST['intitule']) && !empty($_POST['prix'])) {
                    try {
                        $sql_modifier = "UPDATE menus SET intitule = :intitule, description = :description, prix = :prix, position_affichage = :position, disponible = :disponible WHERE id = :id";
                        $stmt_modifier = $connexion->prepare($sql_modifier);
                        $stmt_modifier->execute([
                            'intitule' => $_POST['intitule'],
                            'description' => $_POST['description'] ?? '',
                            'prix' => (float)$_POST['prix'],
                            'position' => (int)($_POST['position'] ?? 0),
                            'disponible' => isset($_POST['disponible']) ? 1 : 0,
                            'id' => $menu_id
                        ]);
                        $succes[] = "Menu modifié avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de la modification du menu.";
                    }
                }
            }
            
            if($action === 'supprimer' && isset($_POST['menu_id'])) {
                $menu_id = (int)$_POST['menu_id'];
                try {
                    $sql_supprimer = "DELETE FROM menus WHERE id = :id";
                    $stmt_supprimer = $connexion->prepare($sql_supprimer);
                    $stmt_supprimer->execute(['id' => $menu_id]);
                    $succes[] = "Menu supprimé avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la suppression du menu.";
                }
            }
        }
        
        /*
        ---------------------
        Gestion des plats à la carte
        ---------------------
        */
        if(isset($_POST['action_carte'])) {
            $action = $_POST['action_carte'];
            
            if($action === 'ajouter') {
                if(!empty($_POST['intitule']) && !empty($_POST['prix']) && !empty($_POST['categorie'])) {
                    try {
                        $sql_carte = "INSERT INTO cartes (intitule, description, prix, categorie, allergenes, position_affichage) VALUES (:intitule, :description, :prix, :categorie, :allergenes, :position)";
                        $stmt_carte = $connexion->prepare($sql_carte);
                        $stmt_carte->execute([
                            'intitule' => $_POST['intitule'],
                            'description' => $_POST['description'] ?? '',
                            'prix' => (float)$_POST['prix'],
                            'categorie' => $_POST['categorie'],
                            'allergenes' => $_POST['allergenes'] ?? '',
                            'position' => (int)($_POST['position'] ?? 0)
                        ]);
                        $succes[] = "Plat ajouté avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de l'ajout du plat.";
                    }
                } else {
                    $erreurs[] = "Veuillez remplir tous les champs obligatoires.";
                }
            }
            
            if($action === 'modifier' && isset($_POST['carte_id'])) {
                $carte_id = (int)$_POST['carte_id'];
                try {
                    $sql_modifier = "UPDATE cartes SET intitule = :intitule, description = :description, prix = :prix, categorie = :categorie, allergenes = :allergenes, position_affichage = :position, disponible = :disponible WHERE id = :id";
                    $stmt_modifier = $connexion->prepare($sql_modifier);
                    $stmt_modifier->execute([
                        'intitule' => $_POST['intitule'],
                        'description' => $_POST['description'] ?? '',
                        'prix' => (float)$_POST['prix'],
                        'categorie' => $_POST['categorie'],
                        'allergenes' => $_POST['allergenes'] ?? '',
                        'position' => (int)($_POST['position'] ?? 0),
                        'disponible' => isset($_POST['disponible']) ? 1 : 0,
                        'id' => $carte_id
                    ]);
                    $succes[] = "Plat modifié avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la modification du plat.";
                }
            }
            
            if($action === 'supprimer' && isset($_POST['carte_id'])) {
                $carte_id = (int)$_POST['carte_id'];
                try {
                    $sql_supprimer = "DELETE FROM cartes WHERE id = :id";
                    $stmt_supprimer = $connexion->prepare($sql_supprimer);
                    $stmt_supprimer->execute(['id' => $carte_id]);
                    $succes[] = "Plat supprimé avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la suppression du plat.";
                }
            }
        }
        
        /*
        ---------------------
        Gestion des desserts
        ---------------------
        */
        if(isset($_POST['action_dessert'])) {
            $action = $_POST['action_dessert'];
            
            if($action === 'ajouter') {
                if(!empty($_POST['intitule']) && !empty($_POST['prix'])) {
                    try {
                        $sql_dessert = "INSERT INTO desserts (intitule, description, prix, type_dessert, allergenes, temps_preparation, position_affichage) VALUES (:intitule, :description, :prix, :type, :allergenes, :temps, :position)";
                        $stmt_dessert = $connexion->prepare($sql_dessert);
                        $stmt_dessert->execute([
                            'intitule' => $_POST['intitule'],
                            'description' => $_POST['description'] ?? '',
                            'prix' => (float)$_POST['prix'],
                            'type' => $_POST['type_dessert'] ?? 'froid',
                            'allergenes' => $_POST['allergenes'] ?? '',
                            'temps' => !empty($_POST['temps_preparation']) ? (int)$_POST['temps_preparation'] : null,
                            'position' => (int)($_POST['position'] ?? 0)
                        ]);
                        $succes[] = "Dessert ajouté avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de l'ajout du dessert.";
                    }
                }
            }
            
            if($action === 'modifier' && isset($_POST['dessert_id'])) {
                $dessert_id = (int)$_POST['dessert_id'];
                try {
                    $sql_modifier = "UPDATE desserts SET intitule = :intitule, description = :description, prix = :prix, type_dessert = :type, allergenes = :allergenes, temps_preparation = :temps, position_affichage = :position, disponible = :disponible WHERE id = :id";
                    $stmt_modifier = $connexion->prepare($sql_modifier);
                    $stmt_modifier->execute([
                        'intitule' => $_POST['intitule'],
                        'description' => $_POST['description'] ?? '',
                        'prix' => (float)$_POST['prix'],
                        'type' => $_POST['type_dessert'] ?? 'froid',
                        'allergenes' => $_POST['allergenes'] ?? '',
                        'temps' => !empty($_POST['temps_preparation']) ? (int)$_POST['temps_preparation'] : null,
                        'position' => (int)($_POST['position'] ?? 0),
                        'disponible' => isset($_POST['disponible']) ? 1 : 0,
                        'id' => $dessert_id
                    ]);
                    $succes[] = "Dessert modifié avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la modification du dessert.";
                }
            }
            
            if($action === 'supprimer' && isset($_POST['dessert_id'])) {
                $dessert_id = (int)$_POST['dessert_id'];
                try {
                    $sql_supprimer = "DELETE FROM desserts WHERE id = :id";
                    $stmt_supprimer = $connexion->prepare($sql_supprimer);
                    $stmt_supprimer->execute(['id' => $dessert_id]);
                    $succes[] = "Dessert supprimé avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la suppression du dessert.";
                }
            }
        }
        
        /*
        ---------------------
        Gestion des boissons
        ---------------------
        */
        if(isset($_POST['action_boisson'])) {
            $action = $_POST['action_boisson'];
            
            if($action === 'ajouter') {
                if(!empty($_POST['intitule']) && !empty($_POST['prix']) && !empty($_POST['type_boisson'])) {
                    try {
                        $sql_boisson = "INSERT INTO boissons (intitule, description, prix, type_boisson, volume, degre_alcool, origine, position_affichage) VALUES (:intitule, :description, :prix, :type, :volume, :degre, :origine, :position)";
                        $stmt_boisson = $connexion->prepare($sql_boisson);
                        $stmt_boisson->execute([
                            'intitule' => $_POST['intitule'],
                            'description' => $_POST['description'] ?? '',
                            'prix' => (float)$_POST['prix'],
                            'type' => $_POST['type_boisson'],
                            'volume' => $_POST['volume'] ?? '',
                            'degre' => !empty($_POST['degre_alcool']) ? (float)$_POST['degre_alcool'] : null,
                            'origine' => $_POST['origine'] ?? '',
                            'position' => (int)($_POST['position'] ?? 0)
                        ]);
                        $succes[] = "Boisson ajoutée avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de l'ajout de la boisson.";
                    }
                }
            }
            
            if($action === 'modifier' && isset($_POST['boisson_id'])) {
                $boisson_id = (int)$_POST['boisson_id'];
                try {
                    $sql_modifier = "UPDATE boissons SET intitule = :intitule, description = :description, prix = :prix, type_boisson = :type, volume = :volume, degre_alcool = :degre, origine = :origine, position_affichage = :position, disponible = :disponible WHERE id = :id";
                    $stmt_modifier = $connexion->prepare($sql_modifier);
                    $stmt_modifier->execute([
                        'intitule' => $_POST['intitule'],
                        'description' => $_POST['description'] ?? '',
                        'prix' => (float)$_POST['prix'],
                        'type' => $_POST['type_boisson'],
                        'volume' => $_POST['volume'] ?? '',
                        'degre' => !empty($_POST['degre_alcool']) ? (float)$_POST['degre_alcool'] : null,
                        'origine' => $_POST['origine'] ?? '',
                        'position' => (int)($_POST['position'] ?? 0),
                        'disponible' => isset($_POST['disponible']) ? 1 : 0,
                        'id' => $boisson_id
                    ]);
                    $succes[] = "Boisson modifiée avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la modification de la boisson.";
                }
            }
            
            if($action === 'supprimer' && isset($_POST['boisson_id'])) {
                $boisson_id = (int)$_POST['boisson_id'];
                try {
                    $sql_supprimer = "DELETE FROM boissons WHERE id = :id";
                    $stmt_supprimer = $connexion->prepare($sql_supprimer);
                    $stmt_supprimer->execute(['id' => $boisson_id]);
                    $succes[] = "Boisson supprimée avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la suppression de la boisson.";
                }
            }
        }
        
        /*
        ---------------------
        Gestion des réservations
        ---------------------
        */
        if(isset($_POST['action_reservation'])) {
            $action = $_POST['action_reservation'];
            
            if($action === 'changer_statut' && isset($_POST['reservation_id']) && isset($_POST['nouveau_statut'])) {
                $reservation_id = (int)$_POST['reservation_id'];
                $nouveau_statut = $_POST['nouveau_statut'];
                if(in_array($nouveau_statut, ['en_attente', 'confirmee', 'annulee', 'terminee'])) {
                    try {
                        $sql_statut = "UPDATE reservations SET statut = :statut";
                        if($nouveau_statut === 'confirmee') {
                            $sql_statut .= ", date_confirmation = NOW()";
                        }
                        $sql_statut .= " WHERE id = :id";
                        $stmt_statut = $connexion->prepare($sql_statut);
                        $stmt_statut->execute(['statut' => $nouveau_statut, 'id' => $reservation_id]);
                        $succes[] = "Statut de réservation modifié avec succès.";
                    } catch(PDOException $e) {
                        $erreurs[] = "Erreur lors de la modification du statut.";
                    }
                }
            }
            
            if($action === 'supprimer' && isset($_POST['reservation_id'])) {
                $reservation_id = (int)$_POST['reservation_id'];
                try {
                    $sql_supprimer = "DELETE FROM reservations WHERE id = :id";
                    $stmt_supprimer = $connexion->prepare($sql_supprimer);
                    $stmt_supprimer->execute(['id' => $reservation_id]);
                    $succes[] = "Réservation supprimée avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la suppression de la réservation.";
                }
            }
        }
        
        /*
        ---------------------
        Gestion des messages
        ---------------------
        */
        if(isset($_POST['action_message'])) {
            $action = $_POST['action_message'];
            
            if($action === 'marquer_lu' && isset($_POST['message_id'])) {
                $message_id = (int)$_POST['message_id'];
                try {
                    $sql_lu = "UPDATE messages SET statut = 'lu', date_lecture = NOW() WHERE id = :id";
                    $stmt_lu = $connexion->prepare($sql_lu);
                    $stmt_lu->execute(['id' => $message_id]);
                    $succes[] = "Message marqué comme lu.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la mise à jour du message.";
                }
            }
            
            if($action === 'repondre' && isset($_POST['message_id']) && !empty($_POST['reponse'])) {
                $message_id = (int)$_POST['message_id'];
                try {
                    $sql_reponse = "UPDATE messages SET reponse = :reponse, statut = 'traite', date_reponse = NOW() WHERE id = :id";
                    $stmt_reponse = $connexion->prepare($sql_reponse);
                    $stmt_reponse->execute(['reponse' => $_POST['reponse'], 'id' => $message_id]);
                    $succes[] = "Réponse envoyée avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de l'envoi de la réponse.";
                }
            }
            
            if($action === 'supprimer' && isset($_POST['message_id'])) {
                $message_id = (int)$_POST['message_id'];
                try {
                    $sql_supprimer = "DELETE FROM messages WHERE id = :id";
                    $stmt_supprimer = $connexion->prepare($sql_supprimer);
                    $stmt_supprimer->execute(['id' => $message_id]);
                    $succes[] = "Message supprimé avec succès.";
                } catch(PDOException $e) {
                    $erreurs[] = "Erreur lors de la suppression du message.";
                }
            }
        }
    }
    
    // Régénération token CSRF
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/*
==========================================
RECUPERATION DES STATISTIQUES
==========================================
*/
try {
    // Statistiques utilisateurs
    $sql_stats_users = "SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN actif = TRUE THEN 1 ELSE 0 END) as users_actifs,
        SUM(CASE WHEN email_verifie = TRUE THEN 1 ELSE 0 END) as emails_verifies,
        SUM(CASE WHEN DATE(date_inscription) = CURDATE() THEN 1 ELSE 0 END) as inscriptions_aujourd_hui
        FROM users WHERE role = 'user'";
    $stmt_stats_users = $connexion->query($sql_stats_users);
    $stats_users = $stmt_stats_users->fetch();
    
    // Statistiques réservations
    $sql_stats_reservations = "SELECT 
        COUNT(*) as total_reservations,
        SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut = 'confirmee' THEN 1 ELSE 0 END) as confirmees,
        SUM(CASE WHEN DATE(date_reservation) = CURDATE() THEN 1 ELSE 0 END) as reservations_aujourd_hui
        FROM reservations";
    $stmt_stats_reservations = $connexion->query($sql_stats_reservations);
    $stats_reservations = $stmt_stats_reservations->fetch();
    
    // Messages non lus
    $sql_messages_non_lus = "SELECT COUNT(*) as messages_non_lus FROM messages WHERE statut = 'nouveau'";
    $stmt_messages_non_lus = $connexion->query($sql_messages_non_lus);
    $messages_non_lus = $stmt_messages_non_lus->fetchColumn();
    
    // Statistiques contenus
    $sql_stats_contenus = "SELECT 
        (SELECT COUNT(*) FROM menus WHERE disponible = TRUE) as menus_actifs,
        (SELECT COUNT(*) FROM cartes WHERE disponible = TRUE) as plats_actifs,
        (SELECT COUNT(*) FROM desserts WHERE disponible = TRUE) as desserts_actifs,
        (SELECT COUNT(*) FROM boissons WHERE disponible = TRUE) as boissons_actives";
    $stmt_stats_contenus = $connexion->query($sql_stats_contenus);
    $stats_contenus = $stmt_stats_contenus->fetch();
    
} catch(PDOException $e) {
    $stats_users = ['total_users' => 0, 'users_actifs' => 0, 'emails_verifies' => 0, 'inscriptions_aujourd_hui' => 0];
    $stats_reservations = ['total_reservations' => 0, 'en_attente' => 0, 'confirmees' => 0, 'reservations_aujourd_hui' => 0];
    $messages_non_lus = 0;
    $stats_contenus = ['menus_actifs' => 0, 'plats_actifs' => 0, 'desserts_actifs' => 0, 'boissons_actives' => 0];
}

/*
==========================================
RECUPERATION DES DONNEES SELON LA SECTION
==========================================
*/
$donnees_section = [];

switch($section_active) {
    case 'users':
        try {
            $sql_users = "SELECT * FROM users ORDER BY date_inscription DESC";
            $stmt_users = $connexion->query($sql_users);
            $donnees_section = $stmt_users->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
        
    case 'menus':
        try {
            $sql_menus = "SELECT * FROM menus ORDER BY position_affichage, id";
            $stmt_menus = $connexion->query($sql_menus);
            $donnees_section = $stmt_menus->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
        
    case 'cartes':
        try {
            $sql_cartes = "SELECT * FROM cartes ORDER BY categorie, position_affichage, id";
            $stmt_cartes = $connexion->query($sql_cartes);
            $donnees_section = $stmt_cartes->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
        
    case 'desserts':
        try {
            $sql_desserts = "SELECT * FROM desserts ORDER BY type_dessert, position_affichage, id";
            $stmt_desserts = $connexion->query($sql_desserts);
            $donnees_section = $stmt_desserts->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
        
    case 'boissons':
        try {
            $sql_boissons = "SELECT * FROM boissons ORDER BY type_boisson, position_affichage, id";
            $stmt_boissons = $connexion->query($sql_boissons);
            $donnees_section = $stmt_boissons->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
        
    case 'reservations':
        try {
            $sql_reservations = "SELECT r.*, u.prenom as user_prenom, u.nom as user_nom 
                                FROM reservations r 
                                LEFT JOIN users u ON r.user_id = u.id 
                                ORDER BY r.date_reservation DESC, r.heure_reservation DESC";
            $stmt_reservations = $connexion->query($sql_reservations);
            $donnees_section = $stmt_reservations->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
        
    case 'messages':
        try {
            $sql_messages = "SELECT * FROM messages ORDER BY date_envoi DESC";
            $stmt_messages = $connexion->query($sql_messages);
            $donnees_section = $stmt_messages->fetchAll();
        } catch(PDOException $e) {
            $donnees_section = [];
        }
        break;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./Assets/Css/style.css">
    <link rel="shortcut icon" href="./Assets/img/logo.png" type="image/x-icon">
    <title>Administration - L'Éveil des Sens</title>
    <style>
        :root {
            --primary-color: #2c5530;
            --accent-gold: #d4af37;
            --text-dark: #333;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 1rem auto;
            padding: 1rem;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-gold));
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .admin-nav {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow-x: auto;
        }
        
        .admin-nav ul {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .admin-nav a {
            display: block;
            padding: 12px 20px;
            background: #f5f5f5;
            color: var(--text-dark);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            white-space: nowrap;
        }
        
        .admin-nav a.active {
            background: var(--accent-gold);
            color: white;
        }
        
        .admin-nav a:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid var(--accent-gold);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-weight: 500;
        }
        
        .main-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            margin: 2px;
        }
        
        .btn-primary { background: var(--primary-color); color: white; }
        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-warning { background: var(--warning); color: #212529; }
        .btn-info { background: var(--info); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .table tr:hover {
            background: #f5f5f5;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-actif { background: #d4edda; color: #155724; }
        .status-inactif { background: #f8d7da; color: #721c24; }
        .status-en_attente { background: #fff3cd; color: #856404; }
        .status-confirmee { background: #d4edda; color: #155724; }
        .status-annulee { background: #f8d7da; color: #721c24; }
        .status-nouveau { background: #cce5ff; color: #004085; }
        .status-lu { background: #fff3cd; color: #856404; }
        .status-traite { background: #d4edda; color: #155724; }
        
        .deconnexion-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--danger);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            z-index: 100;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .admin-container {
                padding: 0.5rem;
            }
            
            .admin-nav ul {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .table {
                font-size: 12px;
            }
            
            .table th,
            .table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <a href="./deconnexion.php" class="deconnexion-btn">Se déconnecter</a>
        
        <div class="admin-header">
            <h1>Administration - L'Éveil des Sens</h1>
            <p>Bienvenue <?php echo htmlspecialchars($_SESSION["civilite"] . ' ' . $_SESSION["prenom"] . ' ' . $_SESSION["nom"]); ?></p>
            <p style="font-size: 0.9rem; opacity: 0.9;">Dernière connexion : <?php echo date('d/m/Y à H:i'); ?></p>
        </div>
        
        <!-- Messages d'erreur et succès -->
        <?php if(!empty($erreurs)): ?>
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach($erreurs as $erreur): ?>
                        <li><?php echo htmlspecialchars($erreur); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($succes)): ?>
            <?php foreach($succes as $message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Navigation admin -->
        <div class="admin-nav">
            <ul>
                <li><a href="?section=dashboard" class="<?php echo $section_active === 'dashboard' ? 'active' : ''; ?>">Tableau de bord</a></li>
                <li><a href="?section=users" class="<?php echo $section_active === 'users' ? 'active' : ''; ?>">Utilisateurs</a></li>
                <li><a href="?section=menus" class="<?php echo $section_active === 'menus' ? 'active' : ''; ?>">Menus</a></li>
                <li><a href="?section=cartes" class="<?php echo $section_active === 'cartes' ? 'active' : ''; ?>">Plats à la carte</a></li>
                <li><a href="?section=desserts" class="<?php echo $section_active === 'desserts' ? 'active' : ''; ?>">Desserts</a></li>
                <li><a href="?section=boissons" class="<?php echo $section_active === 'boissons' ? 'active' : ''; ?>">Boissons</a></li>
                <li><a href="?section=reservations" class="<?php echo $section_active === 'reservations' ? 'active' : ''; ?>">Réservations</a></li>
                <li><a href="?section=messages" class="<?php echo $section_active === 'messages' ? 'active' : ''; ?>">Messages <?php if($messages_non_lus > 0): ?><span style="background: #dc3545; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem;"><?php echo $messages_non_lus; ?></span><?php endif; ?></a></li>
                <li><a href="./index.php" target="_blank">Voir le site</a></li>
            </ul>
        </div>
        
        <!-- Contenu selon la section -->
        <?php if($section_active === 'dashboard'): ?>
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats_users['total_users']; ?></div>
                    <div class="stat-label">Utilisateurs total</div>
                    <small><?php echo $stats_users['users_actifs']; ?> actifs, <?php echo $stats_users['inscriptions_aujourd_hui']; ?> aujourd'hui</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats_reservations['total_reservations']; ?></div>
                    <div class="stat-label">Réservations total</div>
                    <small><?php echo $stats_reservations['en_attente']; ?> en attente, <?php echo $stats_reservations['reservations_aujourd_hui']; ?> aujourd'hui</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?php echo $messages_non_lus; ?></div>
                    <div class="stat-label">Messages non lus</div>
                    <small>Formulaire de contact</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats_contenus['menus_actifs'] + $stats_contenus['plats_actifs'] + $stats_contenus['desserts_actifs'] + $stats_contenus['boissons_actives']; ?></div>
                    <div class="stat-label">Éléments de carte</div>
                    <small><?php echo $stats_contenus['menus_actifs']; ?> menus, <?php echo $stats_contenus['plats_actifs']; ?> plats, <?php echo $stats_contenus['desserts_actifs']; ?> desserts, <?php echo $stats_contenus['boissons_actives']; ?> boissons</small>
                </div>
            </div>
            
            <div class="main-content">
                <h2>Tableau de bord</h2>
                <p>Bienvenue dans l'interface d'administration de L'Éveil des Sens.</p>
                
                <h3>Actions rapides</h3>
                <div style="margin: 2rem 0;">
                    <a href="?section=reservations" class="btn btn-primary">Voir les réservations en attente</a>
                    <a href="?section=messages" class="btn btn-info">Consulter les messages</a>
                    <a href="?section=users" class="btn btn-warning">Gérer les utilisateurs</a>
                    <a href="?section=menus" class="btn btn-success">Gérer les menus</a>
                </div>
                
                <h3>Activité récente</h3>
                <p>Réservations aujourd'hui : <strong><?php echo $stats_reservations['reservations_aujourd_hui']; ?></strong></p>
                <p>Nouvelles inscriptions : <strong><?php echo $stats_users['inscriptions_aujourd_hui']; ?></strong></p>
                <p>Messages non traités : <strong><?php echo $messages_non_lus; ?></strong></p>
            </div>
            
        <?php elseif($section_active === 'users'): ?>
            <div class="main-content">
                <div class="section-header">
                    <h2>Gestion des Utilisateurs</h2>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Inscription</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($donnees_section as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['civilite'] . ' ' . $user['prenom'] . ' ' . $user['nom']); ?></td>
                                <td><?php echo htmlspecialchars($user['mail']); ?></td>
                                <td><?php echo htmlspecialchars($user['telephone'] ?? '-'); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $user['role'] === 'admin' ? 'status-confirmee' : 'status-nouveau'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['actif'] ? 'status-actif' : 'status-inactif'; ?>">
                                        <?php echo $user['actif'] ? 'Actif' : 'Inactif'; ?>
                                    </span>
                                    <?php if(!$user['email_verifie']): ?>
                                        <span class="status-badge status-en_attente">Email non vérifié</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['date_inscription'])); ?></td>
                                <td>
                                    <?php if($user['id'] !== $_SESSION["user_id"]): ?>
                                        <div class="action-buttons">
                                            <?php if($user['actif']): ?>
                                                <form method="post" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="action_user" value="desactiver">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" class="btn btn-warning" onclick="return confirm('Désactiver cet utilisateur ?')">Désactiver</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="post" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="action_user" value="activer">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" class="btn btn-success">Activer</button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="post" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="action_user" value="changer_role">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="nouveau_role" value="<?php echo $user['role'] === 'admin' ? 'user' : 'admin'; ?>">
                                                <button type="submit" class="btn btn-info" onclick="return confirm('Changer le rôle de cet utilisateur ?')">
                                                    <?php echo $user['role'] === 'admin' ? 'Retirer Admin' : 'Rendre Admin'; ?>
                                                </button>
                                            </form>
                                            
                                            <form method="post" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="action_user" value="supprimer">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-danger" onclick="return confirm('ATTENTION : Supprimer définitivement cet utilisateur ? Cette action est irréversible.')">Supprimer</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="status-badge status-confirmee">Compte actuel</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif($section_active === 'menus'): ?>
            <div class="main-content">
                <div class="section-header">
                    <h2>Gestion des Menus</h2>
                    <button onclick="openModal('menuModal')" class="btn btn-primary">Ajouter un menu</button>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Intitulé</th>
                            <th>Description</th>
                            <th>Prix</th>
                            <th>Position</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($donnees_section as $menu): ?>
                            <tr>
                                <td><?php echo $menu['id']; ?></td>
                                <td><?php echo htmlspecialchars($menu['intitule']); ?></td>
                                <td><?php echo htmlspecialchars(substr($menu['description'] ?? '', 0, 100)) . (strlen($menu['description'] ?? '') > 100 ? '...' : ''); ?></td>
                                <td><?php echo number_format($menu['prix'], 0); ?>€</td>
                                <td><?php echo $menu['position_affichage']; ?></td>
                                <td>
                                    <span class="status-badge <?php echo $menu['disponible'] ? 'status-actif' : 'status-inactif'; ?>">
                                        <?php echo $menu['disponible'] ? 'Disponible' : 'Indisponible'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editMenu(<?php echo htmlspecialchars(json_encode($menu)); ?>)" class="btn btn-warning">Modifier</button>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="action_menu" value="supprimer">
                                            <input type="hidden" name="menu_id" value="<?php echo $menu['id']; ?>">
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Supprimer ce menu ?')">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Modal Ajout/Modification Menu -->
            <div id="menuModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeModal('menuModal')">&times;</span>
                    <h3 id="menuModalTitle">Ajouter un menu</h3>
                    <form method="post" id="menuForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action_menu" value="ajouter" id="menuAction">
                        <input type="hidden" name="menu_id" value="" id="menuId">
                        
                        <div class="form-group">
                            <label for="menuIntitule">Intitulé *</label>
                            <input type="text" name="intitule" id="menuIntitule" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="menuDescription">Description</label>
                            <textarea name="description" id="menuDescription"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="menuPrix">Prix (€) *</label>
                                <input type="number" name="prix" id="menuPrix" step="0.01" min="0" required>
                            </div>
                            <div class="form-group">
                                <label for="menuPosition">Position d'affichage</label>
                                <input type="number" name="position" id="menuPosition" min="0" value="0">
                            </div>
                        </div>
                        
                        <div class="checkbox-group" id="menuDisponibleGroup" style="display: none;">
                            <input type="checkbox" name="disponible" id="menuDisponible">
                            <label for="menuDisponible">Disponible</label>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                            <button type="button" onclick="closeModal('menuModal')" class="btn btn-secondary">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>
        
        <?php elseif($section_active === 'messages'): ?>
            <div class="main-content">
                <div class="section-header">
                    <h2>Gestion des Messages</h2>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Expéditeur</th>
                            <th>Sujet</th>
                            <th>Message</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($donnees_section as $message): ?>
                            <tr>
                                <td><?php echo $message['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars(($message['prenom'] ?? '') . ' ' . $message['nom']); ?>
                                    <br><small><?php echo htmlspecialchars($message['email']); ?></small>
                                    <?php if(!empty($message['telephone'])): ?>
                                        <br><small><?php echo htmlspecialchars($message['telephone']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($message['sujet']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars(substr($message['message'], 0, 100)); ?>
                                    <?php if(strlen($message['message']) > 100): ?>...<?php endif; ?>
                                    <br><button onclick="alert('<?php echo addslashes(htmlspecialchars($message['message'])); ?>')" class="btn btn-info" style="margin-top: 0.5rem; font-size: 12px;">Voir complet</button>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $message['statut']; ?>">
                                        <?php 
                                        switch($message['statut']) {
                                            case 'nouveau': echo 'Nouveau'; break;
                                            case 'lu': echo 'Lu'; break;
                                            case 'traite': echo 'Traité'; break;
                                            case 'archive': echo 'Archivé'; break;
                                            default: echo ucfirst($message['statut']);
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($message['statut'] === 'nouveau'): ?>
                                            <form method="post" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="action_message" value="marquer_lu">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <button type="submit" class="btn btn-warning">Marquer lu</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <button onclick="repondreMessage(<?php echo $message['id']; ?>, '<?php echo addslashes(htmlspecialchars($message['email'])); ?>', '<?php echo addslashes(htmlspecialchars($message['sujet'])); ?>')" class="btn btn-primary">Répondre</button>
                                        
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="action_message" value="supprimer">
                                            <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Supprimer ce message ?')">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Modal Réponse Message -->
            <div id="reponseModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeModal('reponseModal')">&times;</span>
                    <h3>Répondre au message</h3>
                    <form method="post" id="reponseForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action_message" value="repondre">
                        <input type="hidden" name="message_id" value="" id="reponseMessageId">
                        
                        <div class="form-group">
                            <label for="reponseEmail">Email destinataire</label>
                            <input type="email" id="reponseEmail" readonly style="background: #f5f5f5;">
                        </div>
                        
                        <div class="form-group">
                            <label for="reponseSujet">Sujet</label>
                            <input type="text" id="reponseSujet" readonly style="background: #f5f5f5;">
                        </div>
                        
                        <div class="form-group">
                            <label for="reponseMessage">Votre réponse *</label>
                            <textarea name="reponse" id="reponseMessage" required style="height: 150px;" placeholder="Tapez votre réponse ici..."></textarea>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                            <button type="button" onclick="closeModal('reponseModal')" class="btn btn-secondary">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php else: ?>
            <div class="main-content">
                <div class="section-header">
                    <h2>Section non trouvée</h2>
                </div>
                <p>La section demandée n'existe pas. Veuillez sélectionner une section valide dans le menu de navigation.</p>
                <a href="?section=dashboard" class="btn btn-primary">Retour au tableau de bord</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Scripts JavaScript -->
    <script>
        // Fonctions pour les modals
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            // Reset des formulaires
            const modal = document.getElementById(modalId);
            const form = modal.querySelector('form');
            if (form) {
                form.reset();
                // Reset des champs cachés pour les modifications
                const actionInput = form.querySelector('[name$="_id"]');
                const actionTypeInput = form.querySelector('[name^="action_"]');
                if (actionInput) actionInput.value = '';
                if (actionTypeInput) actionTypeInput.value = actionTypeInput.value.replace('modifier', 'ajouter');
                // Masquer les groupes de disponibilité
                const disponibleGroups = form.querySelectorAll('[id$="DisponibleGroup"]');
                disponibleGroups.forEach(group => group.style.display = 'none');
                // Reset des titres de modals
                const titleElement = modal.querySelector('[id$="ModalTitle"]');
                if (titleElement && titleElement.id.includes('menu')) titleElement.textContent = 'Ajouter un menu';
            }
        }
        
        // Fermer modal en cliquant à l'extérieur
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
        
        // Fonctions d'édition pour les menus
        function editMenu(menu) {
            document.getElementById('menuModalTitle').textContent = 'Modifier le menu';
            document.getElementById('menuAction').value = 'modifier';
            document.getElementById('menuId').value = menu.id;
            document.getElementById('menuIntitule').value = menu.intitule;
            document.getElementById('menuDescription').value = menu.description || '';
            document.getElementById('menuPrix').value = menu.prix;
            document.getElementById('menuPosition').value = menu.position_affichage || 0;
            document.getElementById('menuDisponible').checked = menu.disponible == 1;
            document.getElementById('menuDisponibleGroup').style.display = 'flex';
            openModal('menuModal');
        }
        
        // Fonction pour répondre aux messages
        function repondreMessage(messageId, email, sujet) {
            document.getElementById('reponseMessageId').value = messageId;
            document.getElementById('reponseEmail').value = email;
            document.getElementById('reponseSujet').value = 'Re: ' + sujet;
            openModal('reponseModal');
        }
        
        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide des alerts après 5 secondes
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
            
            // Validation des formulaires
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const requiredFields = form.querySelectorAll('[required]');
                    let hasError = false;
                    
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            field.style.borderColor = '#dc3545';
                            hasError = true;
                        } else {
                            field.style.borderColor = '#ddd';
                        }
                    });
                    
                    if (hasError) {
                        e.preventDefault();
                        alert('Veuillez remplir tous les champs obligatoires.');
                    }
                });
            });
            
            // Format des prix
            const priceInputs = document.querySelectorAll('[name="prix"]');
            priceInputs.forEach(input => {
                input.addEventListener('input', function() {
                    let value = this.value.replace(',', '.');
                    this.value = value;
                });
            });
        });
        
        // Gestion des raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // Échap pour fermer les modals
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (modal.style.display === 'block') {
                        modal.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>
</html>