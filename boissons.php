<?php
$pageTitle = "Boissons - L'Éveil des Sens";
require_once 'connexionbdd.php';

// Récupération des boissons depuis la base de données
try {
    $sql_boissons = "SELECT * FROM boissons WHERE disponible = TRUE ORDER BY type_boisson, position_affichage, id";
    $stmt_boissons = $connexion->query($sql_boissons);
    $boissons = $stmt_boissons->fetchAll();
    
    // Organiser par type
    $types_boissons = [];
    foreach($boissons as $boisson) {
        $types_boissons[$boisson['type_boisson']][] = $boisson;
    }
} catch(PDOException $e) {
    $boissons = [];
    $types_boissons = [];
}

// Include header
include 'includes/header.php';

// Include carousel
include 'includes/carousel.php';
?>

    <!-- Section Boissons -->
    <section id="boissons">
        <div class="card">
            <h3>🍷 Nos Boissons</h3>
            
            <div class="menu-highlight">
                <h5>Une cave d'exception sélectionnée par notre sommelière</h5>
                <p class="sans-serif">Plus de 800 références pour des accords parfaits avec nos créations</p>
            </div>

            <?php if(!empty($types_boissons)): ?>
                <?php foreach($types_boissons as $type => $boissons_type): ?>
                    <div class="menu-category">
                        <h4><?php 
                            switch($type) {
                                case 'champagne': echo 'Champagnes & Bulles'; break;
                                case 'vin_blanc': echo 'Vins Blancs'; break;
                                case 'vin_rouge': echo 'Vins Rouges'; break;
                                case 'vin_rose': echo 'Vins Rosés'; break;
                                case 'cocktail': echo 'Créations Maison'; break;
                                case 'eau': echo 'Eaux & Boissons sans alcool'; break;
                                case 'cafe': echo 'Cafés & Thés'; break;
                                case 'digestif': echo 'Digestifs & Spiritueux'; break;
                                default: echo ucfirst(str_replace('_', ' ', $type));
                            }
                        ?></h4>
                        
                        <?php foreach($boissons_type as $boisson): ?>
                            <div class="menu-item">
                                <div class="menu-item-content">
                                    <h5><?php echo htmlspecialchars($boisson['intitule']); ?></h5>
                                    <p class="menu-item-description sans-serif">
                                        <?php echo htmlspecialchars($boisson['description']); ?>
                                        <?php if($boisson['origine']): ?>
                                            <br><em>Origine : <?php echo htmlspecialchars($boisson['origine']); ?></em>
                                        <?php endif; ?>
                                        <?php if($boisson['volume']): ?>
                                            - <?php echo htmlspecialchars($boisson['volume']); ?>
                                        <?php endif; ?>
                                        <?php if($boisson['degre_alcool']): ?>
                                            (<?php echo $boisson['degre_alcool']; ?>° vol.)
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <span class="menu-price"><?php echo number_format($boisson['prix'], 0); ?>€</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Menu par défaut si pas de données en base -->
                <div class="menu-category">
                    <h4>Champagnes & Bulles</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Champagne Krug Grande Cuvée</h5>
                            <p class="menu-item-description sans-serif">
                                Assemblage d'exception, notes de fruits secs et de miel, 
                                flûte (12cl)
                            </p>
                        </div>
                        <span class="menu-price">35€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Chablis Premier Cru Montmains 2020</h5>
                            <p class="menu-item-description sans-serif">
                                Domaine Christian Moreau, minéralité pure, 
                                verre (12cl)
                            </p>
                        </div>
                        <span class="menu-price">16€</span>
                    </div>
                </div>

                <div class="menu-category">
                    <h4>Vins Rouges</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Côte-Rôtie "La Mouline" 2018</h5>
                            <p class="menu-item-description sans-serif">
                                E. Guigal, puissance et élégance, 
                                verre (12cl)
                            </p>
                        </div>
                        <span class="menu-price">22€</span>
                    </div>
                </div>

                <div class="menu-category">
                    <h4>Créations Maison</h4>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Cocktail signature "Éveil"</h5>
                            <p class="menu-item-description sans-serif">
                                Gin Hendrick's, liqueur de sureau, concombre frais, 
                                tonic artisanal
                            </p>
                        </div>
                        <span class="menu-price">18€</span>
                    </div>
                    
                    <div class="menu-item">
                        <div class="menu-item-content">
                            <h5>Eau minérale artésienne</h5>
                            <p class="menu-item-description sans-serif">
                                Source locale des Hauts-de-France, 
                                bouteille 75cl
                            </p>
                        </div>
                        <span class="menu-price">8€</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Section conseil sommelière -->
            <div style="background: var(--primary-color); color: white; padding: 2rem; border-radius: 15px; margin-top: 2rem; text-align: center;">
                <h4 style="color: var(--accent-gold); margin-bottom: 1rem;">Conseil de notre Sommelière</h4>
                <p class="sans-serif">
                    <strong>Pamela Lillian Isley</strong>, Meilleure Sommelière de France 2018, vous accompagne dans le choix 
                    des accords mets-vins parfaits. N'hésitez pas à lui demander conseil lors de votre visite.
                </p>
                <div style="margin-top: 1.5rem;">
                    <p class="sans-serif">
                        <strong>Service au verre disponible</strong> pour la plupart de nos références<br>
                        <strong>Dégustation découverte</strong> sur réservation
                    </p>
                </div>
            </div>
        </div>
    </section>

<?php include 'inculdes/footer.php'; ?>