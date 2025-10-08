<?php
$pageTitle = "Menus - L'Éveil des Sens";
require_once 'connexionbdd.php';

// Récupération des menus depuis la base de données
try {
    $sql_menus = "SELECT * FROM menus WHERE disponible = TRUE ORDER BY position_affichage, id";
    $stmt_menus = $connexion->query($sql_menus);
    $menus = $stmt_menus->fetchAll();
} catch(PDOException $e) {
    $menus = [];
}

// Include header
include 'includes/header.php';

// Include carousel
include 'includes/carousel.php';
?>

    <!-- Section Menus -->
    <div class="content-section" aria-label="Section des menus du restaurant">
        <section id="menus">
            <div class="card">
                <h3>🍽️ Nos Menus d'Exception</h3>
                
                <div class="menu-highlight">
                    <h5>Une expérience culinaire orchestrée avec passion</h5>
                    <p class="sans-serif">Nos menus sont élaborés quotidiennement selon les arrivages et la saisonnalité des produits</p>
                </div>

                <?php if(!empty($menus)): ?>
                    <?php foreach($menus as $menu): ?>
                        <div class="menu-category" aria-label="Catégorie de menu">
                            <h4><?php echo htmlspecialchars($menu['intitule']); ?></h4>
                            <div class="menu-item">
                                <div class="menu-item-content">
                                    <h5><?php echo htmlspecialchars($menu['intitule']); ?></h5>
                                    <p class="menu-item-description sans-serif">
                                        <?php echo htmlspecialchars($menu['description']); ?>
                                    </p>
                                </div>
                                <span class="menu-price"><?php echo number_format($menu['prix'], 0); ?>€</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="menu-category" aria-label="Catégorie de menu">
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
                                    entrée, plat, fromage et dessert avec accord mets et vins.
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

        <!-- Informations supplémentaires -->
        <div class="card" style="background: var(--primary-color); color: white; text-align: center; margin-top: 2rem;">
            <h3 style="color: var(--accent-gold);">Informations Pratiques</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem;">
                <div>
                    <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">🍷 Accords mets-vins</h4>
                    <p class="sans-serif">
                        Notre sommelière Pamela Isley sélectionne avec soin les vins qui subliment chaque plat.<br>
                        <strong>Accord mets-vins :</strong> à partir de 25€ par personne
                    </p>
                </div>
                <div>
                    <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">⚠️ Allergies & Intolérances</h4>
                    <p class="sans-serif">
                        Merci de nous signaler vos allergies et intolérances lors de la réservation.<br>
                        <strong>Adaptations possibles</strong> selon la disponibilité des ingrédients.
                    </p>
                </div>
            </div>
            <div style="margin-top: 2rem;">
                <p class="sans-serif">
                    <strong>Réservation recommandée</strong> - Nos menus changent selon les saisons et les arrivages
                </p>
                <a href="reservation.php" class="cta-button" style="margin-top: 1rem; display: inline-block;">Réserver une table</a>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>