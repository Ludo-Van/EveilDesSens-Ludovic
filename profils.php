<?php
    session_start();
    require_once 'connexionbdd.php';
    require_once 'user.php';  // Ajouter cette ligne

// Instanciation du gestionnaire
$userManager = new UserManager($connexion);
    
    // Vérification de la connexion utilisateur
    if(!isset($_SESSION["user_id"]) || !isset($_SESSION["connecte"])){
        header("Location: ./connexion.php");
        exit;
    }
    
    // Redirection admin vers dashboard
    if($_SESSION["role"] == 'admin'){
        header("Location: ./admin/dashboard.php");
        exit;
    }
    
// Vérification de la session
if(!$userManager->validerSession($_SESSION["user_id"], $_SESSION["session_token"])) {
    session_destroy();
    header("Location: ./connexion.php");
    exit;
}
    // Génération token CSRF
    if(!isset($_SESSION["csrf_token"])){
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    
    $user_id = $_SESSION["user_id"];
    $erreurs = [];
    $succes = [];
    $onglet_actif = $_GET['tab'] ?? 'profil';
    
    // Récupération des données utilisateur actualisées
    try {
        $sql_user = "SELECT * FROM users WHERE id = :id AND actif = TRUE";
        $stmt_user = $connexion->prepare($sql_user);
        $stmt_user->execute(['id' => $user_id]);
        $user_data = $stmt_user->fetch();
        
        if(!$user_data) {
            session_destroy();
            header("Location: ./connexion.php");
            exit;
        }
    } catch(PDOException $e) {
        $erreurs[] = "Erreur lors du chargement des données.";
    }
    
    // Fonctions de validation
    function validerTelephone($tel) {
        $tel = preg_replace('/[^0-9]/', '', $tel);
        return preg_match('/^(0[1-9])([0-9]{8})$/', $tel);
    }
    
    function validerCodePostal($cp) {
        return preg_match('/^[0-9]{5}$/', $cp);
    }
    
    function validerMotDePasse($mdp) {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $mdp);
    }
    
