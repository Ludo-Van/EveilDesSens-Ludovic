<?php
$pageTitle = "Desserts - L'Éveil des Sens";
require_once 'connexionbdd.php';

// Récupération des desserts depuis la base de données
try {
    $sql_desserts = "SELECT * FROM desserts WHERE disponible = TRUE ORDER BY type_dessert, position_affichage, id";
    $stmt_desserts = $connexion->query($sql_desserts);
    $desserts = $stmt_desserts->fetchAll();
    
    // Organiser par type
    $types_desserts = [];
    foreach($desserts as $dessert) {
        $types_desserts[$dessert['type_dessert']][] = $dessert;
    }
} catch(PDOException $e) {
    $desserts = [];
    $types_desserts = [];
}

// Include header
include 'includes/header.php';

// Include carousel
include 'includes/carousel.php';
?>

    <!-- Section Desserts -->
    <section id="desserts">
        <div class="card">
            <h3>🍰 Nos Desserts</h3>
            
            <div class="menu-highlight">
                <h5>La douceur française sublimée</h5>
                <p class="sans-serif">Des créations pâtissières qui concluent votre repas en beauté</p>
            </div>

            <?php if(!empty($types_desserts)): ?>
                <?php foreach($types_desserts as $type => $desserts_type): ?>
                    <div class="menu-category">
                        <h4><?php 
                            switch($type) {
                                case 'chaud': echo 'Desserts Chauds'; break;
                                case 'froid': echo 'Desserts Signature'; break;
                                case 'glace': echo 'Glaces & Sorbets'; break;
                                case 'fromage': echo 'Plateau de Fromages'; break;
                                case 'petits_fours': echo 'Mignardises'; break;
                                default: echo ucfirst($type);
                            }
                        ?></h4>
                        
                        <?php foreach($desserts_type as $dessert): ?>
                            <div class="menu-item">
                                <div class="menu-item-content">
                                    <h5><?php echo htmlspecialchars($dessert['intitule']); ?></h5>
                                    <p class="menu-item-description sans-serif">
                                        <?php echo htmlspecialchars($dessert['description']); ?>
                                        <?php if($dessert['temps_preparation']): ?>
                                            <br><em>Préparation : <?php echo $dessert['temps_preparation']; ?> min</em>
                                        <?php endif; ?>
                                    </p>
                                    <?php if(!empty($dessert['allergenes'])): ?>
                                        <p class="allergenes" style="font-size: 0.8em; color: #666; margin-top: 0.5rem;">
                                            <strong>Allergènes:</strong> <?php echo htmlspecialchars($dessert['allergenes']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <span class="menu-price"><?php echo number_format($dessert['prix'], 0); ?>€</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Menu par défaut si pas de données en base -->
                <div class="menu-category">
                    <h4>Desserts Chauds</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Soufflé au Grand Marnier</h5>
                            <p class="menu-item-description sans-serif">
                                Préparation à la commande (20 min), 
                                glace vanille Bourbon de Madagascar
                            </p>
                        </div>
                        <span class="menu-price">16€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Tarte fine aux pommes reinettes</h5>
                            <p class="menu-item-description sans-serif">
                                Caramel beurre salé de Bretagne, glace cannelle de Ceylan, 
                                crumble aux noisettes
                            </p>
                        </div>
                        <span class="menu-price">14€</span>
                    </div>
                </div>

                <div class="menu-category">
                    <h4>Desserts Signature</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Fondant au chocolat Valrhona Guanaja</h5>
                            <p class="menu-item-description sans-serif">
                                Cœur coulant 70% cacao, glace café arabica, 
                                tuile dentelle aux amandes
                            </p>
                        </div>
                        <span class="menu-price">15€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Mille-feuille revisité</h5>
                            <p class="menu-item-description sans-serif">
                                Pâte feuilletée croustillante, crème pâtissière à la vanille Madagascar, 
                                fruits rouges de saison
                            </p>
                        </div>
                        <span class="menu-price">13€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Sélection de fromages fermiers</h5>
                            <p class="menu-item-description sans-serif">
                                Plateau de maître fromager Laurent Dubois, 
                                confiture maison, noix fraîches
                            </p>
                        </div>
                        <span class="menu-price">18€</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Section pâtissière -->
            <div style="background: var(--accent-gold); color: white; padding: 2rem; border-radius: 15px; margin-top: 2rem; text-align: center;">
                <h4 style="margin-bottom: 1rem;">Notre Chef Pâtissière</h4>
                <p class="sans-serif">
                    <strong>Marie Dubois</strong>, formée chez Pierre Hermé et Cédric Grolet, signe nos créations sucrées. 
                    Chaque dessert est une œuvre d'art alliant technique parfaite et saveurs équilibrées.
                </p>
                <div style="margin-top: 1.5rem;">
                    <p class="sans-serif">
                        <strong>Desserts à emporter</strong> disponibles sur commande<br>
                        <strong>Pièces montées</strong> pour vos événements spéciaux
                    </p>
                </div>
            </div>
            
            <!-- Informations allergie -->
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px; margin-top: 2rem; border-left: 4px solid var(--accent-gold);">
                <h4 style="color: var(--primary-color); margin-bottom: 1rem;">⚠️ Informations Allergènes</h4>
                <p class="sans-serif" style="color: #666;">
                    Nos desserts peuvent contenir : gluten, œufs, lait, fruits à coque, soja. 
                    Pour toute allergie ou intolérance, merci de nous prévenir lors de votre réservation. 
                    Nous nous efforçons de proposer des alternatives adaptées selon les disponibilités.
                </p>
                <p class="sans-serif" style="color: #666; margin-top: 1rem;">
                    <strong>Desserts sans gluten</strong> et <strong>options véganes</strong> disponibles sur demande.
                </p>
            </div>
        </div>
    </section>

<?php include 'includes/footer.php'; ?>