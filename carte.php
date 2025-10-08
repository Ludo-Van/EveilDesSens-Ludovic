<?php
$pageTitle = "Carte & Menus - L'Éveil des Sens";
require_once 'connexionbdd.php';

// Récupération des données depuis la base
try {
    $sql_menus = "SELECT * FROM menus WHERE disponible = TRUE ORDER BY position_affichage, id";
    $stmt_menus = $connexion->query($sql_menus);
    $menus = $stmt_menus->fetchAll();
} catch(PDOException $e) {
    $menus = [];
    error_log("Erreur récupération menus : " . $e->getMessage());
}

include 'includes/header.php';
?>

<!-- Hero Section personnalisé -->
<?php include 'includes/carousel.php'; ?>

<!-- Section Menus -->
<div class="content-section">
    <section id="menus">
        <div class="card">
            <h3>🍽️ Nos Menus d'Exception</h3>
            
            <div class="menu-highlight">
                <h5>Une expérience culinaire orchestrée avec passion</h5>
                <p class="sans-serif">Nos menus sont élaborés quotidiennement selon les arrivages et la saisonnalité des produits</p>
            </div>

            <?php if(!empty($menus)): ?>
                <?php foreach($menus as $menu): ?>
                    <div class="menu-category">
                        <h4><?php echo htmlspecialchars($menu['intitule'], ENT_QUOTES, 'UTF-8'); ?></h4>
                        <div class="menu-item">
                            <div class="menu-item-content">
                                <h5><?php echo htmlspecialchars($menu['intitule'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                <p class="menu-item-description sans-serif">
                                    <?php echo htmlspecialchars($menu['description'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>
                            <span class="menu-price"><?php echo number_format($menu['prix'], 0); ?>€</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Menu par défaut si pas de données en base -->
                <div class="menu-category">
                    <h4>Menu Découverte</h4>
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>7 services d'exception</h5>
                            <p class="menu-item-description sans-serif">
                                Un voyage gastronomique complet à travers notre créativité. Amuse-bouche, 
                                3 entrées, 2 plats, fromage et dessert avec accord mets et vins.
                            </p>
                        </div>
                        <span class="menu-price">125€</span>
                    </div>
                </div>
                
                <div class="menu-category">
                    <h4>Menu Classic</h4>
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Découvrez nos grands classiques</h5>
                            <p class="menu-item-description sans-serif">
                                Un voyage gastronomique complet à travers nos grands classiques. Amuse-bouche, 
                                3 entrées, 2 plats, fromage et dessert avec accord mets et vins.
                            </p>
                        </div>
                        <span class="menu-price">100€</span>
                    </div>
                </div>
                
                <div class="menu-category">
                    <h4>Menu Enfant "Petit Gastronome"</h4>
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Entrée, Plat, Dessert adapté</h5>
                            <p class="menu-item-description sans-serif">
                                Spécialement conçu pour nos jeunes gastronomes avec des saveurs douces 
                                et des présentations ludiques pour éveiller leur curiosité culinaire.
                            </p>
                        </div>
                        <span class="menu-price">28€</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Navigation vers les autres sections -->
    <div class="grid" style="margin-top: 3rem;">
        <div class="card">
            <h3>🎨 À la Carte</h3>
            <p class="sans-serif">
                Créez votre propre expérience en choisissant parmi nos créations signature. 
                Entrées raffinées, plats d'exception et desserts gourmands.
            </p>
            <br>
            <a href="alacarte.php" class="card-link">Voir à la carte →</a>
        </div>
        
        <div class="card">
            <h3>🍷 Nos Boissons</h3>
            <p class="sans-serif">
                Une cave d'exception avec plus de 800 références sélectionnées 
                par notre sommelier pour des accords parfaits.
            </p>
            <br>
            <a href="boissons.php" class="card-link">Découvrir les vins →</a>
        </div>
        
        <div class="card">
            <h3>🍰 Nos Desserts</h3>
            <p class="sans-serif">
                Des créations pâtissières qui concluent votre repas en beauté. 
                L'art de la pâtisserie française revisité avec créativité.
            </p>
            <br>
            <a href="desserts.php" class="card-link">Voir les desserts →</a>
        </div>
    </div>

    <!-- Informations pratiques -->
    <div class="card" style="background: var(--primary-color); color: white; text-align: center; margin-top: 2rem;">
        <h3 style="color: var(--accent-gold);">Informations Pratiques</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem;">
            <div>
                <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">⏰ Service</h4>
                <p class="sans-serif">
                    <strong>Déjeuner :</strong> 12h00 - 14h00<br>
                    <strong>Dîner :</strong> 19h00 - 22h00<br>
                    Fermé dimanche et lundi
                </p>
            </div>
            <div>
                <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">🍷 Accords mets-vins</h4>
                <p class="sans-serif">
                    Notre sommelier Pamela Isley vous propose des accords personnalisés.<br>
                    <strong>Supplément :</strong> à partir de 25€
                </p>
            </div>
            <div>
                <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">⚠️ Allergies</h4>
                <p class="sans-serif">
                    Merci de nous signaler vos allergies lors de la réservation.<br>
                    Adaptations possibles selon disponibilité.
                </p>
            </div>
        </div>
        <div style="margin-top: 2rem;">
            <a href="reservation.php" class="cta-button" style="margin-top: 1rem; display: inline-block;">Réserver une table</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>