// Modification du profil
if(isset($_POST['modifier_profil'])) {
    $donnees = [
        'civilite' => trim($_POST['civilite'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'nom' => trim($_POST['nom'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'code_postal' => trim($_POST['code_postal'] ?? ''),
        'ville' => trim($_POST['ville'] ?? ''),
        'pays' => trim($_POST['pays'] ?? 'France')
    ];
    
    // Validations
    if(!UserValidator::validerCivilite($donnees['civilite'])) {
        $erreurs[] = "Veuillez sélectionner une civilité.";
    }
    
    if(!UserValidator::validerNom($donnees['prenom'])) {
        $erreurs[] = "Le prénom doit contenir au moins 2 caractères.";
    }
    
    // ... autres validations
    
    if(empty($erreurs)) {
        $result = $userManager->mettreAJourProfil($user_id, $donnees);
        
        if($result['success']) {
            $succes[] = $result['message'];
            // Mise à jour des variables de session
            $_SESSION["civilite"] = $donnees['civilite'];
            $_SESSION["prenom"] = $donnees['prenom'];
            $_SESSION["nom"] = $donnees['nom'];
        } else {
            $erreurs[] = $result['message'];
        }
    }
}

// Modification du mot de passe
if(isset($_POST['modifier_mdp'])) {
    $ancien_mdp = $_POST['ancien_mot_de_passe'] ?? '';
    $nouveau_mdp = $_POST['nouveau_mot_de_passe'] ?? '';
    $confirmer_mdp = $_POST['confirmer_mot_de_passe'] ?? '';
    
    if(!UserValidator::validerMotDePasse($nouveau_mdp)) {
        $erreurs[] = "Le nouveau mot de passe ne respecte pas les critères de sécurité.";
    }
    
    if($nouveau_mdp !== $confirmer_mdp) {
        $erreurs[] = "Les nouveaux mots de passe ne correspondent pas.";
    }
    
    if(empty($erreurs)) {
        $result = $userManager->changerMotDePasse($user_id, $ancien_mdp, $nouveau_mdp);
        
        if($result['success']) {
            $succes[] = $result['message'];
        } else {
            $erreurs[] = $result['message'];
        }
    }
}
            // Suppression du compte
            elseif(isset($_POST['supprimer_compte'])) {
                $confirmation = $_POST['confirmation_suppression'] ?? '';
                $mot_de_passe = $_POST['mot_de_passe_suppression'] ?? '';
                
                if($confirmation !== 'SUPPRIMER') {
                    $erreurs[] = "Vous devez taper 'SUPPRIMER' pour confirmer.";
                }
                
                if(empty($mot_de_passe) || !password_verify($mot_de_passe, $user_data['mdp'])) {
                    $erreurs[] = "Mot de passe incorrect.";
                }
                
                if(empty($erreurs)) {
                    try {
                        // Désactivation du compte au lieu de suppression définitive
                        $sql_delete = "UPDATE users SET actif = FALSE, mail = CONCAT(mail, '_deleted_', UNIX_TIMESTAMP()) WHERE id = :id";
                        $stmt_delete = $connexion->prepare($sql_delete);
                        $result_delete = $stmt_delete->execute(['id' => $user_id]);
                        
                        if($result_delete) {
                            // Suppression des sessions
                            $sql_delete_sessions = "DELETE FROM user_sessions WHERE user_id = :user_id";
                            $stmt_delete_sessions = $connexion->prepare($sql_delete_sessions);
                            $stmt_delete_sessions->execute(['user_id' => $user_id]);
                            
                            session_destroy();
                            header("Location: ./index.html?compte_supprime=1");
                            exit;
                        }
                    } catch(PDOException $e) {
                        error_log("Erreur suppression compte : " . $e->getMessage());
                        $erreurs[] = "Erreur lors de la suppression du compte.";
                    }
                }
                $onglet_actif = 'securite';
            }
        
    
        
        // Régénération token CSRF
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    
    
    // Récupération des réservations
    try {
        $sql_reservations = "SELECT * FROM reservations WHERE user_id = :user_id OR email = :email ORDER BY date_reservation DESC, heure_reservation DESC";
        $stmt_reservations = $connexion->prepare($sql_reservations);
        $stmt_reservations->execute(['user_id' => $user_id, 'email' => $user_data['mail']]);
        $reservations = $stmt_reservations->fetchAll();
    } catch(PDOException $e) {
        $reservations = [];
    }
    
    // Séparation réservations futures et historique
    $reservations_futures = [];
    $historique_reservations = [];
    $date_actuelle = date('Y-m-d');
    
    foreach($reservations as $reservation) {
        if($reservation['date_reservation'] >= $date_actuelle && $reservation['statut'] !== 'annulee') {
            $reservations_futures[] = $reservation;
        } else {
            $historique_reservations[] = $reservation;
        }
    }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./Assets/Css/style.css">
    <link rel="shortcut icon" href="./Assets/img/logo.png" type="image/x-icon">
    <title>Mon Profil - L'Éveil des Sens</title>
    <style>
        .profil-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .profil-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid var(--accent-gold);
        }
        
        .profil-tabs {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
            border-bottom: 1px solid #eee;
        }
        
        .tab-button {
            background: none;
            border: none;
            padding: 1rem 2rem;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .tab-button.active {
            color: var(--accent-gold);
            border-bottom-color: var(--accent-gold);
        }
        
        .tab-button:hover {
            color: var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent-gold);
        }
        
        .btn-primary {
            background: var(--accent-gold);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn-primary:hover {
            background: var(--primary-color);
        }
        
        .btn-danger {
            background: #d32f2f;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn-danger:hover {
            background: #c62828;
        }
        
        .reservation-card {
            background: #f9f9f9;
            border-left: 4px solid var(--accent-gold);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-radius: 8px;
        }
        
        .reservation-card.annulee {
            border-left-color: #d32f2f;
            background: #ffebee;
        }
        
        .reservation-card.terminee {
            border-left-color: #4caf50;
            background: #e8f5e8;
        }
        
        .statut-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .statut-en_attente {
            background: #fff3e0;
            color: #e65100;
        }
        
        .statut-confirmee {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .statut-annulee {
            background: #ffebee;
            color: #c62828;
        }
        
        .statut-terminee {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .error {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #d32f2f;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        
        .success {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        
        .info-box {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            color: #1976d2;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .danger-zone {
            background: #ffebee;
            border: 2px solid #d32f2f;
            padding: 2rem;
            border-radius: 8px;
            margin-top: 3rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--accent-gold), #b8860b);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .deconnexion-btn {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: #d32f2f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .deconnexion-btn:hover {
            background: #c62828;
        }
        
        @media (max-width: 768px) {
            .profil-tabs {
                flex-wrap: wrap;
            }
            
            .tab-button {
                flex: 1;
                min-width: 120px;
                padding: 0.8rem 1rem;
            }
            
            .deconnexion-btn {
                position: static;
                margin-bottom: 1rem;
                width: 100%;
            }
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>

    <main>
        <div class="profil-container" style="max-width: 800px; margin: 50px auto;">
            <a href="deconnexion.php" class="deconnexion-btn">Se déconnecter</a>
            
            <div class="profil-header">
                <h1>Mon Profil</h1>
                <p>Bonjour <strong><?php echo htmlspecialchars($user_data['civilite'] . ' ' . $user_data['prenom'] . ' ' . $user_data['nom']); ?></strong></p>
                <p class="sans-serif" style="color: #666;">Membre depuis le <?php echo date('d/m/Y', strtotime($user_data['date_inscription'])); ?></p>
            </div>
            
            <!-- Messages d'erreur et succès -->
            <?php if(!empty($erreurs)): ?>
                <div class="error">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach($erreurs as $erreur): ?>
                            <li><?php echo htmlspecialchars($erreur); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($succes)): ?>
                <?php foreach($succes as $message): ?>
                    <div class="success"><?php echo htmlspecialchars($message); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($reservations_futures); ?></div>
                    <div class="stat-label">Réservations à venir</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($historique_reservations); ?></div>
                    <div class="stat-label">Réservations passées</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($reservations); ?></div>
                    <div class="stat-label">Total réservations</div>
                </div>
            </div>
            
            <!-- Onglets -->
            <div class="profil-tabs">
                <button class="tab-button <?php echo $onglet_actif === 'profil' ? 'active' : ''; ?>" onclick="showTab('profil')">Mon Profil</button>
                <button class="tab-button <?php echo $onglet_actif === 'reservations' ? 'active' : ''; ?>" onclick="showTab('reservations')">Mes Réservations</button>
                <button class="tab-button <?php echo $onglet_actif === 'historique' ? 'active' : ''; ?>" onclick="showTab('historique')">Historique</button>
                <button class="tab-button <?php echo $onglet_actif === 'securite' ? 'active' : ''; ?>" onclick="showTab('securite')">Sécurité</button>
            </div>
            
            <!-- Contenu des onglets -->
            
            <!-- Onglet Profil -->
            <div id="profil" class="tab-content <?php echo $onglet_actif === 'profil' ? 'active' : ''; ?>">
                <h2>Informations personnelles</h2>
                
                <form method="POST" action="?tab=profil">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="civilite">Civilité *</label>
                            <select name="civilite" id="civilite" required>
                                <option value="M." <?php echo $user_data['civilite'] === 'M.' ? 'selected' : ''; ?>>Monsieur</option>
                                <option value="Mme" <?php echo $user_data['civilite'] === 'Mme' ? 'selected' : ''; ?>>Madame</option>
                                <option value="Mlle" <?php echo $user_data['civilite'] === 'Mlle' ? 'selected' : ''; ?>>Mademoiselle</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="prenom">Prénom *</label>
                            <input type="text" name="prenom" id="prenom" required value="<?php echo htmlspecialchars($user_data['prenom']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="nom">Nom *</label>
                            <input type="text" name="nom" id="nom" required value="<?php echo htmlspecialchars($user_data['nom']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email_display">Adresse email</label>
                        <input type="email" id="email_display" value="<?php echo htmlspecialchars($user_data['mail']); ?>" disabled>
                        <small style="color: #666;">Pour modifier votre email, contactez-nous</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" name="telephone" id="telephone" placeholder="03 27 64 85 92" value="<?php echo htmlspecialchars($user_data['telephone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="adresse">Adresse</label>
                        <input type="text" name="adresse" id="adresse" placeholder="Votre adresse complète" value="<?php echo htmlspecialchars($user_data['adresse'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="code_postal">Code postal</label>
                            <input type="text" name="code_postal" id="code_postal" placeholder="59600" maxlength="5" value="<?php echo htmlspecialchars($user_data['cp'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="ville">Ville</label>
                            <input type="text" name="ville" id="ville" placeholder="Maubeuge" value="<?php echo htmlspecialchars($user_data['ville'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="pays">Pays</label>
                        <select name="pays" id="pays">
                            <option value="France" <?php echo $user_data['pays'] === 'France' ? 'selected' : ''; ?>>France</option>
                            <option value="Belgique" <?php echo $user_data['pays'] === 'Belgique' ? 'selected' : ''; ?>>Belgique</option>
                            <option value="Suisse" <?php echo $user_data['pays'] === 'Suisse' ? 'selected' : ''; ?>>Suisse</option>
                            <option value="Luxembourg" <?php echo $user_data['pays'] === 'Luxembourg' ? 'selected' : ''; ?>>Luxembourg</option>
                            <option value="Canada" <?php echo $user_data['pays'] === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                        </select>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <button type="submit" name="modifier_profil" class="btn-primary">Mettre à jour</button>
                </form>
            </div>
            
            <!-- Onglet Réservations -->
            <div id="reservations" class="tab-content <?php echo $onglet_actif === 'reservations' ? 'active' : ''; ?>">
                <h2>Mes réservations à venir</h2>
                
                <?php if(empty($reservations_futures)): ?>
                    <div class="info-box">
                        <p>Vous n'avez aucune réservation à venir.</p>
                        <a href="reservation.php" class="btn-primary" style="display: inline-block; text-decoration: none; margin-top: 1rem;">Faire une réservation</a>
                    </div>
                <?php else: ?>
                    <?php foreach($reservations_futures as $reservation): ?>
                        <div class="reservation-card">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                <div>
                                    <h3 style="margin: 0 0 0.5rem 0;"><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?> à <?php echo date('H:i', strtotime($reservation['heure_reservation'])); ?></h3>
                                    <p style="margin: 0;"><strong><?php echo $reservation['nombre_personnes']; ?> personne(s)</strong></p>
                                </div>
                                <span class="statut-badge statut-<?php echo $reservation['statut']; ?>">
                                    <?php 
                                        switch($reservation['statut']) {
                                            case 'en_attente': echo 'En attente'; break;
                                            case 'confirmee': echo 'Confirmée'; break;
                                            case 'annulee': echo 'Annulée'; break;
                                            default: echo ucfirst($reservation['statut']);
                                        }
                                    ?>
                                </span>
                            </div>
                            
                            <?php if(!empty($reservation['occasion'])): ?>
                                <p><strong>Occasion :</strong> <?php echo htmlspecialchars($reservation['occasion']); ?></p>
                            <?php endif; ?>
                            
                            <?php if(!empty($reservation['menu_preference'])): ?>
                                <p><strong>Menu souhaité :</strong> <?php echo htmlspecialchars($reservation['menu_preference']); ?></p>
                            <?php endif; ?>
                            
                            <?php if(!empty($reservation['remarques'])): ?>
                                <p><strong>Remarques :</strong> <?php echo htmlspecialchars($reservation['remarques']); ?></p>
                            <?php endif; ?>
                            
                            <small style="color: #666;">Réservation #<?php echo $reservation['id']; ?> - Demandée le <?php echo date('d/m/Y à H:i', strtotime($reservation['date_demande'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Onglet Historique -->
            <div id="historique" class="tab-content <?php echo $onglet_actif === 'historique' ? 'active' : ''; ?>">
                <h2>Historique de mes réservations</h2>
                
                <?php if(empty($historique_reservations)): ?>
                    <div class="info-box">
                        <p>Aucun historique de réservation.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($historique_reservations as $reservation): ?>
                        <div class="reservation-card <?php echo $reservation['statut']; ?>">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                <div>
                                    <h3 style="margin: 0 0 0.5rem 0;"><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?> à <?php echo date('H:i', strtotime($reservation['heure_reservation'])); ?></h3>
                                    <p style="margin: 0;"><strong><?php echo $reservation['nombre_personnes']; ?> personne(s)</strong></p>
                                </div>
                                <span class="statut-badge statut-<?php echo $reservation['statut']; ?>">
                                    <?php 
                                        switch($reservation['statut']) {
                                            case 'en_attente': echo 'En attente'; break;
                                            case 'confirmee': echo 'Confirmée'; break;
                                            case 'annulee': echo 'Annulée'; break;
                                            case 'terminee': echo 'Terminée'; break;
                                            default: echo ucfirst($reservation['statut']);
                                        }
                                    ?>
                                </span>
                            </div>
                            
                            <?php if(!empty($reservation['occasion'])): ?>
                                <p><strong>Occasion :</strong> <?php echo htmlspecialchars($reservation['occasion']); ?></p>
                            <?php endif; ?>
                            
                            <small style="color: #666;">Réservation #<?php echo $reservation['id']; ?> - Demandée le <?php echo date('d/m/Y à H:i', strtotime($reservation['date_demande'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Onglet Sécurité -->
            <div id="securite" class="tab-content <?php echo $onglet_actif === 'securite' ? 'active' : ''; ?>">
                <h2>Sécurité du compte</h2>
                
                <!-- Modification mot de passe -->
                <h3>Modifier mon mot de passe</h3>
                <form method="POST" action="?tab=securite">
                    <div class="form-group">
                        <label for="ancien_mot_de_passe">Mot de passe actuel *</label>
                        <input type="password" name="ancien_mot_de_passe" id="ancien_mot_de_passe" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nouveau_mot_de_passe">Nouveau mot de passe *</label>
                        <input type="password" name="nouveau_mot_de_passe" id="nouveau_mot_de_passe" required>
                        <small style="color: #666;">Minimum 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmer_mot_de_passe">Confirmer le nouveau mot de passe *</label>
                        <input type="password" name="confirmer_mot_de_passe" id="confirmer_mot_de_passe" required>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <button type="submit" name="modifier_mdp" class="btn-primary">Modifier le mot de passe</button>
                </form>
                
                <!-- Zone de danger -->
                <div class="danger-zone">
                    <h3 style="color: #d32f2f;">Zone de danger</h3>
                    <p><strong>Suppression du compte</strong></p>
                    <p>Cette action est irréversible. Votre compte sera désactivé et vos données personnelles seront anonymisées.</p>
                    
                    <form method="POST" action="?tab=securite" onsubmit="return confirm('Êtes-vous vraiment sûr(e) de vouloir supprimer votre compte ? Cette action est irréversible.')">
                        <div class="form-group">
                            <label for="confirmation_suppression">Tapez "SUPPRIMER" pour confirmer *</label>
                            <input type="text" name="confirmation_suppression" id="confirmation_suppression" required placeholder="SUPPRIMER">
                        </div>
                        
                        <div class="form-group">
                            <label for="mot_de_passe_suppression">Votre mot de passe actuel *</label>
                            <input type="password" name="mot_de_passe_suppression" id="mot_de_passe_suppression" required>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <button type="submit" name="supprimer_compte" class="btn-danger">Supprimer définitivement mon compte</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
    
    <script>
        function showTab(tabName) {
            // Cacher tous les onglets
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Retirer la classe active de tous les boutons
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Afficher l'onglet sélectionné
            document.getElementById(tabName).classList.add('active');
            
            // Activer le bouton correspondant
            event.target.classList.add('active');
            
            // Mettre à jour l'URL
            history.pushState(null, null, '?tab=' + tabName);
        }
        
        // Formatage automatique du téléphone
        document.getElementById('telephone').addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if(value.length >= 10) {
                value = value.substring(0, 10);
                value = value.replace(/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4 $5');
            }
            this.value = value;
        });
        
        // Vérification de la correspondance des mots de passe
        document.getElementById('confirmer_mot_de_passe').addEventListener('input', function() {
            const password = document.getElementById('nouveau_mot_de_passe').value;
            const confirmPassword = this.value;
            
            if(confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Les mots de passe ne correspondent pas');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>