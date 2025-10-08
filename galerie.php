<?php
$pageTitle = "Galerie - L'Éveil des Sens";
include 'includes/header.php';
?>

<?php include 'includes/carousel.php'; ?>
    
    <!-- Galerie Photos -->
    <div class="content-section" aria-label="Galerie Photos">
        <h2 class="section-title">Nos Créations en Images</h2>
        <p class="sans-serif" style="text-align: center; max-width: 600px; margin: 0 auto 3rem; color: var(--text-light);">
            Découvrez l'univers raffiné de L'Éveil des Sens à travers notre galerie photographique. 
            Chaque image raconte l'histoire de notre passion pour l'excellence culinaire.
        </p>

        <div class="gallery-grid">
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/plat1.jpg" alt="Dressage artistique de nos plats" class="gallery-image" aria-label="Dressage artistique de nos plats">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">🍽️</span>
                        <div class="gallery-title">Dressage Artistique</div>
                        <div class="gallery-desc">L'art de sublimer chaque assiette</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/hannibal_cooking.jpg" alt="Notre chef en action dans les cuisines" class="gallery-image" aria-label="Notre chef en action dans les cuisines">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">👨‍🍳</span>
                        <div class="gallery-title">Chef en Action</div>
                        <div class="gallery-desc">La passion au cœur de la cuisine</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/restaurant.png" alt="Notre élégante salle à manger" class="gallery-image" aria-label="Notre élégante salle à manger">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">🏛️</span>
                        <div class="gallery-title">Salle à Manger</div>
                        <div class="gallery-desc">Élégance et raffinement</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/plat 4.jpg" alt="Nos plats signature d'exception" class="gallery-image" aria-label="Nos plats signature d'exception">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">🥘</span>
                        <div class="gallery-title">Plats Signature</div>
                        <div class="gallery-desc">Nos créations emblématiques</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/slidercave_99_fr.jpg" alt="Notre cave à vins d'exception" class="gallery-image" aria-label="Notre cave à vins d'exception">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">🍷</span>
                        <div class="gallery-title">Cave à Vins</div>
                        <div class="gallery-desc">800 références d'exception</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/brigade.jpg" alt="Notre brigade de cuisine professionnelle" class="gallery-image" aria-label="Notre brigade de cuisine professionnelle">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">👥</span>
                        <div class="gallery-title">Notre Brigade</div>
                        <div class="gallery-desc">Une équipe unie par la passion</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/produits-frais.jpg" alt="Sélection de produits frais de nos producteurs" class="gallery-image" aria-label="Sélection de produits frais de nos producteurs">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">🌿</span>
                        <div class="gallery-title">Produits Frais</div>
                        <div class="gallery-desc">Sélection de nos producteurs</div>
                    </div>
                </div>
            </div>
            
            <div class="gallery-item gallery-item-with-image">
                <img src="./Assets/img/client.jpg" alt="L'ambiance feutrée de notre restaurant" class="gallery-image" aria-label="L'ambiance feutrée de notre restaurant">
                <div class="gallery-overlay">
                    <div class="gallery-content">
                        <span class="gallery-icon">✨</span>
                        <div class="gallery-title">Ambiance Feutrée</div>
                        <div class="gallery-desc">L'art de recevoir à la française</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calculateur d'estimation -->
        <div class="calculator" aria-label="Calculateur d'estimation de commande">
            <h3>💰 Estimation de Commande</h3>
            <p class="calc-intro sans-serif">
                Calculez le montant approximatif de votre repas en sélectionnant vos choix. 
                <br><strong>TVA Restauration : 5,5%</strong>
            </p>
            
            <div class="calc-item">
                <div class="calc-info">
                    <h4>Menu Classics</h4>
                    <p class="sans-serif">Entrée, Plat, Dessert - Une introduction parfaite à nos grands classics</p>
                </div>
                <div class="calc-controls">
                    <button class="calc-btn" onclick="updateQuantity('menu-classics', -1)">-</button>
                    <span class="calc-quantity" id="menu-classics-qty">0</span>
                    <button class="calc-btn" onclick="updateQuantity('menu-classics', 1)">+</button>
                    <span class="calc-price">50€</span>
                </div>
            </div>

            <div class="calc-item">
                <div class="calc-info">
                    <h4>Menu Découverte</h4>
                    <p class="sans-serif">Entrée, Plat, Dessert - Une introduction parfaite à notre univers</p>
                </div>
                <div class="calc-controls">
                    <button class="calc-btn" onclick="updateQuantity('menu-decouverte', -1)">-</button>
                    <span class="calc-quantity" id="menu-decouverte-qty">0</span>
                    <button class="calc-btn" onclick="updateQuantity('menu-decouverte', 1)">+</button>
                    <span class="calc-price">68€</span>
                </div>
            </div>

            <div class="calc-item">
                <div class="calc-info">
                    <h4>Menu Dégustation "Éveil des Sens"</h4>
                    <p class="sans-serif">7 services d'exception avec accord mets et vins</p>
                </div>
                <div class="calc-controls">
                    <button class="calc-btn" onclick="updateQuantity('menu-degustation', -1)">-</button>
                    <span class="calc-quantity" id="menu-degustation-qty">0</span>
                    <button class="calc-btn" onclick="updateQuantity('menu-degustation', 1)">+</button>
                    <span class="calc-price">125€</span>
                </div>
            </div>

            <div class="calc-total">
                <h4>💰 Estimation Totale</h4>
                <div class="calc-row">
                    <span>Montant HT :</span>
                    <span id="total-ht">0,00 €</span>
                </div>
                <div class="calc-row">
                    <span>TVA (5,5%) :</span>
                    <span id="total-tva">0,00 €</span>
                </div>
                <div class="calc-row total">
                    <span>Total TTC :</span>
                    <span id="total-ttc">0,00 €</span>
                </div>
                <p class="sans-serif" style="margin-top: 1.5rem; font-size: 0.9rem; opacity: 0.8; text-align: center;">
                    * Estimation indicative. Les prix peuvent varier selon la saisonnalité des produits.
                </p>
            </div>
        </div>

        <!-- Section informative -->
        <div style="background: white; padding: 2rem; border-radius: 15px; margin: 3rem 0; text-align: center;">
            <h3 style="color: var(--accent-gold); margin-bottom: 1rem;">📸 Nos Photos Haute Qualité</h3>
            <p class="sans-serif" style="color: var(--text-light); max-width: 800px; margin: 0 auto;">
                Notre galerie présente des photographies professionnelles réalisées par notre photographe culinaire attitré. 
                Chaque cliché capture l'essence de notre art : du dressage minutieux de nos assiettes à l'ambiance chaleureuse 
                de notre salle, en passant par les gestes précis de notre brigade en cuisine. Ces images témoignent de notre 
                quête permanente de perfection et de beauté dans chaque détail de votre expérience gastronomique.
            </p>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>