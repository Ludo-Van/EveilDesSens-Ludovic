<?php
$pageTitle = "À la Carte - L'Éveil des Sens";
require_once 'connexionbdd.php';

// Récupération des plats à la carte depuis la base de données
try {
    $sql_cartes = "SELECT * FROM cartes WHERE disponible = TRUE ORDER BY categorie, position_affichage, id";
    $stmt_cartes = $connexion->query($sql_cartes);
    $plats_carte = $stmt_cartes->fetchAll();
    
    // Organiser par catégorie
    $categories = [];
    foreach($plats_carte as $plat) {
        $categories[$plat['categorie']][] = $plat;
    }
} catch(PDOException $e) {
    $plats_carte = [];
    $categories = [];
}

// Include header
include 'includes/header.php';

// Include carousel
include 'includes/carousel.php';
?>

    <!-- Section À la Carte -->
    <section id="ala-carte">
        <div class="card">
            <h3>🎨 À la Carte</h3>
            
            <div class="menu-highlight">
                <h5>Compositions libres selon vos envies</h5>
                <p class="sans-serif">Créez votre propre expérience en choisissant parmi nos créations signature</p>
            </div>

            <?php if(!empty($categories)): ?>
                <?php foreach($categories as $categorie_nom => $plats): ?>
                    <div class="menu-category">
                        <h4><?php 
                            switch($categorie_nom) {
                                case 'entree': echo 'Entrées Raffinées'; break;
                                case 'plat': echo 'Plats Signature'; break;
                                case 'fromage': echo 'Plateau de Fromages'; break;
                                default: echo ucfirst($categorie_nom);
                            }
                        ?></h4>
                        
                        <?php foreach($plats as $plat): ?>
                            <div class="menu-item">
                                <div class="menu-item-content">
                                    <h5><?php echo htmlspecialchars($plat['intitule']); ?></h5>
                                    <p class="menu-item-description sans-serif">
                                        <?php echo htmlspecialchars($plat['description']); ?>
                                    </p>
                                    <?php if(!empty($plat['allergenes'])): ?>
                                        <p class="allergenes" style="font-size: 0.8em; color: #666; margin-top: 0.5rem;">
                                            <strong>Allergènes:</strong> <?php echo htmlspecialchars($plat['allergenes']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <span class="menu-price"><?php echo number_format($plat['prix'], 0); ?>€</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Menu par défaut si pas de données en base -->
                <div class="menu-category">
                    <h4>Entrées Raffinées</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Foie gras de canard mi-cuit</h5>
                            <p class="menu-item-description sans-serif">
                                Chutney de figues violettes, pain d'épices maison aux épices douces, 
                                fleur de sel de Guérande
                            </p>
                        </div>
                        <span class="menu-price">32€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Saint-Jacques de Normandie snackées</h5>
                            <p class="menu-item-description sans-serif">
                                Purée de topinambour veloutée, émulsion de truffe noire du Périgord, 
                                pousses de mâche
                            </p>
                        </div>
                        <span class="menu-price">28€</span>
                    </div>
                </div>

                <div class="menu-category">
                    <h4>Plats Signature</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Pigeon de Bresse en deux services</h5>
                            <p class="menu-item-description sans-serif">
                                Suprême rôti et cuisse confite, jus au vin rouge de Bourgogne, 
                                légumes de saison du potager
                            </p>
                        </div>
                        <span class="menu-price">45€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Turbot sauvage de ligne</h5>
                            <p class="menu-item-description sans-serif">
                                Cuit sur l'arête, beurre blanc aux herbes fraîches du jardin, 
                                pommes de terre Charlotte
                            </p>
                        </div>
                        <span class="menu-price">38€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Agneau de Provence aux herbes</h5>
                            <p class="menu-item-description sans-serif">
                                Gigot rôti rosé, tian de légumes méditerranéens, 
                                jus d'herbes et ail confit
                            </p>
                        </div>
                        <span class="menu-price">42€</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Section informations -->
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px; margin-top: 2rem;">
                <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">Informations importantes</h4>
                <ul class="sans-serif" style="color: #666;">
                    <li>Les prix peuvent varier selon la saisonnalité des produits</li>
                    <li>Tous nos plats sont préparés sur place avec des produits frais</li>
                    <li>Adaptation possible pour les allergies (nous prévenir lors de la réservation)</li>
                    <li>Les accompagnements peuvent différer selon les arrivages</li>
                </ul>
            </div>
        </div>
    </section>

<?php include 'includes/footer.php'; ?>